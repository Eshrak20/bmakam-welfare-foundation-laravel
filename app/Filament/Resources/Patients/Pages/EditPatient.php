<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Filament\Resources\Patients\PatientResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditPatient extends ResourceEditRecord
{
    protected static string $resource = PatientResource::class;
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->requiresConfirmation(), ForceDeleteAction::make()->requiresConfirmation(), RestoreAction::make()];
    }
}
