<?php

namespace App\Filament\Resources\SocialMedia\Pages;

use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Filament\Resources\SocialMedia\SocialMediaResource;
use Filament\Actions\DeleteAction;

class EditSocialMedia extends ResourceEditRecord
{
    protected static string $resource = SocialMediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->requiresConfirmation(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Social media link updated successfully.';
    }
}
