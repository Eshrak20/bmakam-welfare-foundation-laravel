<?php

namespace App\Services;

use App\Models\DiseaseType;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientDiseaseTypeService
{
    public function sync(Patient $patient, array $diseaseTypeIds): void
    {
        DB::transaction(function () use ($patient, $diseaseTypeIds): void {
            $patient->diseaseTypes()->sync($this->validatedIds($patient, $diseaseTypeIds));
        });
    }

    public function validatedIds(?Patient $patient, array $diseaseTypeIds): array
    {
        $diseaseTypeIds = collect($diseaseTypeIds)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $currentIds = $patient?->diseaseTypes()
            ->pluck('disease_types.id')
            ->map(fn ($id): int => (int) $id)
            ->all() ?? [];
        $types = DiseaseType::query()->whereIn('id', $diseaseTypeIds)->get(['id', 'is_active']);

        if ($types->count() !== \count($diseaseTypeIds)) {
            throw ValidationException::withMessages([
                'disease_type_ids' => 'One or more selected disease types do not exist.',
            ]);
        }

        $inactiveNewIds = $types
            ->where('is_active', false)
            ->pluck('id')
            ->diff($currentIds)
            ->values();

        if ($inactiveNewIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'disease_type_ids' => 'Inactive disease types cannot be newly assigned.',
            ]);
        }

        return $diseaseTypeIds;
    }
}
