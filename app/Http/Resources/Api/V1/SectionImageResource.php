<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SectionImage;
use App\Services\ContentLocalization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionImageResource extends JsonResource
{
    public function __construct(SectionImage $resource, private readonly string $language)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        /** @var SectionImage $image */
        $image = $this->resource;

        return [
            'id' => $image->id,
            'image' => ContentLocalization::imageUrl($image->image),
            'caption' => ContentLocalization::fallback([
                'en' => $image->caption_en,
                'bn' => $image->caption_bn,
                'ar' => $image->caption_ar,
            ], $this->language),
            'description' => ContentLocalization::fallback([
                'en' => $image->description_en,
                'bn' => $image->description_bn,
                'ar' => $image->description_ar,
            ], $this->language),
            'sort_order' => $image->sort_order,
            'translations' => [
                'caption' => [
                    'en' => $image->caption_en,
                    'bn' => $image->caption_bn,
                    'ar' => $image->caption_ar,
                ],
                'description' => [
                    'en' => $image->description_en,
                    'bn' => $image->description_bn,
                    'ar' => $image->description_ar,
                ],
            ],
        ];
    }
}
