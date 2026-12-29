<?php

namespace App\Policies;

use App\Models\TreatmentDocument;
use App\Models\User;
use Filament\Facades\Filament;

class TreatmentDocumentPolicy
{
    public function view(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }
    public function downloadPrivateDocument(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }
    public function update(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }
    public function delete(User $user, TreatmentDocument $document): bool { return $this->isPanelUser($user); }

    private function isPanelUser(User $user): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        return $user->medical_records_access && $panel !== null && $user->canAccessPanel($panel);
    }
}
