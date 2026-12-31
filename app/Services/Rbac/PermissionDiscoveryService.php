<?php

namespace App\Services\Rbac;

class PermissionDiscoveryService
{
    public function discover(): array
    {
        $permissions = collect(config('rbac.permissions', []))
            ->filter(fn (mixed $permission): bool => is_string($permission) && $permission !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'permissions' => $permissions,
            'unmapped' => [],
        ];
    }
}
