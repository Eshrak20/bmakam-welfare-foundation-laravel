<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return AuthorizesPermissions::any($user, ['patients.view', 'patients.view_all', 'patients.view_assigned']);
    }

    public function view(User $user, Patient $patient): bool
    {
        if (AuthorizesPermissions::check($user, 'patients.view_all')) {
            return true;
        }

        if (! AuthorizesPermissions::any($user, ['patients.view', 'patients.view_assigned'])) {
            return false;
        }
        if ($user->referName) {
            return $this->canAccessReferNamePatient($user, $patient);
        }

        return AuthorizesPermissions::check($user, 'patients.view');
    }

    public function create(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'patients.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        if (! AuthorizesPermissions::check($user, 'patients.update')) {
            return false;
        }
        if (! $user->referName) {
            return true;
        }

        return $this->canAccessReferNamePatient($user, $patient);
    }

    private function canAccessReferNamePatient(User $user, Patient $patient): bool
    {
        $referName = $user->referName;
        if ($referName && $referName->canAuthenticate()) {
            if ($patient->registered_refer_name_id === $referName->id) {
                return true;
            }

            return $patient->activeReferNames()->whereKey($referName->id)->exists();
        }

        return AuthorizesPermissions::check($user, 'patients.view_all');
    }

    public function delete(User $user, Patient $patient): bool
    {
        if ($user->referName) {
            return false;
        }

        return AuthorizesPermissions::check($user, 'patients.delete');
    }

    public function deleteAny(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'patients.delete');
    }

    public function restore(User $user, Patient $patient): bool
    {
        return AuthorizesPermissions::check($user, 'patients.delete');
    }

    public function forceDelete(User $user, Patient $patient): bool
    {
        return AuthorizesPermissions::check($user, 'patients.delete');
    }
}
