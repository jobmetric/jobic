<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Services\Users\EmailHistory;
use App\Support\LocaleCatalog;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Password;

/**
 * Provide reset password notification application behavior.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public ?int $deliveryId = null;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    /**
     * Use the durable database queue even when the default connection runs synchronously.
     *
     * @return array{mail: string}
     */
    public function viaConnections(): array
    {
        return ['mail' => 'database'];
    }

    /**
     * Bound retries to the lifetime of the reset token.
     *
     * @return Carbon
     */
    public function retryUntil(): Carbon
    {
        return now()->addMinutes((int) config('auth.passwords.users.expire'));
    }

    /**
     * Skip superseded, already used and expired links before attempting delivery.
     *
     * @param CanResetPassword $notifiable
     * @param string $channel
     *
     * @return bool
     */
    public function shouldSend(CanResetPassword $notifiable, string $channel): bool
    {
        $valid = $channel === 'mail' && Password::broker()->tokenExists($notifiable, $this->token);
        if (!$valid) {
            app(EmailHistory::class)->finish($this->deliveryId, 'skipped');
        }

        return $valid;
    }

    /**
     * Record terminal queue failure after retries have been exhausted.
     *
     * @param \Throwable $exception
     *
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        app(EmailHistory::class)->finish($this->deliveryId, 'failed');
    }

    /**
     * Build the password reset email notification.
     *
     * @param object $notifiable
     *
     * @return MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $locale = app()->getLocale();

        return (new MailMessage)->subject(__('auth.reset_mail_subject'))->view([
            'mail.reset-password',
            'mail.reset-password-text',
        ], [
            'url' => $url,
            'jobicAccountDelivery' => $this->deliveryId,
            'siteName' => config('app.name', 'Jobic'),
            'locale' => $locale,
            'direction' => LocaleCatalog::direction($locale),
            'minutes' => (int) config('auth.passwords.users.expire'),
        ]);
    }
}
