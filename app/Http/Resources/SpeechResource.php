<?php

namespace App\Http\Resources;

use App\Models\Speech;
use App\Services\ContentLocalization;

class SpeechResource
{
    public static function make(Speech $record, string $language): array
    {
        $fields = [];
        foreach (['speaker_name', 'designation', 'title', 'description', 'speech_content'] as $field) {
            $fields[$field] = ContentLocalization::value($record->{$field}, $language);
        }

        return [
            'id' => $record->id,
            'speaker_type' => $record->speaker_type,
            'speaker_name' => $fields['speaker_name']['value'],
            'designation' => $fields['designation']['value'],
            'title' => $fields['title']['value'],
            'description' => $fields['description']['value'],
            'speech_content' => $fields['speech_content']['value'],
            'speaker_image' => ContentLocalization::imageUrl($record->speaker_image),
            'is_published' => $record->is_published,
            'published_at' => $record->published_at?->toIso8601String(),
            'sort_order' => $record->sort_order,
            'translations' => [
                'speaker_name' => $fields['speaker_name']['translations'],
                'designation' => $fields['designation']['translations'],
                'title' => $fields['title']['translations'],
                'description' => $fields['description']['translations'],
                'speech_content' => $fields['speech_content']['translations'],
            ],
        ];
    }
}
