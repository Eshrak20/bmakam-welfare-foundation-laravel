<?php

namespace App\Filament\Resources\MediaVideos\Pages;

use App\Filament\Resources\MediaVideos\MediaVideoResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Models\MediaVideo;
use App\Services\MediaService;

class CreateMediaVideo extends ResourceCreateRecord
{
    protected static string $resource = MediaVideoResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : MediaVideo::uniqueSlug(
                $data['title_en'] ?? $data['title_bn'] ?? $data['title_ar'] ?? null,
            );

        if (($data['video_type'] ?? 'youtube') === 'youtube') {
            $id = app(MediaService::class)->extractYouTubeId((string) ($data['video_url'] ?? ''));
            $data['video_id'] = $id;
            $data['thumbnail'] = $id ? 'https://img.youtube.com/vi/'.$id.'/hqdefault.jpg' : null;
            $data['video_path'] = null;
        } else {
            $data['video_url'] = null;
            $data['video_id'] = null;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Video created successfully.';
    }

    protected function afterCreate(): void
    {
        app(MediaService::class)->organizeVideoFiles($this->record);
    }
}
