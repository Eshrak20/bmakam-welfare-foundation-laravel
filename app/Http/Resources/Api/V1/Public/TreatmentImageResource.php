<?php

namespace App\Http\Resources\Api\V1\Public;

use App\Models\TreatmentImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var TreatmentImage $image */
        $image = $this->resource;

        return [
            'id' => $image->id,
            'url' => route('public-treatment-images.show', ['image' => $image->id]),
            'caption' => $image->caption,
            'description' => $image->description,
            'type' => $image->image_type,
            'sort_order' => $image->sort_order,
        ];
    }
}
