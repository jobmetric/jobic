<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\User;
use App\Services\History\RecordHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use JobMetric\Rolix\Models\Role;
use Tests\TestCase;

final class AccountActivityTest extends TestCase
{
    public function test_profile_shows_only_its_own_activity_and_invitation_to_authorized_viewers(): void
    {
        $admin = User::factory()->create(['name' => 'Authorized operator']);
        $subject = User::factory()->create();
        $other = User::factory()->create(['name' => 'Unrelated activity actor']);
        $role = Role::query()->create([
            'type' => 'system', 'name' => 'Invitation role fixture', 'allow' => ['admin.users.view'],
            'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
        ]);
        $other->assignRole($role);
        DB::table('login_events')->insert([
            ['email' => $subject->email, 'user_id' => $subject->id, 'successful' => true, 'created_at' => now()],
            ['email' => $other->email, 'user_id' => $other->id, 'successful' => true, 'created_at' => now()],
        ]);
        DB::table('user_invitations')->insert([
            'email' => $subject->email,
            'role_id' => $role->id,
            'invited_by' => $admin->id,
            'token_hash' => hash('sha256', 'private-fixture-token'),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);

        $url = route('admin.users.show', $subject);
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertSee('user-panel-2', false)->assertSee('user-activity-heading', false)
            ->assertSee('user-invitation-title', false)->assertSee('Authorized operator')
            ->assertDontSee(hash('sha256', 'private-fixture-token'))->assertDontSee('Unrelated activity actor')
            ->assertSee('data-edit-user-password', false);
        $this->actingAs($other)->get($url)->assertOk()
            ->assertDontSee('user-activity-heading', false)->assertDontSee('user-invitation-title', false);
    }

    use RefreshDatabase;

    public function test_the_feed_combines_existing_events_and_requires_its_own_permission(): void
    {
        $admin = User::factory()->create(['name' => 'Activity Admin']);
        $target = User::factory()->create(['name' => 'Account Target']);
        $unprivileged = Role::query()->create([
            'type' => 'system', 'name' => 'User Viewer', 'allow' => ['admin.users.view'],
            'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
        ]);
        $target->assignRole($unprivileged);
        DB::table('login_events')->insert([
            'email' => $target->email, 'user_id' => $target->id, 'successful' => true, 'created_at' => now(),
        ]);
        app(RecordHistory::class)->record('users', $target->id, $admin->id, 'update', ['status' => false], ['status' => true]);
        $url = route('admin.account-activity.index');

        $this->actingAs($target)->getJson($url)->assertForbidden();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('account-activity-table')->assertDontSee('Account Target');
        $data = route('admin.account-activity.data');
        $this->getJson($data.'?event=users&search=Account%20Target')
            ->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.subject', 'Account Target')
            ->assertJsonPath('data.data.0.actor', 'Activity Admin');
        $this->getJson($data.'?days=999')->assertUnprocessable();
    }
}
