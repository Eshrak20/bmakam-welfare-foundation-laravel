<?php

namespace App\Policies;

use App\Models\ReferName;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class ReferNamePolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'refer_names.view'); }
    public function view(User $user, ReferName $referName): bool
    {
        return AuthorizesPermissions::check($user, 'refer_names.view')
            || ($user->referName && $user->referName->id === $referName->id);
    }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'refer_names.create'); }
    public function update(User $user, ReferName $referName): bool
    {
        return AuthorizesPermissions::check($user, 'refer_names.update')
            || ($user->referName && $user->referName->id === $referName->id);
    }
    public function suspend(User $user, ReferName $referName): bool { return AuthorizesPermissions::check($user, 'refer_names.suspend'); }
    public function reactivate(User $user, ReferName $referName): bool { return AuthorizesPermissions::check($user, 'refer_names.reactivate'); }
    public function revoke(User $user, ReferName $referName): bool { return AuthorizesPermissions::check($user, 'refer_names.revoke'); }
}
