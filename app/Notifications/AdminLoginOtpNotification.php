<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminLoginOtpNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly int $codeExpiryMinutes,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('B-MAKAM administrative login verification')
            ->line('Use this verification code to complete your administrative login:')
            ->line($this->code)
            ->line("This code expires in {$this->codeExpiryMinutes} minutes.")
            ->line('If you did not attempt to log in, contact a system administrator immediately.');
    }
}
