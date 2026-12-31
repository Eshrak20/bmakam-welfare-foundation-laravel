<?php

namespace App\Filament\Resources\DynamicFieldDefinitions\Pages;

use App\Filament\Resources\DynamicFieldDefinitions\DynamicFieldDefinitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicFieldDefinitions extends ListRecords
{
    protected static string $resource = DynamicFieldDefinitionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
