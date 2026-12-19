<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PublishingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['jwt.secret' => Str::random(64)]);
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('public');
        Mail::fake();
    }

    private function account(bool $admin = false): User
    {
        return User::factory()->create(['email_verified' => true, 'is_active' => true, 'is_admin' => $admin]);
    }

    private function fields(): array
    {
        return ['title' => 'Panduan laptop', 'category' => 'Teknologi', 'content' => str_repeat('Ini contoh isi. ', 25)];
    }

    public function test_upload_publish_read_edit_replace_delete_restore_and_cache(): void
    {
        $this->actingAs($this->account(true), 'api');
        $this->getJson('/api/articles')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/articles/popular')->assertOk()->assertJsonCount(0);
        $post = $this->post('/api/articles', $this->fields() + [
            'image_file' => UploadedFile::fake()->image('cover.jpg', 120, 80),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('article.status', 'published');
        $url = $post->json('article.image_url');
        self::assertStringStartsWith('/storage/article_images/', $url);
        Storage::disk('public')->assertExists(Str::after($url, '/storage/'));
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->getJson('/api/articles')->assertJsonPath('data.0.image_url', $url)->assertJsonMissingPath('data.0.content');
        $this->getJson('/api/articles/popular')->assertJsonCount(1);
        $this->getJson('/api/articles/1')->assertJsonPath('views_count', 1)->assertJsonPath('weekly_views_count', 1);
        $this->putJson('/api/articles/1', ['title' => 'Uji edit'])->assertOk()->assertJsonPath('article.image_url', $url);
        $this->putJson('/api/articles/1', ['image_url' => $url])->assertOk();
        $updated = $this->post('/api/articles/1', [
            '_method' => 'PUT', 'image_file' => UploadedFile::fake()->image('new.png'),
        ], ['Accept' => 'application/json'])->assertOk()->json('article.image_url');
        self::assertNotSame($url, $updated);
        $this->get($updated)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/articles')->assertJsonPath('data.0.image_url', $updated);
        $this->getJson('/api/articles/1/logs')->assertOk();
        $this->deleteJson('/api/articles/1')->assertOk();
        $this->getJson('/api/articles')->assertJsonCount(0, 'data');
        $this->getJson('/api/articles/popular')->assertJsonCount(0);
        $this->postJson('/api/articles/1/restore')->assertOk();
        $this->getJson('/api/articles')->assertJsonCount(1, 'data');
    }

    public function test_large_photo_keeps_its_original_and_adds_a_small_webp(): void
    {
        $this->actingAs($this->account(true), 'api');
        $file = UploadedFile::fake()->image('article.jpg', 1800, 1200);
        $response = $this->post('/api/articles', $this->fields() + [
            'image_file' => $file,
        ], ['Accept' => 'application/json'])->assertCreated();

        $preview = $response->json('article.preview_url');
        self::assertNotNull($preview);
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $disk = Storage::disk('public');
        $path = Str::after($preview, '/storage/');
        self::assertSame(840, getimagesize($disk->path($path))[0]);
        self::assertLessThan($file->getSize(), $disk->size($path));
        $this->get($response->json('article.image_url'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->getJson('/api/articles')->assertJsonPath('data.0.preview_url', $preview);
    }

    public function test_shared_upload_endpoint_and_invalid_files(): void
    {
        $this->postJson('/api/uploads/images')->assertUnauthorized();
        $this->actingAs($this->account(), 'api');
        $url = $this->post('/api/uploads/images', [
            'file' => UploadedFile::fake()->image('example.png'),
        ])->assertOk()->json('url');
        $this->get($url)->assertOk();
        $this->postJson('/api/articles', $this->fields() + ['image_url' => $url])->assertCreated();
        $this->postJson('/api/articles', $this->fields())->assertUnprocessable();
        $this->postJson('/api/articles', $this->fields() + ['image_url' => 'blob:missing'])->assertUnprocessable();
        $this->post('/api/articles', $this->fields() + [
            'image_file' => UploadedFile::fake()->image('big.png')->size(5121),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post('/api/articles', $this->fields() + [
            'image_file' => UploadedFile::fake()->createWithContent('photo.jpg', 'not an image'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->get('/storage/missing.jpg')->assertNotFound();
        Storage::fake('local')->put('uploads/private.jpg', 'private');
        $this->get('/storage/uploads/private.jpg')->assertNotFound();
        $this->assertDatabaseCount('articles', 1);
    }

    public function test_author_approval_comments_and_access(): void
    {
        $owner = $this->account();
        $visitor = $this->account();
        $admin = $this->account(true);
        $this->actingAs($owner, 'api');
        $this->postJson('/api/articles', $this->fields() + ['image_url' => 'https://example.org/picture.webp'])
            ->assertCreated()->assertJsonPath('article.status', 'pending');
        $this->actingAs($visitor, 'api');
        $this->getJson('/api/articles/1')->assertForbidden();
        $this->putJson('/api/articles/1', ['title' => 'Test'])->assertForbidden();
        $this->getJson('/api/articles')->assertJsonCount(0, 'data');
        $this->getJson('/api/articles/1/comments')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/articles/1');
        $this->actingAs($admin, 'api');
        $this->getJson('/api/admin/users/'.$owner->id.'/backup')->assertOk()->assertJsonCount(1,'articles');
        $this->postJson('/api/admin/articles/1/approve', ['feedback' => 'Bagus'])->assertOk();
        $this->actingAs($visitor, 'api');
        $this->getJson('/api/articles')->assertJsonCount(1, 'data');
        $this->getJson('/api/articles/1')->assertJsonMissingPath('feedback');
        $this->postJson('/api/articles/1/comments', ['content' => 'Sangat menarik!'])->assertCreated();
        $this->getJson('/api/articles/1/comments')->assertJsonCount(1, 'data');
        $this->actingAs($owner, 'api');
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(2);
        $this->putJson('/api/articles/1', ['title' => 'Perubahan'])->assertJsonPath('article.status','pending');
        $this->getJson('/api/articles')->assertJsonCount(0, 'data');
    }

    public function test_search_across_pages_filters_and_bookmarks(): void
    {
        $owner = $this->account();
        Article::factory()->create(['user_id' => $owner->id, 'title' => 'Komputer khusus', 'category' => 'Teknologi', 'status' => 'published', 'created_at' => now()->subDay()]);
        Article::factory()->count(11)->create(['user_id' => $owner->id, 'category' => 'Pemrograman', 'status' => 'published']);
        Article::factory()->create(['user_id' => $owner->id, 'title' => 'Komputer khusus', 'status' => 'pending']);
        $this->getJson('/api/articles')->assertJsonCount(10, 'data')->assertJsonPath('total', 12);
        $this->getJson('/api/articles?page=2')->assertJsonCount(2, 'data');
        $this->getJson('/api/articles?q=Komputer%20khusus')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 1);
        $this->getJson('/api/articles?category=Pemrograman')->assertJsonPath('total', 11);
        $this->getJson('/api/articles/saved?ids=3,1,13')->assertJsonCount(2)->assertJsonPath('0.id', 3);
    }

    public function test_category_ranking_filters_before_limiting_and_keeps_separate_caches(): void
    {
        $owner = $this->account();
        $base = ['user_id' => $owner->id, 'status' => 'published', 'category' => 'Teknologi'];
        Article::factory()->count(10)->create(['weekly_views_count' => 80] + $base);
        $other = ['category' => 'Pemrograman'] + $base;
        Article::factory()->create(['status' => 'pending', 'weekly_views_count' => 90] + $other);
        Article::factory()->create(['weekly_views_count' => 2] + $other);
        $first = Article::factory()->create(['weekly_views_count' => 8] + $other);
        $this->getJson('/api/articles/popular')->assertOk()->assertJsonCount(10);
        $this->getJson('/api/articles/popular?category=Pemrograman')->assertOk()
            ->assertJsonCount(2)->assertJsonPath('0.id', $first->id)->assertJsonPath('0.weekly_views_count', 8);
        $this->getJson('/api/articles/popular')->assertJsonCount(10);
        $this->getJson('/api/articles/popular?category=Invalid')->assertUnprocessable();
    }

    public function test_acronyms_only_match_whole_terms_in_titles_or_content(): void
    {
        $base = ['user_id' => $this->account()->id, 'status' => 'published', 'content' => 'Selain itu, desain lain.'];
        Article::factory()->create(['title' => 'Selain OpenAI'] + $base);
        Article::factory()->create(['title' => 'AI, masa depan?'] + $base);
        Article::factory()->create(['title' => 'Teknologi', 'content' => 'Memakai (ai)'] + $base);
        $this->getJson('/api/articles?q=AI')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/articles?q=ai')->assertJsonPath('total', 2);
        $this->getJson('/api/articles?q=OpenAI')->assertJsonPath('total', 1);
    }

    public function test_cached_feeds_work_without_deserializing_php_objects(): void
    {
        $owner = $this->account();
        Article::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
        \App\Models\Video::create(['user_id' => $owner->id, 'title' => 'Uji', 'file_path' => 'videos/uji.mp4']);
        config(['cache.default' => 'file']);
        $directory = storage_path('framework/testing/cache-'.Str::uuid());
        config(['cache.stores.file.path' => $directory]);
        try {
            foreach (['/api/articles', '/api/articles/popular', '/api/videos'] as $url) {
                $first = $this->getJson($url)->assertOk()->json();
                $this->getJson($url)->assertOk()->assertExactJson($first);
            }
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_inactive_user_cannot_use_an_existing_session(): void
    {
        $reader = $this->account();
        $reader->update(['is_active' => false]);
        $this->actingAs($reader, 'api')->getJson('/api/my-articles')->assertUnauthorized();
    }

    public function test_verified_login_and_subscription(): void
    {
        $user = $this->account();
        $login = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->assertNotEmpty($login->json('access_token'));
        $this->actingAs($user, 'api');
        $this->postJson('/api/subscribe')->assertOk();
        $this->postJson('/api/subscribe')->assertOk();
        $this->assertDatabaseCount('subscribers', 1);
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk()->assertJsonMissingPath('demo_code');
    }
}
