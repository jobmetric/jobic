<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\User;
use App\Services\Users\EmailHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class EmailHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_pages_and_endpoints_require_their_registered_permissions(): void
    {
        $role = \JobMetric\Rolix\Models\Role::query()->create([
            'type' => 'system', 'name' => 'View users only', 'is_super' => false,
        ]);
        $admin = User::factory()->create();
        $admin->assignRole($role);
        $target = User::factory()->create();
        $this->actingAs($admin);
        $this->get(route('admin.settings.email-history.index'))->assertForbidden();
        $this->getJson(route('admin.settings.email-history.data'))->assertForbidden();
        $this->get(route('admin.users.email-history.index', $target))->assertForbidden();
        $this->getJson(route('admin.users.email-history.data', $target))->assertForbidden();
    }

    public function test_the_global_and_account_views_share_a_filtered_history_without_message_content(): void
    {
        config(['mail.default' => 'array']);
        $admin = User::factory()->create();
        $account = User::factory()->create();
        $other = User::factory()->create();
        Mail::raw('secret-message', fn ($message) => $message->to($account->email));
        app(EmailHistory::class)->start($other->email, 'reset', $other->id);
        app(EmailHistory::class)->start($account->email, 'invitation');

        $this->actingAs($admin)->get(route('admin.settings.email-history.index'))->assertOk()->assertSee(__('email-history.title'));
        $this->get(route('admin.users.show', $account))->assertOk()->assertSee(__('users.email_tab'));
        $this->get(route('admin.users.email-history.index', $account))->assertOk()->assertSee('<h1>'.e(__('email-history.for_user', ['name' => $account->name])).'</h1>', false);

        $this->getJson(route('admin.settings.email-history.data'))
            ->assertOk()->assertJsonPath('data.recordsTotal', 3)->assertDontSee('secret-message');
        $this->getJson(route('admin.users.email-history.data', ['user' => $account, 'status' => 'logged']))
            ->assertOk()->assertJsonPath('data.recordsTotal', 2)->assertJsonPath('data.recordsFiltered', 1)
            ->assertJsonPath('data.data.0.recipient', $account->email)->assertDontSee($other->email);
    }
}
