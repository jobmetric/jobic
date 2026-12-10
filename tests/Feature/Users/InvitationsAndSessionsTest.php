<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use JobMetric\Rolix\Models\Role;
use Tests\TestCase;

final class InvitationsAndSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_links_rotate_and_can_only_be_redeemed_once(): void
    {
        config(['mail.default' => 'array']);
        $actor = User::factory()->create();
        $role = Role::query()->create([
            'type' => 'system', 'name' => 'Invited writer', 'allow' => [],
            'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
        ]);
        $tokens = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$tokens): void {
            preg_match('~/invitation/([a-zA-Z0-9]{64})~', $event->message->getTextBody(), $matches);
            $tokens[] = $matches[1];
        });
        $email = 'invited@example.test';
        $this->actingAs($actor)->get(route('admin.invitations.index'))->assertOk();
        $this->get(route('admin.invitations.create'))->assertOk()->assertSee('data-invitation-form', false);
        $issue = $this->postJson(route('admin.invitations.store'), ['email' => $email, 'role_id' => $role->id])->assertOk();
        $id = $issue->json('data.id');
        $this->postJson(route('admin.invitations.bulk-cancel'), ['ids' => [$id, 99999]])->assertNotFound();
        $this->assertDatabaseHas('user_invitations', ['id' => $id, 'revoked_at' => null]);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->getJson(route('admin.invitations.data'))->assertOk()
            ->assertJsonPath('data.data.0.email', $email)->assertJsonMissingPath('data.data.0.token_hash');
        $this->postJson(route('admin.invitations.resend', $id))->assertOk();
        $this->assertNotSame($tokens[0], $tokens[1]);
        auth()->logout();
        $this->get(route('invitation.accept', $tokens[0]))->assertNotFound();
        $this->get(route('invitation.accept', $tokens[1]))->assertOk();
        $credentials = ['name' => 'Invited writer', 'password' => 'strong-invitation-password', 'password_confirmation' => 'strong-invitation-password'];
        $this->post(route('invitation.store', $tokens[1]), $credentials)->assertRedirect(route('login'));
        $this->post(route('invitation.store', $tokens[1]), $credentials)->assertNotFound();
        $account = User::query()->where('email', $email)->sole();
        $this->assertNotNull($account->email_verified_at);
        $this->assertTrue($account->memberships()->where('role_id', $role->id)->exists());
    }

    public function test_revocation_is_account_scoped_and_never_exposes_session_credentials(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create(['remember_token' => 'old-token']);
        config(['session.driver' => 'database']);
        foreach (['target-one' => $target->id, 'target-two' => $target->id, 'other-account' => $actor->id] as $id => $owner) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner, 'last_activity' => now()->timestamp, 'payload' => 'private-payload']);
        }
        $this->actingAs($actor);
        $url = route('admin.users.sessions.index', $target);
        $list = $this->getJson($url)->assertOk()->assertJsonCount(2, 'data.items')
            ->assertDontSee('target-one')->assertDontSee('private-payload');
        $reference = $list->json('data.items.0.reference');
        $this->deleteJson($url, ['scope' => 'one', 'reference' => $reference])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.items');
        $this->assertNotSame('old-token', $target->fresh()->getRememberToken());
        $this->deleteJson($url, ['scope' => 'all'])->assertOk();
        $this->assertDatabaseHas('sessions', ['id' => 'other-account']);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
    }
}
