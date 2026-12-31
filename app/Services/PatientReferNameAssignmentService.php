<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\PatientReferNameAssignment;
use App\Models\ReferName;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PatientReferNameAssignmentService
{
    public function assign(Patient $patient, ReferName $referName, User $actor, ?string $reason = null): PatientReferNameAssignment
    {
        return DB::transaction(function () use ($patient, $referName, $actor, $reason): PatientReferNameAssignment {
            $existing = PatientReferNameAssignment::query()
                ->where('patient_id', $patient->id)
                ->where('refer_name_id', $referName->id)
                ->whereNull('revoked_at')
                ->first();
            if ($existing) {
                return $existing;
            }
            $assignment = PatientReferNameAssignment::query()->create([
                'patient_id' => $patient->id,
                'refer_name_id' => $referName->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'assignment_reason' => $reason,
            ]);
            app(AuditLogService::class)->recordForUser($actor, 'patient.refer_name_assigned', $patient, [
                'refer_name_id' => $referName->id,
                'reason' => $reason,
            ]);
            return $assignment;
        });
    }

    public function revoke(PatientReferNameAssignment $assignment, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($assignment, $actor, $reason): void {
            $assignment->forceFill([
                'revoked_by' => $actor->id,
                'revoked_at' => now(),
                'revocation_reason' => $reason,
            ])->save();
            app(AuditLogService::class)->recordForUser($actor, 'patient.refer_name_assignment_revoked', $assignment->patient, [
                'refer_name_id' => $assignment->refer_name_id,
                'reason' => $reason,
            ]);
        });
    }
}
