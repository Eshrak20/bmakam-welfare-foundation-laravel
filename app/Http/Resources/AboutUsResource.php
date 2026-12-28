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
            'values' => $record->values->where('is_active', true)->values()->map(function ($value) use ($language) {
                $title = ContentLocalization::value($value->title, $language);
                $description = ContentLocalization::value($value->description, $language);

                return [
                    'id' => $value->id,
                    'title' => $title['value'],
                    'description' => $description['value'],
                    'icon' => $value->icon,
                    'sort_order' => $value->sort_order,
                    'translations' => ['title' => $title['translations'], 'description' => $description['translations']],
                ];
            })->all(),
            'statistics' => $record->statistics->where('is_active', true)->values()->map(function ($statistic) use ($language) {
                $label = ContentLocalization::value($statistic->label, $language);
                $description = ContentLocalization::value($statistic->description, $language);

                return [
                    'id' => $statistic->id,
                    'label' => $label['value'],
                    'value' => $statistic->value,
                    'description' => $description['value'],
                    'sort_order' => $statistic->sort_order,
                    'translations' => ['label' => $label['translations'], 'description' => $description['translations']],
                ];
            })->all(),
            'images' => $record->images->where('is_active', true)->values()->map(function ($image) use ($language) {
                $alt = ContentLocalization::value($image->alt_text, $language);
                $caption = ContentLocalization::value($image->caption, $language);

                return [
                    'id' => $image->id,
                    'image' => ContentLocalization::imageUrl($image->image),
                    'alt_text' => $alt['value'],
                    'caption' => $caption['value'],
                    'sort_order' => $image->sort_order,
                    'translations' => ['alt_text' => $alt['translations'], 'caption' => $caption['translations']],
                ];
            })->all(),
        ];
    }
}
