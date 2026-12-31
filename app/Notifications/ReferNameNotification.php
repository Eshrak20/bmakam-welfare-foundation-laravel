<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReferNameNotification extends Notification
{
    public function __construct(
        public readonly string $eventKey,
        public readonly string $title,
        public readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->greeting('Dear Applicant')
            ->line($this->message)
            ->line('Thank you for your interest in B-MAKAM Welfare Foundation.');
    }
}
