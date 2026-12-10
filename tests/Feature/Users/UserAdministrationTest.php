<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\Posts\Posts;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use JobMetric\Post\Models\Post;
use JobMetric\Rolix\Facades\Role as RoleService;
use JobMetric\Rolix\Models\Role;
use Tests\TestCase;

final class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_is_the_only_editing_page_with_permission_and_version_checks(): void
    {
        $admin = User::factory()->create();
        $viewer = User::factory()->create();
        $viewer->assignRole($this->role('Profile viewer', ['admin.users.view']));
        $target = User::factory()->create();
        $show = route('admin.users.show', $target);
        $edit = route('admin.users.edit', $target);
        $update = route('admin.users.update', $target);
        $version = \App\Support\RecordVersion::token($target->fresh(), 'users');
        $data = ['_version' => $version, 'name' => 'Updated profile', 'email' => $target->email, 'status' => true];

        $this->actingAs($viewer)->get($show)->assertOk()->assertDontSee('data-inline-user-edit', false);
        $this->get($edit)->assertForbidden();
        $this->putJson($update, $data)->assertForbidden();
        $this->actingAs($admin)->get($edit)->assertRedirect($show.'?edit=1');
        $this->get($show)->assertOk()->assertSee('data-inline-user-edit', false);
        $this->putJson($update, $data)->assertOk()->assertJsonPath('data.view_url', $show)
            ->assertJsonPath('data.name', 'Updated profile');
        $this->putJson($update, $data)->assertConflict();
    }

    public function test_effective_access_explains_inherited_grants_and_explicit_membership_denial(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();
        $parent = $this->role('Parent editorial role', ['admin.content.posts']);
        $role = $this->role('Child editorial role', parent: $parent->id);
        $target->assignRole($role, attributes: ['deny' => ['admin.content.posts.manage']]);
        $resolved = collect(app(AdminAccess::class)->explain($target->fresh()))->keyBy('key');
        $this->assertSame('allowed', $resolved['admin.content.posts.view']['decision']);
        $this->assertSame('denied', $resolved['admin.content.posts.manage']['decision']);
        $this->assertContains($parent->name, array_column($resolved['admin.content.posts.view']['sources'], 'name'));
        $this->assertContains('membership', array_column($resolved['admin.content.posts.manage']['sources'], 'kind'));
        $this->actingAs($admin)->get(route('admin.users.show', $target))->assertOk()->assertSee('access-report-title');
    }

    public function test_bulk_role_preview_is_read_only_and_applies_only_changed_memberships(): void
    {
        $admin = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $preserved = $this->role('Existing role');
        $added = $this->role('Role for selected users');
        $first->assignRole($preserved);
        $second->assignRole($added);
        $url = route('admin.users.bulk-roles');
        $values = ['operation' => 'add', 'role_id' => $added->id, 'ids' => [$first->id, $second->id]];
        $this->actingAs($admin)->postJson($url, $values + ['preview' => true])->assertOk()
            ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $first->id);
        $this->assertFalse($first->fresh()->hasRole($added));
        $this->postJson($url, $values)->assertOk()->assertJsonCount(1, 'data.items');
        $this->assertTrue($first->fresh()->hasRole($added));
        $this->assertTrue($first->fresh()->hasRole($preserved));
        $this->postJson($url, array_replace($values, ['operation' => 'remove']))->assertOk()->assertJsonCount(2, 'data.items');
        $this->assertFalse($first->fresh()->hasRole($added));
        $this->assertTrue($first->fresh()->hasRole($preserved));
    }

    public function test_selected_posts_can_be_transferred_to_different_recipients_before_deletion(): void
    {
        $admin = User::factory()->create();
        $author = User::factory()->create();
        $author->assignRole($this->role('Author', ['admin.content.posts']));
        $recipient = User::factory()->create();
        $recipient->assignRole($this->role('Recipient', ['admin.content.posts.view']));
        $postIds = [];
        foreach (['handoff-test-post', 'second-handoff-test-post'] as $slug) {
            $this->assertTrue(app(Posts::class)->save('post', [
                'status' => 'publish', 'slug' => $slug,
                'translation' => ['en' => ['title' => $slug]],
            ], null, $author)->ok);
            $postIds[] = Post::query()->where('type', 'post')->latest('id')->value('id');
        }
        [$first, $second] = $postIds;
        $bulk = route('admin.users.bulk');
        $handoff = route('admin.users.handoff', $author);

        $this->actingAs($admin)->postJson($bulk, ['operation' => 'delete', 'ids' => [$author->id]])->assertUnprocessable();
        $this->get(route('admin.users.show', $author))->assertOk()->assertSee('data-handoff-open', false);
        $this->getJson(route('admin.users.handoff.data', [$author, 'type' => 'post', 'search' => 'second-handoff']))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $second)
            ->assertJsonStructure(['data' => ['items' => [['type_label', 'responsibility']]]]);
        $this->postJson($handoff, ['recipient' => $admin->id])->assertUnprocessable();
        $this->postJson($handoff, ['recipient' => $admin->id, 'post_ids' => [$first]])->assertOk()->assertJsonPath('data.post_ids.0', $first);
        $this->assertDatabaseHas('kanban_card_meta', ['post_id' => $first, 'assignee_id' => $admin->id]);
        $this->assertDatabaseMissing('kanban_card_meta', ['post_id' => $second]);
        $this->postJson($bulk, ['operation' => 'delete', 'ids' => [$author->id]])->assertUnprocessable();
        $this->postJson($handoff, ['recipient' => $recipient->id, 'post_ids' => [$first, $second]])->assertConflict();
        $this->assertDatabaseMissing('kanban_card_meta', ['post_id' => $second]);
        $this->postJson($handoff, ['recipient' => $recipient->id, 'post_ids' => [$second]])->assertOk();
        $this->assertDatabaseHas('kanban_card_meta', ['post_id' => $second, 'assignee_id' => $recipient->id]);
        $this->postJson($bulk, ['operation' => 'delete', 'ids' => [$author->id]])->assertOk();
    }

    public function test_recovery_requires_admin_password_and_records_only_safe_events(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['password' => 'administrator-password']);
        $target = User::factory()->create();
        $target->forceFill(['two_factor_enabled_at' => now(), 'two_factor_secret' => 'private-token'])->save();
        $url = route('admin.users.recover', $target);

        $this->actingAs($admin)->postJson($url, ['operation' => 'password_link'])->assertOk();
        Notification::assertSentTo($target, ResetPasswordNotification::class);
        $this->postJson($url, ['operation' => 'reset_two_factor', 'current_password' => 'invalid'])->assertUnprocessable();
        $this->assertNotNull($target->fresh()->two_factor_enabled_at);
        $this->postJson($url, ['operation' => 'reset_two_factor', 'current_password' => 'administrator-password'])->assertOk();
        $this->assertNull($target->fresh()->two_factor_enabled_at);
        $this->assertDatabaseHas('record_changes', [
            'resource' => 'user_security', 'record_id' => $target->id, 'user_id' => $admin->id,
            'operation' => 'reset_two_factor', 'changes' => '{}',
        ]);
        $this->getJson(route('admin.account-activity.data', ['event' => 'user_security']))
            ->assertOk()->assertJsonCount(2, 'data.data')->assertDontSee('private-token');
    }

    private function role(string $name, array $allow = [], ?int $parent = null): Role
    {
        return RoleService::store([
            'type' => 'system', 'name' => $name, 'parent_id' => $parent, 'allow' => $allow,
            'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
        ])->data->resource;
    }
}
