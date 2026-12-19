<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Support\Str;

final class PortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['jwt.secret' => Str::random(64)]);
        $this->artisan('migrate')->assertSuccessful();
    }

    private function account(string $role = 'member'): User
    {
        $attributes = ['email_verified' => true, 'is_active' => true, 'role' => $role];
        if ($role === 'owner') {
            $attributes['email'] = User::OWNER_EMAIL;
        }
        return User::factory()->create($attributes);
    }

    public function test_only_owner_can_assign_roles_and_changes_apply_to_existing_accounts(): void
    {
        $owner = $this->account('owner');
        $admin = $this->account('admin');
        $member = $this->account();
        $url = "/api/admin/users/{$member->id}/role";
        $this->getJson('/api/admin/overview')->assertUnauthorized();
        $this->actingAs($member, 'api')->getJson('/api/admin/overview')->assertForbidden();
        $this->putJson($url, ['role' => 'admin'])->assertForbidden();
        $this->actingAs($admin, 'api')->putJson($url, ['role' => 'admin'])->assertForbidden();
        $this->putJson("/api/admin/users/{$owner->id}/toggle-active")->assertForbidden();
        $this->deleteJson("/api/admin/users/{$owner->id}")->assertForbidden();
        $this->actingAs($owner, 'api')->getJson('/api/auth/me')->assertJsonPath('is_super_admin', true);
        $this->putJson("/api/admin/users/{$owner->id}/role", ['role' => 'member'])->assertForbidden();
        $this->putJson($url, ['role' => 'owner'])->assertUnprocessable();
        foreach (['vip', 'editor', 'admin', 'member'] as $role) {
            $this->putJson($url, compact('role'))->assertOk()->assertJsonPath('role', $role);
            self::assertSame($role === 'admin', $member->refresh()->is_admin);
        }
        $this->getJson('/api/admin/audit-logs?action=role_change')->assertOk()->assertJsonPath('total', 4)
            ->assertJsonMissingPath('data.0.ip_address')->assertJsonMissingPath('data.0.old_values');
        $this->getJson('/api/admin/users?role=member&status=active')->assertOk()->assertJsonPath('total', 1);
        $this->putJson("/api/admin/users/{$member->id}/toggle-active", ['is_active' => false])->assertOk();
        $this->assertDatabaseHas('activity_logs', ['action' => 'status_change', 'model_id' => $member->id]);
        $this->actingAs($member->refresh(), 'api')->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_editor_reviews_other_authors_and_vip_gets_queue_priority(): void
    {
        $editor = $this->account('editor');
        $vip = $this->account('vip');
        $own = Article::factory()->create(['user_id' => $editor->id, 'status' => 'pending']);
        $story = Article::factory()->create(['user_id' => $vip->id, 'status' => 'pending']);
        $this->actingAs($vip, 'api')->getJson('/api/admin/pending-articles')->assertForbidden();
        $this->actingAs($editor, 'api')->getJson('/api/admin/overview')->assertOk()
            ->assertJsonPath('queue.0.id', $story->id)->assertJsonPath('users', null)->assertJsonCount(0, 'activity');
        $this->getJson('/api/admin/pending-articles')->assertOk()->assertJsonPath('data.0.id', $story->id);
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/audit-logs')->assertForbidden();
        $this->postJson("/api/admin/articles/{$own->id}/approve")->assertForbidden();
        $this->postJson("/api/admin/articles/{$story->id}/approve")->assertOk();
        $this->actingAs($this->account('admin'), 'api')->getJson('/api/admin/overview')->assertOk()
            ->assertJsonPath('pending', 1)->assertJsonPath('published', 1)->assertJsonPath('users', 3);
    }

    public function test_article_edited_after_demotion_returns_to_moderation(): void
    {
        $admin = $this->account('admin');
        $owner = $this->account('owner');
        $story = Article::factory()->create([
            'user_id' => $admin->id, 'status' => 'published', 'is_admin_post' => true,
        ]);
        $this->actingAs($owner, 'api')->putJson("/api/admin/users/{$admin->id}/role", ['role' => 'member'])->assertOk();
        $this->actingAs($admin->refresh(), 'api')->putJson("/api/articles/{$story->id}", ['title' => 'Judul baru'])
            ->assertOk()->assertJsonPath('article.status', 'pending');
        $this->actingAs($owner, 'api')->getJson('/api/admin/overview')
            ->assertJsonPath('queue.0.id', $story->id)->assertJsonPath('activity.0.article_title', 'Judul baru');
    }

    public function test_owner_identity_requires_verified_email(): void
    {
        $user = User::factory()->create(['email' => User::OWNER_EMAIL, 'email_verified' => false]);
        self::assertFalse($user->isSuperAdmin());
        self::assertFalse($user->is_admin);
        $user->update(['email_verified' => true]);
        self::assertTrue($user->isSuperAdmin());
        self::assertTrue($user->is_admin);
    }
}
