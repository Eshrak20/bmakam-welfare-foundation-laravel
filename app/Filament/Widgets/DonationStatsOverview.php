<?php

namespace App\Filament\Widgets;

use App\Models\Donation;
use App\Support\Rbac\AuthorizesPermissions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DonationStatsOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return AuthorizesPermissions::check(auth()->user(), 'donations.view');
    }

    protected function getStats(): array
    {
        $base = Donation::query()->withoutGlobalScopes();

        return [Stat::make('Total donated', number_format((float) (clone $base)->where('status', 'verified')->sum('amount'), 2).' BDT')->description('Verified donations'), Stat::make('Pending', (clone $base)->where('status', 'pending')->count()), Stat::make('Verified', (clone $base)->where('status', 'verified')->count()), Stat::make('Rejected', (clone $base)->where('status', 'rejected')->count())];
    }
}
