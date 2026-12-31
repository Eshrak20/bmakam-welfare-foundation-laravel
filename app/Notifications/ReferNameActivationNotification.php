<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReferNameActivationNotification extends Notification
{
    public function __construct(
        public readonly string $url,
        public readonly int $expiryDays = 7,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Refer Name application has been approved')
            ->line('Your application is approved. Set a password to activate your account.')
            ->action('Activate account', $this->url)
            ->line("This link expires in {$this->expiryDays} days.")
            ->line('If you did not request this, contact the foundation.');
    }
}
