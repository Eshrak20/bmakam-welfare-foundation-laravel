<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;
use Filament\Facades\Filament;

class DoctorPolicy
{
    public function viewAny(User $user): bool { return $this->isPanelUser($user); }
    public function view(User $user, Doctor $doctor): bool { return $this->isPanelUser($user); }
    public function create(User $user): bool { return $this->isPanelUser($user); }
    public function update(User $user, Doctor $doctor): bool { return $this->isPanelUser($user); }
    public function delete(User $user, Doctor $doctor): bool { return $this->isPanelUser($user); }
    public function restore(User $user, Doctor $doctor): bool { return $this->isPanelUser($user); }
    public function forceDelete(User $user, Doctor $doctor): bool { return $this->isPanelUser($user); }

    private function isPanelUser(User $user): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return $user->medical_records_access && $panel !== null && $user->canAccessPanel($panel);
    }
}
