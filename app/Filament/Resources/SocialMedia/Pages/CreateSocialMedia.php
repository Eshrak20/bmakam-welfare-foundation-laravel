<?php

namespace App\Filament\Resources\SocialMedia\Pages;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\SocialMedia\SocialMediaResource;

class CreateSocialMedia extends ResourceCreateRecord
{
    protected static string $resource = SocialMediaResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Social media link created successfully.';
    }
}
