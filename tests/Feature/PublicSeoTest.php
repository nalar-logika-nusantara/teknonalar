<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();
        $this->withoutVite();
        config(['app.url' => 'https://www.teknonalar.test/']);
    }

    public function test_html_contains_public_article_and_consistent_structured_data_without_a_view(): void
    {
        $author = User::factory()->create(['name' => 'Redaksi TeknoNalar']);
        $story = Article::factory()->create([
            'user_id' => $author->id, 'title' => 'Panel & energi </script><script>alert(1)</script>',
            'content' => "Pembuka tentang tenaga surya.\n\n## Cara kerja\n\nCahaya matahari.\n\nSumber: Uji - https://example.org/",
            'category' => 'Teknologi', 'status' => 'published', 'views_count' => 0,
            'image_url' => '/editorial/dec17-surya.webp', 'feedback' => 'Ulasan privat',
        ]);
        $url = 'https://www.teknonalar.test/articles/'.$story->id;
        $html = $this->get('/articles/'.$story->id.'?utm_source=test')->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<h2>Cara kerja</h2>', false)->assertSee('<p>Cahaya matahari.</p>', false)
            ->assertSee('https://www.teknonalar.test/editorial/dec17-surya.webp')
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('Ulasan privat')
            ->assertDontSee($author->email)->assertDontSee('utm_source')->getContent();
        self::assertSame(0, $story->fresh()->views_count);
        self::assertSame(1, preg_match('~<script type="application/ld\+json" id="page-schema">(.*?)</script>~s', $html, $match));
        $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($story->title, $schema['@graph'][0]['headline']);
        self::assertSame('Organization', $schema['@graph'][0]['author']['@type']);
        self::assertSame('BreadcrumbList', $schema['@graph'][1]['@type']);
        $response = $this->getJson('/api/articles/'.$story->id)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        self::assertSame($schema, $response->json('seo.schema'));
    }

    public function test_private_content_is_not_exposed_and_unknown_pages_are_not_soft_404s(): void
    {
        $draft = Article::factory()->create(['status' => 'pending']);
        $deleted = Article::factory()->create(['status' => 'published']);
        $deleted->delete();
        foreach ([$draft, $deleted] as $story) {
            $this->get('/articles/'.$story->id)->assertNotFound()->assertDontSee($story->title)
                ->assertHeader('X-Robots-Tag', 'noindex, follow')->assertDontSee('rel="canonical"', false);
            $this->get('/sitemap.xml')->assertDontSee('/articles/'.$story->id);
        }
        foreach (['/admin', '/articles/new', '/login', '/news?q=0', '/news?sort=views', '/tersimpan'] as $path) {
            $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        }
        $this->get('/missing-page')->assertNotFound();
        $this->get('/news?page=12')->assertNotFound();
        $this->get('/?category[]=Teknologi')->assertNotFound();
    }

    public function test_news_is_recent_public_xml_and_crawl_resources_do_not_set_cookies(): void
    {
        $this->freezeTime();
        $article = Article::factory()->create([
            'title' => 'AI & chip <uji>', 'content' => "~~~\ncontoh();\n~~~\n\nArtikel baru.\n\nSumber: Uji - https://example.org/",
            'category' => 'Pemrograman', 'image_url' => '', 'status' => 'published',
            'created_at' => now()->subHours(47),
        ]);
        Article::factory()->create(['status' => 'published', 'created_at' => now()->subHours(49)]);
        Article::factory()->create(['status' => 'published', 'created_at' => now()->addHour()]);
        Article::factory()->create(['status' => 'pending']);
        Article::factory()->create(['status' => 'published'])->delete();
        $news = $this->get('/news-sitemap.xml')->assertOk()->assertHeaderMissing('Set-Cookie')
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = new \DOMDocument();
        self::assertTrue($xml->loadXML($news->getContent()));
        self::assertSame(1, $xml->getElementsByTagName('url')->length);
        self::assertSame($article->title, $xml->getElementsByTagNameNS('http://www.google.com/schemas/sitemap-news/0.9', 'title')->item(0)->textContent);
        $this->get('/sitemap.xml')->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->get('/robots.txt')->assertOk()->assertHeaderMissing('Set-Cookie')
            ->assertSee('Sitemap: https://www.teknonalar.test/news-sitemap.xml');
        $this->get('/articles/'.$article->id)->assertOk()->assertSee('name="description" content="Artikel baru."', false)
            ->assertSee('/editorial/kode.webp')->assertDontSee('/Image/logo.png');
    }

    public function test_only_public_pages_redirect_to_production_canonical_host(): void
    {
        config(['app.url' => 'https://www.teknonalar.my.id']);
        foreach (['/', '/articles/123', '/news?page=2', '/?category=Teknologi', '/about'] as $path) {
            $this->get('https://teknonalar.my.id'.$path)->assertStatus(301)
                ->assertRedirect('https://www.teknonalar.my.id'.$path);
        }
        $this->get('https://www.teknonalar.my.id/')->assertOk();
        $this->get('https://teknonalar.my.id/login')->assertOk();
        $this->get('http://localhost/')->assertOk();
    }

    public function test_archive_sitemap_and_robots_use_the_configured_origin(): void
    {
        $articles = Article::factory()->count(11)->create(['status' => 'published', 'category' => 'Sistem Digital',
            'image_url' => '/editorial/dec17-kabel.webp']);
        $this->get('/')->assertOk()->assertSee('href="/articles/'.$articles->last()->id.'"', false)
            ->assertSee('rel="next" href="https://www.teknonalar.test/news?page=2"', false);
        $this->get('/news?page=2')->assertOk()->assertSee('href="/articles/'.$articles->first()->id.'"', false)
            ->assertSee('rel="canonical" href="https://www.teknonalar.test/news?page=2"', false);
        $this->get('/news?category=Sistem%20Digital')->assertOk()
            ->assertSee('rel="canonical" href="https://www.teknonalar.test/?category=Sistem+Digital"', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://www.teknonalar.test/sitemap.xml')->assertDontSee('Disallow: /api/');
        $xml = $this->get('/sitemap.xml')->assertOk()->assertDontSee('localhost')->assertDontSee('/admin')->getContent();
        $doc = new \DOMDocument();
        self::assertTrue($doc->loadXML($xml));
        self::assertSame(15, $doc->getElementsByTagName('url')->length);
        self::assertSame(11, $doc->getElementsByTagNameNS('http://www.google.com/schemas/sitemap-image/1.1', 'image')->length);
    }
}
