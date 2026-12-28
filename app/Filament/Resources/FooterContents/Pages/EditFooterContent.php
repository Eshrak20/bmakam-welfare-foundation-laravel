<?php

namespace App\Filament\Resources\FooterContents\Pages;

use App\Filament\Resources\FooterContents\FooterContentResource;
use App\Filament\Resources\Pages\ResourceEditRecord;

class EditFooterContent extends ResourceEditRecord
{
    protected static string $resource = FooterContentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Footer content updated successfully.';
    }
}
