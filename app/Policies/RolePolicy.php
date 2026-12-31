<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return AuthorizesPermissions::check($user, 'roles.view');
    }

    public function create(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return ! $this->isProtectedRole($role)
            && AuthorizesPermissions::check($user, 'roles.update');
    }

    public function delete(User $user, Role $role): bool
    {
        return ! $this->isProtectedRole($role)
            && AuthorizesPermissions::check($user, 'roles.delete');
    }

    private function isProtectedRole(Role $role): bool
    {
        return $role->name === config('rbac.super_admin_role');
    }
}
