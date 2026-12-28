<?php

namespace App\Filament\Resources\MediaAlbums\Pages;

use App\Filament\Resources\MediaAlbums\MediaAlbumResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Models\MediaAlbum;
use App\Services\MediaService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditMediaAlbum extends ResourceEditRecord
{
    protected static string $resource = MediaAlbumResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : MediaAlbum::uniqueSlug(
                $data['title_en'] ?? $data['title_bn'] ?? $data['title_ar'] ?? null,
                $this->record->getKey(),
            );

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var MediaAlbum $album */
        $album = $this->record;
        app(MediaService::class)->organizeAlbumMedia($album);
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
