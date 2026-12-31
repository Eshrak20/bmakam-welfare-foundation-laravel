<?php

namespace App\Policies;

use App\Models\TreatmentDocument;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class TreatmentDocumentPolicy
{
    public function view(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
    public function downloadPrivateDocument(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
    public function update(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.update'); }
    public function delete(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.delete'); }
}
