<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use Filament\Facades\Filament;

class PatientPolicy
{
    public function viewAny(User $user): bool { return $this->isPanelUser($user); }
    public function view(User $user, Patient $patient): bool { return $this->isPanelUser($user); }
    public function create(User $user): bool { return $this->isPanelUser($user); }
    public function update(User $user, Patient $patient): bool { return $this->isPanelUser($user); }
    public function delete(User $user, Patient $patient): bool { return $this->isPanelUser($user); }
    public function restore(User $user, Patient $patient): bool { return $this->isPanelUser($user); }
    public function forceDelete(User $user, Patient $patient): bool { return $this->isPanelUser($user); }

    private function isPanelUser(User $user): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return $user->medical_records_access && $panel !== null && $user->canAccessPanel($panel);
    }
}
