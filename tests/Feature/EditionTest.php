<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

final class EditionTest extends TestCase
{
    private const EDIT = '/api/admin/edition';

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['jwt.secret' => Str::random(64)]);
        $this->artisan('migrate')->assertSuccessful();
    }

    private function signIn(string $role): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true, 'role' => $role]), 'api');
    }

    private function payload(): array
    {
        return ['revision' => 0, 'topics' => ['Rust'], 'highlights' => [], 'ads' => [[
            'slot' => 'home', 'label' => 'Contoh', 'image' => 'https://example.org/a.jpg',
            'url' => 'https://example.org', 'enabled' => true,
            'start' => now()->subHour()->utc()->format('Y-m-d\TH:i:s.v\Z'),
            'end' => now()->addHour()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ]]];
    }

    public function test_admin_only_and_no_stale_overwrites(): void
    {
        $this->getJson(self::EDIT)->assertUnauthorized();
        $this->signIn('editor');
        $this->putJson(self::EDIT, $this->payload())->assertForbidden();
        $this->signIn('admin');
        $this->getJson(self::EDIT)->assertOk()->assertJsonPath('revision', 0);
        $this->putJson(self::EDIT, $this->payload())->assertOk()->assertJsonPath('revision', 1);
        $this->putJson(self::EDIT, $this->payload())->assertConflict();
        $this->assertDatabaseHas('activity_logs', ['model_type' => 'Edition']);
    }

    public function test_only_active_ads_and_published_articles_are_exposed_in_editorial_order(): void
    {
        $this->signIn('admin');
        [$a, $b] = Article::factory()->count(2)->create(['status' => 'published']);
        $data = $this->payload();
        $data['highlights'] = [$b->id, $a->id];
        $data['ads'][] = ['slot' => 'category', 'enabled' => false] + $data['ads'][0];
        $data['ads'][] = ['slot' => 'news', 'start' => now()->addMinutes(15)->utc()->format('Y-m-d\TH:i:s.v\Z')] + $data['ads'][0];
        $this->putJson(self::EDIT, $data)->assertOk();
        $this->getJson('/api/edition')->assertJsonCount(1, 'ads')->assertJsonPath('ads.0.slot', 'home')
            ->assertJsonMissingPath('ads.0.start')->assertJsonPath('highlights.0.id', $b->id);
        $b->delete();
        $this->travel(20)->minutes();
        $this->getJson('/api/edition')->assertJsonCount(2, 'ads')->assertJsonCount(1, 'highlights');
        $this->travel(2)->hours();
        $this->getJson('/api/edition')->assertJsonCount(0, 'ads');
    }

    public function test_validation_and_sorting(): void
    {
        $this->signIn('admin');
        $data = $this->payload();
        $data['highlights'] = [Article::factory()->create(['status' => 'pending'])->id];
        $data['ads'][0]['url'] = 'javascript:bad';
        $this->putJson(self::EDIT, $data)->assertUnprocessable()->assertJsonValidationErrors(['ads.0.url', 'highlights.0']);
        $top = Article::factory()->create(['status' => 'published', 'views_count' => 80]);
        Article::factory()->create(['status' => 'published', 'views_count' => 2]);
        $this->getJson('/api/articles?sort=views')->assertOk()->assertJsonPath('data.0.id', $top->id);
    }

    public function test_edition_accepts_sixteen_topics_but_rejects_more(): void
    {
        $this->signIn('admin');
        $data = $this->payload();
        $data['topics'] = array_map(fn ($n) => "Topik $n", range(1, 16));
        $this->putJson(self::EDIT, $data)->assertOk()->assertJsonCount(16, 'topics');
        $data['revision']++;
        $data['topics'][] = 'Topik 17';
        $this->putJson(self::EDIT, $data)->assertJsonValidationErrors('topics');
    }

    public function test_editorial_import_is_repeatable_and_preserves_the_existing_edition(): void
    {
        User::factory()->create(['name' => 'Redaksi TeknoNalar']);
        $old = Article::factory()->create(['status' => 'published']);
        $this->getJson('/api/articles')->assertJsonPath('total', 1);
        $this->seed(\Database\Seeders\EditorialDecember17Seeder::class);
        $this->seed(\Database\Seeders\EditorialDecember17Seeder::class);
        $this->getJson('/api/articles')->assertJsonPath('total', 11);
        $this->assertDatabaseHas('articles', ['id' => $old->id, 'title' => $old->title]);
        foreach (['Mars', 'QRIS', 'Kabel Laut', 'Emoji', 'Panel Surya', 'USB-C', 'Privasi Foto', 'GPS', 'Bluetooth', 'Sampah Elektronik'] as $tag) {
            $result = $this->getJson('/api/articles?q='.urlencode($tag))->assertOk();
            $this->assertStringContainsString($tag, $result->json('data.0.title'));
            $story = $this->getJson('/api/articles/'.$result->json('data.0.id'))->assertOk();
            $this->assertStringContainsString('Sumber: ', $story->json('content'));
            $this->assertStringNotContainsString('Ilustrasi: AI', $story->json('content'));
        }
    }
}
