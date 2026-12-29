<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditDoctor extends ResourceEditRecord
{
    protected static string $resource = DoctorResource::class;
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->requiresConfirmation(), ForceDeleteAction::make()->requiresConfirmation(), RestoreAction::make()];
    }
}
