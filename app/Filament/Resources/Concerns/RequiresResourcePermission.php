<?php

namespace App\Filament\Resources\Concerns;

use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;
use Illuminate\Database\Eloquent\Model;

trait RequiresResourcePermission
{
    protected static array $additionalPermissions = [];

    public static function canViewAny(): bool
    {
        return static::allows('view');
    }

    public static function canCreate(): bool
    {
        return static::allows('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::allows('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::allows('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::allows('delete');
    }

    protected static function allows(string $action): bool
    {
        $user = auth()->user();
        $permission = static::$permissionResource.'.'.$action;

        if (static::$permissionResource === 'media') {
            $permission = 'media.manage';
        }

        return AuthorizesPermissions::check(
            $user instanceof User ? $user : null,
            $permission,
        );
    }

    public static function getPermissionResource(): ?string
    {
        return static::$permissionResource ?? null;
    }

    public static function getAdditionalPermissions(): array
    {
        return static::$additionalPermissions;
    }
}
