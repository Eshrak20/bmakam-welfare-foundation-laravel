<?php

namespace App\Filament\Resources\Speeches\Pages;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\Speeches\SpeechResource;

class CreateSpeech extends ResourceCreateRecord
{
    protected static string $resource = SpeechResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['is_published'] ?? false) && ! filled($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }
        if (! ($data['is_published'] ?? false)) {
            $data['published_at'] = null;
        }

        return $data;
    }
}
