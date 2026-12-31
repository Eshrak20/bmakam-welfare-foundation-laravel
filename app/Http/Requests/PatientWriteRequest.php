<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class PatientWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isMethod('POST')) {
            return $user->can('create', Patient::class);
        }

        $patient = Patient::query()->find($this->route('patient'));

        return $patient instanceof Patient && $user->can('update', $patient);
    }

    public function rules(): array
    {
        $fullNameRule = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'full_name' => [$fullNameRule, 'string', 'max:255'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'age' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:125'],
            'gender' => ['sometimes', 'nullable', 'in:female,male,other,undisclosed'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'blood_group' => ['sometimes', 'nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'medical_history' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'allergies' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'preferred_language' => ['sometimes', 'nullable', 'in:en,bn,ar'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'disease_type_ids' => ['sometimes', 'nullable', 'array', 'max:50'],
            'disease_type_ids.*' => ['required', 'integer', 'distinct', 'exists:disease_types,id'],
        ];
    }
}
