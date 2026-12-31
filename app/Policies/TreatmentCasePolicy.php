<?php

namespace App\Policies;

use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class TreatmentCasePolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
    public function view(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'treatment_cases.create'); }
    public function update(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.update'); }
    public function delete(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'treatment_cases.delete'); }
    public function restore(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.delete'); }
    public function forceDelete(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.delete'); }
    public function publish(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.publish'); }
    public function approvePublication(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.approve_publication'); }
    public function manageConsent(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.manage_consent'); }
    public function generatePdf(User $user, TreatmentCase $case): bool { return AuthorizesPermissions::check($user, 'treatment_cases.generate_pdf'); }
    public function viewPrivateDocument(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
    public function downloadPrivateDocument(User $user, TreatmentDocument $document): bool { return AuthorizesPermissions::check($user, 'treatment_cases.view'); }
}
