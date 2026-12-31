<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class PushDatabaseNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public array $data = [],
        public ?string $category = null,
        public ?string $audience = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $data = $this->data;
        $isAdmin = $notifiable instanceof User
            && ($notifiable->hasRole(config('rbac.super_admin_role')) || $notifiable->can('admin.access'));
        $audience = $this->audience ?? ($isAdmin ? 'admin' : 'customer');
        $category = $data['category'] ?? $this->category ?? $this->resolveCategory($data);
        $data['category'] ??= $category;
        $data['audience'] = $audience;
        $data['recipient_type'] = $audience;
        $data['recipient_id'] = $notifiable instanceof User ? $notifiable->getKey() : null;

        $actionUrl = $data['action_url'] ?? $data['url'] ?? $data['admin_url'] ?? null;
        if (is_string($actionUrl) && $actionUrl !== '') {
            $data['action_url'] ??= $actionUrl;
        }

        return [
            'title' => $this->title,
            'body' => $this->body,
            'category' => $category,
            'action_url' => $actionUrl,
            'audience' => $audience,
            'recipient_type' => $audience,
            'recipient_id' => $notifiable instanceof User ? $notifiable->getKey() : null,
            'data' => $data,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /** @param array<string, mixed> $data */
    private function resolveCategory(array $data): string
    {
        $event = $data['event'] ?? null;

        if (is_string($event)) {
            if (str_starts_with($event, 'order_')) {
                return 'order';
            }

            if (str_contains($event, 'inventory') || str_contains($event, 'stock')) {
                return 'inventory';
            }
        }

        if (array_key_exists('order_id', $data)) {
            return 'order';
        }

        if (array_intersect(['product_id', 'variant_id', 'reservation_id', 'stock_adjustment_id'], array_keys($data)) !== []) {
            return 'inventory';
        }

        return 'system';
    }
}
