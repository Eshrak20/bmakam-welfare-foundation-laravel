<?php

namespace App\Http\Resources\Api\V1\Public;

use App\Enums\PublicPatientIdentity;
use App\Http\Resources\Api\V1\DiseaseTypeResource;
use App\Models\TreatmentCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TreatmentCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var TreatmentCase $case */
        $case = $this->resource;
        $patient = $case->patient;

        $displayName = 'Anonymous Patient';
        if (
            $case->public_name_approved
            && in_array($case->public_identity_type, [PublicPatientIdentity::Alias, PublicPatientIdentity::ApprovedName], true)
            && filled($case->public_display_name)
        ) {
            $displayName = $case->public_display_name;
        }

        $pdfAvailable = filled($case->generated_pdf_path)
            && $case->pdf_outdated_at === null
            && Storage::disk('local')->exists($case->generated_pdf_path);

        return [
            'case_id' => $case->case_code,
            'refer_id' => $case->refer_name_id,
            'title' => $case->title,
            'slug' => $case->slug,
            'short_description' => $case->short_description,
            'description' => $case->description,
            'diagnosis' => $case->diagnosis,
            'treatment_details' => $case->treatment_details,
            'procedures_performed' => $case->procedures_performed,
            'treatment_outcome' => $case->treatment_outcome,
            'treatment_start_date' => $case->treatment_start_date?->toDateString(),
            'treatment_end_date' => $case->treatment_end_date?->toDateString(),
            'patient' => [
                'display_name' => $displayName,
                'age' => $case->publish_patient_age ? ($patient?->age ?? $patient?->date_of_birth?->age) : null,
                'gender' => $case->publish_patient_gender ? $patient?->gender : null,
                'disease_types' => $case->public_disease_types_approved
                    ? DiseaseTypeResource::collection($patient?->diseaseTypes ?? collect())->resolve($request)
                    : [],
            ],
            'doctors' => TreatmentDoctorResource::collection($case->doctors),
            'images' => $case->relationLoaded('images')
                ? TreatmentImageResource::collection($case->images)
                : [],
            'documents' => $case->relationLoaded('documents')
                ? TreatmentDocumentResource::collection($case->documents)
                : [],
            'pdf' => [
                'available' => $pdfAvailable,
                'download_url' => $pdfAvailable
                    ? route('public-treatment-cases.pdf', ['case' => $case->slug])
                    : null,
            ],
            'published_at' => $case->published_at?->toIso8601String(),
            'is_featured' => $case->is_featured,
            'seo' => [
                'title' => $case->seo_title,
                'description' => $case->seo_description,
            ],
        ];
    }
}
