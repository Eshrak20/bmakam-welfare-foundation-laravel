<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Doctor $doctor */
        $doctor = $this->resource;

        return [
            'id' => $doctor->id,
            'doctor_id' => $doctor->doctor_code,
            'full_name' => $doctor->full_name,
            'qualifications' => $doctor->qualifications,
            'specialty' => $doctor->specialty,
            'designation' => $doctor->designation,
            'medical_registration_number' => $doctor->medical_registration_number,
            'official_phone' => $doctor->official_phone,
            'official_email' => $doctor->official_email,
            'chamber_address' => $doctor->chamber_address,
            'workplace' => $doctor->workplace,
            'professional_biography' => $doctor->professional_biography,
            'languages' => $doctor->languages,
            'personal_phone' => $doctor->personal_phone,
            'personal_email' => $doctor->personal_email,
            'personal_address' => $doctor->personal_address,
            'internal_notes' => $doctor->internal_notes,
            'is_active' => $doctor->is_active,
            'public_profile_approved' => $doctor->public_profile_approved,
            'public_contact_approved' => $doctor->public_contact_approved,
            'treatment_cases' => $this->whenLoaded('treatmentCases', fn () => $doctor->treatmentCases->map(fn ($case) => [
                'case_id' => $case->case_code,
                'title' => $case->title,
                'slug' => $case->slug,
                'status' => $case->status->value,
                'treatment_start_date' => $case->treatment_start_date?->toDateString(),
                'patient' => [
                    'patient_id' => $case->patient?->patient_code,
                    'full_name' => $case->patient?->full_name,
                ],
            ])),
            'created_at' => $doctor->created_at?->toIso8601String(),
        ];
    }
}
