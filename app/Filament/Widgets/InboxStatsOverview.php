<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Support\Rbac\AuthorizesPermissions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InboxStatsOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return AuthorizesPermissions::check(auth()->user(), 'contact_messages.view');
    }

    protected function getStats(): array
    {
        $base = ContactMessage::query()->withoutGlobalScopes();
        $unread = (clone $base)->where('status', 'unread')->count();
        $today = (clone $base)->whereDate('created_at', today())->count();

        return [
            Stat::make('Unread messages', $unread)
                ->description($unread > 0 ? 'Needs your attention' : 'Inbox is clear')
                ->descriptionIcon($unread > 0 ? 'heroicon-m-bell-alert' : 'heroicon-m-check-circle')
                ->color($unread > 0 ? 'danger' : 'success')
                ->url(ContactMessageResource::getUrl('index')),
            Stat::make('Read messages', (clone $base)->where('status', 'read')->count())->color('success'),
            Stat::make('Replied', (clone $base)->where('status', 'replied')->count())->color('info'),
            Stat::make('Received today', $today)->description('New contact messages'),
        ];
    }
}
