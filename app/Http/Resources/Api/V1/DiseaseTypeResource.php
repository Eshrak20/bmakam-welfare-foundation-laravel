<?php

namespace App\Http\Resources\Api\V1;

use App\Models\DiseaseType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiseaseTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var DiseaseType $diseaseType */
        $diseaseType = $this->resource;

        return [
            'id' => $diseaseType->id,
            'slug' => $diseaseType->slug,
            'name' => $diseaseType->name_en,
            'name_bn' => $diseaseType->name_bn,
            'name_ar' => $diseaseType->name_ar,
            'is_active' => $diseaseType->is_active,
        ];
    }
}
