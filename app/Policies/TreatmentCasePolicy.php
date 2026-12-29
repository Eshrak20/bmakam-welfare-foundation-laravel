<?php

namespace App\Policies;

use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\User;
use Filament\Facades\Filament;

class TreatmentCasePolicy
{
    public function viewAny(User $user): bool { return $this->isPanelUser($user); }
    public function view(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function create(User $user): bool { return $this->isPanelUser($user); }
    public function update(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function delete(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function restore(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function forceDelete(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function publish(User $user, TreatmentCase $case): bool { return $this->isPanelUser($user); }
    public function viewPrivateDocument(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }
    public function downloadPrivateDocument(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }

    private function isPanelUser(User $user): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return $user->medical_records_access && $panel !== null && $user->canAccessPanel($panel);
    }
}
