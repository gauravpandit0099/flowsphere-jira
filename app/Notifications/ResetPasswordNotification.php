<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/* password reset mail notification */
class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token
    ) {}

    /* set notification mail channel */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /* build reset email message */
    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Reset your FlowSphere password')
            ->greeting("Hello {$notifiable->name},")
            ->line('We received a request to reset the password for your FlowSphere workspace account.')
            ->action('Reset Password', $resetUrl)
            ->line('This link will expire in 60 minutes. If you did not request a reset, you can safely ignore this email.');
    }
}
