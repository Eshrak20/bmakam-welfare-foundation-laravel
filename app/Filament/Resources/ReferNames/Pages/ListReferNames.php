<?php

namespace App\Filament\Resources\ReferNames\Pages;

use App\Filament\Resources\ReferNames\ReferNameResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReferNames extends ListRecords
{
    protected static string $resource = ReferNameResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
