<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\PatientReferral;
use App\Models\User;
use App\Services\SocialMediaService;
use Illuminate\Support\Facades\DB;

class PatientReferralService
{
    public function create(Patient $patient, array $data, User $creator): PatientReferral
    {
        return DB::transaction(function () use ($patient, $data, $creator): PatientReferral {
            $snapshot = null;
            if (! empty($data['social_media_id'])) {
                $snapshot = app(SocialMediaService::class)
                    ->getActiveSocialMedia()
                    ->firstWhere('id', (int) $data['social_media_id'])
                    ?->platform;
            }
            $referral = PatientReferral::query()->create([
                ...$data,
                'patient_id' => $patient->id,
                'social_media_platform_snapshot' => $snapshot,
                'created_by' => $creator->id,
            ]);
            app(AuditLogService::class)->recordForUser($creator, 'patient_referral.created', $referral);
            return $referral;
        });
    }
}
