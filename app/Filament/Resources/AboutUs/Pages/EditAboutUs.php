<?php

namespace App\Filament\Resources\AboutUs\Pages;

use App\Filament\Resources\AboutUs\AboutUsResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use Filament\Actions\DeleteAction;

class EditAboutUs extends ResourceEditRecord
{
    protected static string $resource = AboutUsResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->requiresConfirmation()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['is_published'] ?? false) && ! $this->record->is_published) {
            $data['published_at'] = now();
        } elseif (! ($data['is_published'] ?? false)) {
            $data['published_at'] = null;
        }

        return $data;
    }
}
