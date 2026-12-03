<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly string $type,
        public readonly int $expiresInMinutes = 10,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->type === 'password_reset'
            ? 'Password Reset OTP'
            : 'Email Verification OTP';

        return (new MailMessage)
            ->subject($subject)
            ->line("Your verification code is: {$this->code}")
            ->line("This code will expire in {$this->expiresInMinutes} minutes.")
            ->line('If you did not request this code, please ignore this email.');
    }
}
