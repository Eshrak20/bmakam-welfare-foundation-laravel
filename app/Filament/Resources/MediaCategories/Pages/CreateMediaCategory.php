<?php

namespace App\Filament\Resources\MediaCategories\Pages;

use App\Filament\Resources\MediaCategories\MediaCategoryResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Services\MediaService;

class CreateMediaCategory extends ResourceCreateRecord
{
    protected static string $resource = MediaCategoryResource::class;

    protected function afterCreate(): void
    {
        app(MediaService::class)->organizeCategoryImage($this->record);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Media category created successfully.';
    }
}
