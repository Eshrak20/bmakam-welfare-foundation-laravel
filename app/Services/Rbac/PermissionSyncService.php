<?php

namespace App\Services\Rbac;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSyncService
{
    public function __construct(private readonly PermissionDiscoveryService $discovery) {}

    public function sync(bool $apply = false): array
    {
        $guard = config('rbac.guard');
        $permissions = $this->discovery->discover()['permissions'];
        $existing = Permission::query()
            ->where('guard_name', $guard)
            ->whereIn('name', $permissions)
            ->pluck('name')
            ->sort()
            ->values()
            ->all();
        $missing = collect($permissions)->diff($existing)->values()->all();
        $created = [];

        if ($apply && $missing !== []) {
            DB::transaction(function () use ($guard, $missing, &$created): void {
                foreach ($missing as $permission) {
                    Permission::findOrCreate($permission, $guard);
                    $created[] = $permission;
                }
            });
        }

        if ($apply) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return [
            'guard' => $guard,
            'apply' => $apply,
            'permissions' => $permissions,
            'existing' => $existing,
            'missing' => $missing,
            'created' => $created,
        ];
    }
}
