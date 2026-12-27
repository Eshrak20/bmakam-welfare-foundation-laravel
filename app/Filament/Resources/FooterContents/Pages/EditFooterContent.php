<?php

namespace App\Filament\Resources\FooterContents\Pages;

use App\Filament\Resources\FooterContents\FooterContentResource;
use App\Filament\Resources\Pages\RedirectsToResourceList;
use Filament\Resources\Pages\EditRecord;

class EditFooterContent extends EditRecord
{
    use RedirectsToResourceList;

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
