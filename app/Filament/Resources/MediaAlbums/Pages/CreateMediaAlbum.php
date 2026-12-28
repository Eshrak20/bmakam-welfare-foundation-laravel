<?php

namespace App\Filament\Resources\MediaAlbums\Pages;

use App\Filament\Resources\MediaAlbums\MediaAlbumResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Models\MediaAlbum;
use App\Services\MediaService;

class CreateMediaAlbum extends ResourceCreateRecord
{
    protected static string $resource = MediaAlbumResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : MediaAlbum::uniqueSlug(
                $data['title_en'] ?? $data['title_bn'] ?? $data['title_ar'] ?? null,
            );

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var MediaAlbum $album */
        $album = $this->record;
        app(MediaService::class)->organizeAlbumMedia($album);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Photo album created successfully.';
    }
}
