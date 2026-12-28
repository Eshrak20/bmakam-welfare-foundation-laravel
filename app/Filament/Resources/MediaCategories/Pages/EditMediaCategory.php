<?php

namespace App\Filament\Resources\MediaCategories\Pages;

use App\Filament\Resources\MediaCategories\MediaCategoryResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Services\MediaService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditMediaCategory extends ResourceEditRecord
{
    protected static string $resource = MediaCategoryResource::class;

    protected function afterSave(): void
    {
        app(MediaService::class)->organizeCategoryImage($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
