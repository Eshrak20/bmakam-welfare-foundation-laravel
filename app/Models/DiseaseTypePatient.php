<?php

namespace App\Models;

use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentCaseService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class DiseaseTypePatient extends Pivot
{
    protected $table = 'disease_type_patient';

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function diseaseType(): BelongsTo
    {
        return $this->belongsTo(DiseaseType::class);
    }

    protected static function booted(): void
    {
        static::created(function (DiseaseTypePatient $assignment): void {
            $patient = $assignment->patient;
            if ($patient) {
                app(AuditLogService::class)->record('patient.disease_type_assigned', $patient, [
                    'disease_type_id' => $assignment->disease_type_id,
                ]);
                static::revokePublicApprovals($patient);
            }
        });

        static::deleted(function (DiseaseTypePatient $assignment): void {
            $patient = $assignment->patient;
            if ($patient) {
                app(AuditLogService::class)->record('patient.disease_type_unassigned', $patient, [
                    'disease_type_id' => $assignment->disease_type_id,
                ]);
                static::revokePublicApprovals($patient);
            }
        });
    }

    private static function revokePublicApprovals(Patient $patient): void
    {
        $patient->treatmentCases()
            ->where('public_disease_types_approved', true)
            ->get()
            ->each(fn (TreatmentCase $case) => app(TreatmentCaseService::class)
                ->revokePublicDiseaseTypesApproval($case));
    }
}
