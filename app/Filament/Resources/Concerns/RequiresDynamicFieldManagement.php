<?php

namespace App\Filament\Resources\Concerns;

use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;
use Illuminate\Database\Eloquent\Model;

trait RequiresDynamicFieldManagement
{
    public static function canViewAny(): bool
    {
        return static::authorized();
    }

    public static function canCreate(): bool
    {
        return static::authorized();
    }

    public static function canEdit(Model $record): bool
    {
        return static::authorized();
    }

    public static function canDelete(Model $record): bool
    {
        return static::authorized();
    }

    public static function canDeleteAny(): bool
    {
        return static::authorized();
    }

    private static function authorized(): bool
    {
        $user = auth()->user();

        return AuthorizesPermissions::check($user instanceof User ? $user : null, 'dynamic_fields.manage');
    }
}
