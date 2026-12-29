<?php

namespace App\Http\Resources\Api\V1\Public;

use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TreatmentDoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Doctor $doctor */
        $doctor = $this->resource;

        return [
            'doctor_id' => $doctor->doctor_code,
            'name' => $doctor->full_name,
            'qualifications' => $doctor->qualifications,
            'specialty' => $doctor->specialty,
            'designation' => $doctor->designation,
            'professional_biography' => $doctor->professional_biography,
            'official_phone' => $doctor->public_contact_approved ? $doctor->official_phone : null,
            'official_email' => $doctor->public_contact_approved ? $doctor->official_email : null,
            'chamber_address' => $doctor->public_contact_approved ? $doctor->chamber_address : null,
            'workplace' => $doctor->workplace,
            'profile_image' => filled($doctor->profile_image_path)
                && Storage::disk('local')->exists($doctor->profile_image_path)
                    ? route('public-doctors.image', ['doctor' => $doctor->doctor_code])
                    : null,
            'role' => $doctor->pivot?->role,
        ];
    }
}
