<?php

namespace App\Http\Resources\Api\V1\Public;

use App\Models\TreatmentDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var TreatmentDocument $document */
        $document = $this->resource;

        return [
            'id' => $document->id,
            'title' => $document->title,
            'description' => $document->description,
            'type' => $document->document_type,
            'download_url' => route('public-treatment-documents.download', ['document' => $document->id]),
        ];
    }
}
