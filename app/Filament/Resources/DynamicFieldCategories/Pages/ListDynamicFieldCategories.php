<?php

namespace App\Filament\Resources\DynamicFieldCategories\Pages;

use App\Filament\Resources\DynamicFieldCategories\DynamicFieldCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicFieldCategories extends ListRecords
{
    protected static string $resource = DynamicFieldCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
