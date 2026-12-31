<?php

namespace App\Filament\Resources\DiseaseTypes\Pages;

use App\Filament\Resources\DiseaseTypes\DiseaseTypeResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use Filament\Actions\DeleteAction;

class EditDiseaseType extends ResourceEditRecord
{
    protected static string $resource = DiseaseTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->requiresConfirmation()];
    }
}
