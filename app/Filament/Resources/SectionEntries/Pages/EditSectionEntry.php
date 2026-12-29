<?php

namespace App\Filament\Resources\SectionEntries\Pages;

use App\Filament\Resources\SectionEntries\SectionEntryResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditSectionEntry extends ResourceEditRecord
{
    protected static string $resource = SectionEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->requiresConfirmation(),
            ForceDeleteAction::make()->requiresConfirmation(),
            RestoreAction::make(),
        ];
    }
}
