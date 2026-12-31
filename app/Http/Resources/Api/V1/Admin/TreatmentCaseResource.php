<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Http\Resources\Api\V1\DiseaseTypeResource;
use App\Models\TreatmentCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var TreatmentCase $case */
        $case = $this->resource;

        return [
            'id' => $case->id,
            'case_id' => $case->case_code,
            'patient_id' => $case->patient_id,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $case->patient->id,
                'patient_id' => $case->patient->patient_code,
                'full_name' => $case->patient->full_name,
                'phone' => $case->patient->phone,
                'disease_types' => DiseaseTypeResource::collection($case->patient->diseaseTypes)->resolve($request),
            ]),
            'title' => $case->title,
            'slug' => $case->slug,
            'short_description' => $case->short_description,
            'description' => $case->description,
            'diagnosis' => $case->diagnosis,
            'treatment_details' => $case->treatment_details,
            'treatment_plan' => $case->treatment_plan,
            'procedures_performed' => $case->procedures_performed,
            'treatment_outcome' => $case->treatment_outcome,
            'progress_information' => $case->progress_information,
            'follow_up_information' => $case->follow_up_information,
            'treatment_start_date' => $case->treatment_start_date?->toDateString(),
            'treatment_end_date' => $case->treatment_end_date?->toDateString(),
            'status' => $case->status->value,
            'is_active' => $case->is_active,
            'is_featured' => $case->is_featured,
            'public_identity_type' => $case->public_identity_type->value,
            'public_display_name' => $case->public_display_name,
            'public_name_approved' => $case->public_name_approved,
            'publish_patient_age' => $case->publish_patient_age,
            'publish_patient_gender' => $case->publish_patient_gender,
            'consent_status' => $case->consent_status->value,
            'consent_at' => $case->consent_at?->toIso8601String(),
            'consent_notes' => $case->consent_notes,
            'publication_approved' => $case->publication_approved,
            'publication_approved_at' => $case->publication_approved_at?->toIso8601String(),
            'public_disease_types_approved' => $case->public_disease_types_approved,
            'public_disease_types_approved_at' => $case->public_disease_types_approved_at?->toIso8601String(),
            'doctors' => $this->whenLoaded('doctors', fn () => $case->doctors->map(fn ($doctor) => [
                'id' => $doctor->id,
                'doctor_id' => $doctor->doctor_code,
                'full_name' => $doctor->full_name,
                'role' => $doctor->pivot->role,
                'sort_order' => $doctor->pivot->sort_order,
            ])),
            'images' => $this->whenLoaded('images', fn () => $case->images->map(fn ($image) => [
                'id' => $image->id,
                'caption' => $image->caption,
                'image_type' => $image->image_type,
                'is_public' => $image->is_public,
                'public_approved' => $image->public_approved,
            ])),
            'documents' => $this->whenLoaded('documents', fn () => $case->documents->map(fn ($document) => [
                'id' => $document->id,
                'title' => $document->title,
                'document_type' => $document->document_type,
                'is_public' => $document->is_public,
                'public_approved' => $document->public_approved,
            ])),
            'pdf_generated_at' => $case->pdf_generated_at?->toIso8601String(),
            'pdf_outdated_at' => $case->pdf_outdated_at?->toIso8601String(),
            'created_at' => $case->created_at?->toIso8601String(),
            'updated_at' => $case->updated_at?->toIso8601String(),
        ];
    }
}
