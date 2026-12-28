<?php

namespace App\Filament\Resources\MediaVideos\Pages;

use App\Filament\Resources\MediaVideos\MediaVideoResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Models\MediaVideo;
use App\Services\MediaService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

class EditMediaVideo extends ResourceEditRecord
{
    protected static string $resource = MediaVideoResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : MediaVideo::uniqueSlug(
                $data['title_en'] ?? $data['title_bn'] ?? $data['title_ar'] ?? null,
                $this->record->getKey(),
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

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(MediaService::class)->organizeVideoFiles($this->record);
    }
}
