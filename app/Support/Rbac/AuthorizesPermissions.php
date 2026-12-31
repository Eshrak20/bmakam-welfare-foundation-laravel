<?php

namespace App\Support\Rbac;

use App\Models\User;

class AuthorizesPermissions
{
    public static function check(?User $user, string $permission): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole(config('rbac.super_admin_role'))) {
            return true;
        }

        return $user->can($permission);
    }

    public static function authorize(?User $user, string $permission): void
    {
        abort_unless(static::check($user, $permission), 403);
    }

    public static function any(?User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (is_string($permission) && static::check($user, $permission)) {
                return true;
            }
        }

        return false;
    }
}
