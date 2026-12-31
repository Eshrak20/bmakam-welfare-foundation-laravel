<?php

namespace App\Filament\Resources\DynamicFieldGroups\Pages;

use App\Filament\Resources\DynamicFieldGroups\DynamicFieldGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicFieldGroups extends ListRecords
{
    protected static string $resource = DynamicFieldGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
