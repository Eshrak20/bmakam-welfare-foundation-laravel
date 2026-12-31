<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\PatientReferral;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class PatientReferralPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'referrals.manage'); }
    public function view(User $user, PatientReferral $referral): bool
    {
        if (AuthorizesPermissions::check($user, 'referrals.manage')) {
            return true;
        }
        $referName = $user->referName;
        return $referName && $referName->canAuthenticate() && (
            $referral->patient?->registered_refer_name_id === $referName->id
            || $referral->patient?->activeReferNames()->whereKey($referName->id)->exists()
        );
    }
    public function create(User $user, ?Patient $patient = null): bool
    {
        if (AuthorizesPermissions::check($user, 'referrals.manage')) {
            return true;
        }
        $referName = $user->referName;
        return $referName && $referName->canAuthenticate() && $patient && (
            $patient->registered_refer_name_id === $referName->id
            || $patient->activeReferNames()->whereKey($referName->id)->exists()
        );
    }
}
