<?php

namespace App\Filament\Resources\SocialMedia\Pages;

use App\Filament\Resources\Pages\RedirectsToResourceList;
use App\Filament\Resources\SocialMedia\SocialMediaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSocialMedia extends CreateRecord
{
    use RedirectsToResourceList;

    protected static string $resource = SocialMediaResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Social media link created successfully.';
    }
}
