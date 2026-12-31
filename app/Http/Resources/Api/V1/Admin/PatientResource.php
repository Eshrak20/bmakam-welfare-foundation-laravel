<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Patient $patient */
        $patient = $this->resource;

        return [
            'id' => $patient->id,
            'patient_id' => $patient->patient_code,
            'full_name' => $patient->full_name,
            'date_of_birth' => $patient->date_of_birth?->toDateString(),
            'age' => $patient->age,
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'email' => $patient->email,
            'address' => $patient->address,
            'blood_group' => $patient->blood_group,
            'emergency_contact' => [
                'name' => $patient->emergency_contact_name,
                'phone' => $patient->emergency_contact_phone,
            ],
            'medical_history' => $patient->medical_history,
            'allergies' => $patient->allergies,
            'internal_notes' => $patient->internal_notes,
            'preferred_language' => $patient->preferred_language,
            'is_active' => $patient->is_active,
            'disease_types' => $this->whenLoaded('diseaseTypes', fn () => $patient->diseaseTypes->map(fn ($diseaseType) => [
                'id' => $diseaseType->id,
                'name' => $diseaseType->name_en,
                'name_bn' => $diseaseType->name_bn,
                'name_ar' => $diseaseType->name_ar,
                'slug' => $diseaseType->slug,
            ])->values()),
            'treatment_cases' => $this->whenLoaded('treatmentCases', fn () => $patient->treatmentCases->map(fn ($case) => [
                'case_id' => $case->case_code,
                'title' => $case->title,
                'slug' => $case->slug,
                'status' => $case->status->value,
                'treatment_start_date' => $case->treatment_start_date?->toDateString(),
                'publication_approved' => $case->publication_approved,
                'doctors' => $case->doctors->map(fn ($doctor) => [
                    'doctor_id' => $doctor->doctor_code,
                    'name' => $doctor->full_name,
                ]),
            ])),
            'created_at' => $patient->created_at?->toIso8601String(),
            'updated_at' => $patient->updated_at?->toIso8601String(),
        ];
    }
}
