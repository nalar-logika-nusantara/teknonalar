<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Str;

final class PageSeo
{
    public static function url(string $path = '/'): string
    {
        // Use one origin for shared links, even behind a proxy or on a domain alias.
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function image(?string $path): string
    {
        $path = str_replace('\\', '/', $path ?: '/editorial/chip-ai.webp');
        $path = preg_replace('~^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/~i', '/', $path);
        if (str_starts_with($path, 'https://') && filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }
        $path = preg_replace('~^/?(?:public/)?storage/~i', '/storage/', $path);
        $path = preg_replace('~^/?(?:Image/)?(article_images|articles|uploads|thumbnails)/~i', '/storage/$1/', $path);
        return self::url($path);
    }

    public static function category(string $category): string
    {
        return self::url('/?category='.urlencode($category));
    }

    public static function archive(int $page, string $category = ''): string
    {
        if ($page <= 1) {
            return $category ? self::category($category) : self::url('/news');
        }
        return self::url('/news?'.http_build_query(array_filter(['category' => $category, 'page' => $page])));
    }

    private static function publisher(): array
    {
        return [
            '@type' => 'Organization', '@id' => self::url('/#organization'),
            'name' => 'TeknoNalar', 'url' => self::url(),
            'logo' => ['@type' => 'ImageObject', 'url' => self::image('/tn.svg')],
        ];
    }

    // The router also uses this catalog when readers navigate without a full reload.
    public static function sections(): array
    {
        $items = [
            '/' => ['Berita Teknologi, Pemrograman dan Keamanan Siber', 'Baca berita teknologi dan panduan praktis TeknoNalar. Pelajari cara kerja perangkat, pemrograman, keamanan akun, dan sistem digital dalam bahasa Indonesia.', 'chip-ai'],
            '/news' => ['Berita Teknologi Terbaru', 'Ikuti berita dan analisis terbaru TeknoNalar tentang perangkat, aplikasi, kecerdasan buatan, pemrograman, dan teknologi internet.', 'server'],
            '/about' => ['Tentang Redaksi', 'Kenali tim TeknoNalar dan fokus liputan kami seputar teknologi, pemrograman, keamanan siber, dan sistem digital.', 'kode'],
            'Teknologi' => ['Teknologi', 'Jelajahi berita perangkat, sains terapan, dan kecerdasan buatan serta penjelasan cara kerja teknologi sehari-hari.', 'ponsel'],
            'Pemrograman' => ['Pemrograman', 'Temukan tutorial pemrograman, contoh kode, dan pembaruan bahasa seperti Python, JavaScript, PHP, dan Rust.', 'kode'],
            'Cyber Security' => ['Cyber Security dan Keamanan Siber', 'Pelajari cara melindungi akun, menjaga privasi data, dan memahami pembaruan keamanan perangkat lunak.', 'privasi'],
            'Sistem Digital' => ['Sistem Digital', 'Kenali cara kerja infrastruktur internet, jaringan seluler, layanan cloud, satelit, dan pembayaran digital.', 'fiber'],
        ];
        $sections = [];
        foreach ($items as $key => [$title, $description, $cover]) {
            $canonical = str_starts_with($key, '/') ? self::url($key) : self::category($key);
            $image = self::image("/editorial/$cover.webp");
            $sections[$key] = compact('title', 'description', 'canonical', 'image');
        }
        $sections['/']['schema'] = [
            '@context' => 'https://schema.org', '@type' => 'WebSite',
            'name' => 'TeknoNalar', 'url' => self::url(), 'inLanguage' => 'id-ID',
            'publisher' => self::publisher(),
        ];
        return $sections;
    }

    public static function article(Article $article): array
    {
        $title = $article->title;
        $plain = Str::squish(preg_replace('/^~~~.*?^~~~\s*$|^##\h+|^Sumber: [^\r\n]*$/misu', '', $article->content));
        $description = Str::limit($plain ?: $title, 157, '…', preserveWords: true);
        if (preg_match('/^(.{90,156}[.!?])\s/u', $description, $sentence)) {
            $description = $sentence[1];
        }
        $canonical = self::url('/articles/'.$article->id);
        $image = self::image($article->image_url ?: match ($article->category) {
            'Teknologi' => '/editorial/ponsel.webp',
            'Pemrograman' => '/editorial/kode.webp',
            'Cyber Security' => '/editorial/privasi.webp',
            'Sistem Digital' => '/editorial/server.webp',
            default => null,
        });
        $author = $article->user?->name;
        $editorial = !$author || $author === 'Redaksi TeknoNalar';
        $breadcrumbs = [
            ['Beranda', self::url()],
            [$article->category, self::category($article->category)],
            [$title, $canonical],
        ];
        $links = [];
        foreach ($breadcrumbs as $index => [$name, $item]) {
            $links[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $name, 'item' => $item];
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Article', '@id' => $canonical.'#article',
                    'url' => $canonical, 'mainEntityOfPage' => $canonical, 'headline' => $title,
                    'description' => $description, 'image' => [$image], 'inLanguage' => 'id-ID',
                    'articleSection' => $article->category,
                    'datePublished' => $article->created_at?->toAtomString(),
                    'dateModified' => $article->updated_at?->toAtomString(),
                    'author' => $editorial
                        ? ['@type' => 'Organization', 'name' => $author ?: 'TeknoNalar', 'url' => self::url('/about')]
                        : ['@type' => 'Person', 'name' => $author],
                    'publisher' => self::publisher(),
                ]),
                ['@type' => 'BreadcrumbList', 'itemListElement' => $links],
            ],
        ];
        return compact('title', 'description', 'canonical', 'image', 'schema');
    }
}
