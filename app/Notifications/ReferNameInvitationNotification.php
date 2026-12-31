<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReferNameInvitationNotification extends Notification
{
    public function __construct(
        public readonly string $url,
        public readonly int $expiryDays,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation to become a B-MAKAM Refer Name')
            ->line('You have been invited to complete a Refer Name application.')
            ->action('Complete application', $this->url)
            ->line("This invitation expires in {$this->expiryDays} days.")
            ->line('If you did not expect this invitation, you can ignore this email.');
    }
}
