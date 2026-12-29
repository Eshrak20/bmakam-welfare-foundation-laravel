<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Section;
use App\Services\ContentLocalization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    public function __construct(Section $resource, private readonly string $language)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        /** @var Section $section */
        $section = $this->resource;

        $title = ContentLocalization::fallback([
            'en' => $section->title_en,
            'bn' => $section->title_bn,
            'ar' => $section->title_ar,
        ], $this->language);
        $description = ContentLocalization::fallback([
            'en' => $section->description_en,
            'bn' => $section->description_bn,
            'ar' => $section->description_ar,
        ], $this->language);

        return [
            'id' => $section->id,
            'slug' => $section->slug,
            'title' => $title,
            'description' => $description,
            'image' => ContentLocalization::imageUrl($section->image),
            'sort_order' => $section->sort_order,
            'show_on_home' => $section->show_on_home,
            'entries_count' => (int) ($section->entries_count ?? $section->entries()->published()->active()->count()),
            'translations' => [
                'title' => [
                    'en' => $section->title_en,
                    'bn' => $section->title_bn,
                    'ar' => $section->title_ar,
                ],
                'description' => [
                    'en' => $section->description_en,
                    'bn' => $section->description_bn,
                    'ar' => $section->description_ar,
                ],
            ],
        ];
    }
}
