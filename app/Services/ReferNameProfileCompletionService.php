<?php

namespace App\Services;

use App\Models\DynamicFieldDefinition;
use App\Models\ReferName;

class ReferNameProfileCompletionService
{
    public function calculate(ReferName $referName): array
    {
        $requiredFields = [
            'first_name' => filled($referName->first_name),
            'last_name' => filled($referName->last_name),
            'email' => filled($referName->email),
            'phone' => filled($referName->phone),
            'profession' => filled($referName->profession),
            'profile_photo' => filled($referName->profile_photo_path),
            'signature' => filled($referName->signature_path),
            'original_cv' => filled($referName->original_cv_path),
            'permanent_address' => $referName->permanentAddress()->exists(),
            'present_address' => $referName->presentAddress()->exists(),
        ];

        $dynamicFields = DynamicFieldDefinition::query()
            ->where('entity_type', 'refer_name')
            ->where('is_active', true)
            ->where('is_required', true)
            ->get();
        foreach ($dynamicFields as $field) {
            $requiredFields['dynamic_field:'.$field->internal_key] = \Illuminate\Support\Facades\DB::table('dynamic_field_values')
                ->where('entity_type', 'refer_name')
                ->where('entity_id', $referName->id)
                ->where('field_id', $field->id)
                ->whereNotNull('value')
                ->exists();
        }

        $complete = collect($requiredFields)->filter()->count();
        $total = count($requiredFields);
        $percentage = $total === 0 ? 100 : (int) round(($complete / $total) * 100);
        $missing = collect($requiredFields)->reject(fn (bool $value): bool => $value)->keys()->values()->all();
        $referName->forceFill(['profile_completion' => $percentage])->saveQuietly();
        return [
            'percentage' => $percentage,
            'missing' => $missing,
            'complete' => $complete,
            'total' => $total,
        ];
    }
}
