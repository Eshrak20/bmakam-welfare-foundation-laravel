<?php

namespace App\Filament\Resources\SectionEntries\Pages;

use App\Filament\Resources\SectionEntries\SectionEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSectionEntries extends ListRecords
{
    protected static string $resource = SectionEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
