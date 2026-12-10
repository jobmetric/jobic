<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class QueuedPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reset_mail_is_delivered_by_the_database_queue_with_html_and_plain_text(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'array', 'app.name' => 'Jobic Test']);
        $admin = User::factory()->create();
        $recipient = User::factory()->create();
        $messages = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$messages): void {
            $messages[] = $event->message;
        });

        $this->actingAs($admin)->postJson(route('admin.users.recover', $recipient), ['operation' => 'password_link'])->assertOk();
        $this->assertSame([], $messages);
        $this->assertDatabaseHas('user_email_deliveries', ['user_id' => $recipient->id, 'kind' => 'reset', 'status' => 'queued']);
        $payload = json_decode(DB::table('jobs')->value('payload'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($recipient->email, $payload['data']['command']);
        $this->assertStringNotContainsString('ResetPasswordNotification', $payload['data']['command']);

        $job = Queue::connection('database')->pop();
        $this->assertNotNull($job);
        $job->fire();
        $this->assertCount(1, $messages);
        $this->assertDatabaseHas('user_email_deliveries', ['user_id' => $recipient->id, 'kind' => 'reset', 'status' => 'logged']);
        $this->assertDatabaseCount('user_email_deliveries', 1);
        $message = $messages[0];
        $this->assertStringContainsString('Jobic Test', $message->getHtmlBody());
        $this->assertStringContainsString('cid:', $message->getHtmlBody());
        $this->assertStringContainsString('/reset-password/', $message->getTextBody());
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_the_worker_skips_a_password_reset_that_is_no_longer_valid(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        $admin = User::factory()->create();
        $recipient = User::factory()->create();
        Event::fake([MessageSent::class]);
        $this->actingAs($admin)->postJson(route('admin.users.recover', $recipient), ['operation' => 'password_link'])->assertOk();
        Password::broker()->deleteToken($recipient);

        $job = Queue::connection('database')->pop();
        $this->assertNotNull($job);
        $job->fire();
        Event::assertNotDispatched(MessageSent::class);
        $this->assertDatabaseHas('user_email_deliveries', ['user_id' => $recipient->id, 'kind' => 'reset', 'status' => 'skipped']);
        $this->assertDatabaseCount('jobs', 0);
    }
}
