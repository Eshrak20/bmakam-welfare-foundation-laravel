<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SectionEntry;
use App\Services\ContentLocalization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionEntryResource extends JsonResource
{
    public function __construct(SectionEntry $resource, private readonly string $language)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        /** @var SectionEntry $entry */
        $entry = $this->resource;
        $category = $entry->mediaCategory;

        $localized = fn (array $values): array => [
            'value' => ContentLocalization::fallback($values, $this->language),
            'translations' => $values,
        ];

        $images = $entry->relationLoaded('images')
            ? $entry->images->map(fn ($image) => (new SectionImageResource($image, $this->language))->resolve($request))->all()
            : null;

        return [
            'id' => $entry->id,
            'slug' => $entry->slug,
            'title' => $localized([
                'en' => $entry->title_en,
                'bn' => $entry->title_bn,
                'ar' => $entry->title_ar,
            ]),
            'short_description' => $localized([
                'en' => $entry->short_description_en,
                'bn' => $entry->short_description_bn,
                'ar' => $entry->short_description_ar,
            ]),
            'description' => $localized([
                'en' => $entry->description_en,
                'bn' => $entry->description_bn,
                'ar' => $entry->description_ar,
            ]),
            'cover_image' => ContentLocalization::imageUrl($entry->cover_image),
            'status' => $entry->status->value,
            'is_featured' => $entry->is_featured,
            'show_on_home' => $entry->show_on_home,
            'sort_order' => $entry->sort_order,
            'media_category' => $category ? [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => ContentLocalization::fallback([
                    'en' => $category->name_en,
                    'bn' => $category->name_bn,
                    'ar' => $category->name_ar,
                ], $this->language),
                'image' => ContentLocalization::imageUrl($category->image),
                'translations' => [
                    'name' => [
                        'en' => $category->name_en,
                        'bn' => $category->name_bn,
                        'ar' => $category->name_ar,
                    ],
                ],
            ] : null,
            'seo' => [
                'title' => $localized([
                    'en' => $entry->seo_title_en,
                    'bn' => $entry->seo_title_bn,
                    'ar' => $entry->seo_title_ar,
                ]),
                'description' => $localized([
                    'en' => $entry->seo_description_en,
                    'bn' => $entry->seo_description_bn,
                    'ar' => $entry->seo_description_ar,
                ]),
            ],
            'gallery' => $images,
        ];
    }
}
