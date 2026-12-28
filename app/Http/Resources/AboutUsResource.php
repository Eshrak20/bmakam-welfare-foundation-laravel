<?php

namespace App\Http\Resources;

use App\Models\AboutUs;
use App\Services\ContentLocalization;

class AboutUsResource
{
    public static function make(AboutUs $record, string $language): array
    {
        $title = ContentLocalization::value($record->title, $language);
        $description = ContentLocalization::value($record->description, $language);
        $missionTitle = ContentLocalization::value($record->mission_title, $language);
        $missionDescription = ContentLocalization::value($record->mission_description, $language);
        $visionTitle = ContentLocalization::value($record->vision_title, $language);
        $visionDescription = ContentLocalization::value($record->vision_description, $language);

        return [
            'id' => $record->id,
            'title' => $title['value'],
            'description' => $description['value'],
            'mission' => [
                'title' => $missionTitle['value'],
                'description' => $missionDescription['value'],
            ],
            'vision' => [
                'title' => $visionTitle['value'],
                'description' => $visionDescription['value'],
            ],
            'main_image' => ContentLocalization::imageUrl($record->main_image),
            'is_published' => $record->is_published,
            'published_at' => $record->published_at?->toIso8601String(),
            'translations' => [
                'title' => $title['translations'],
                'description' => $description['translations'],
                'mission_title' => $missionTitle['translations'],
                'mission_description' => $missionDescription['translations'],
                'vision_title' => $visionTitle['translations'],
                'vision_description' => $visionDescription['translations'],
            ],
        ];
    }
}
