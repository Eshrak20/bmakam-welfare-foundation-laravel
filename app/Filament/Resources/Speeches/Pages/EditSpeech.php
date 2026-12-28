<?php

namespace App\Filament\Resources\Speeches\Pages;

use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Filament\Resources\Speeches\SpeechResource;
use Filament\Actions\DeleteAction;

class EditSpeech extends ResourceEditRecord
{
    protected static string $resource = SpeechResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->requiresConfirmation()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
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
