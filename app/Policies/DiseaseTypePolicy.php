<?php

namespace App\Policies;

use App\Models\DiseaseType;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class DiseaseTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user, 'view');
    }

    public function view(User $user, DiseaseType $diseaseType): bool
    {
        return $this->canManage($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->canManage($user, 'create');
    }

    public function update(User $user, DiseaseType $diseaseType): bool
    {
        return $this->canManage($user, 'update');
    }

    public function delete(User $user, DiseaseType $diseaseType): bool
    {
        return $this->canManage($user, 'delete')
            && ! $diseaseType->patients()->exists();
    }

    private function canManage(User $user, string $action): bool
    {
        return AuthorizesPermissions::check($user, 'admin.access')
            && AuthorizesPermissions::check($user, "disease_types.{$action}");
    }
}
