<?php

namespace App\Support\Rbac;

use Filament\Resources\Resource;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionRegistry
{
    public function sync(): array
    {
        $guard = config('rbac.guard');
        $names = $this->discover();
        $created = 0;

        foreach ($names as $name) {
            $permission = Permission::query()
                ->where('guard_name', $guard)
                ->where('name', $name)
                ->first();

            if (! $permission) {
                Permission::findOrCreate($name, $guard);
                $created++;
            }
        }

        $superAdmin = Role::findOrCreate(config('rbac.super_admin_role'), $guard);
        $superAdmin->syncPermissions(
            Permission::query()->where('guard_name', $guard)->pluck('name')->all(),
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [
            'created' => $created,
            'total' => count($names),
        ];
    }

    public function discover(): array
    {
        $names = config('rbac.permissions', []);

        foreach ($this->resourceClasses() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class)) {
                continue;
            }

            if (! method_exists($resourceClass, 'getPermissionResource')) {
                continue;
            }

            $resource = $resourceClass::getPermissionResource();

            if (! is_string($resource) || $resource === '') {
                continue;
            }

            if ($resource === 'media') {
                $names[] = 'media.manage';
            } else {
                foreach (['view', 'create', 'update', 'delete'] as $action) {
                    $names[] = $resource.'.'.$action;
                }
            }

            if (method_exists($resourceClass, 'getAdditionalPermissions')) {
                $names = array_merge($names, $resourceClass::getAdditionalPermissions());
            }
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($name) => is_string($name) ? trim($name) : null,
            $names,
        ))));
    }

    private function resourceClasses(): array
    {
        $classes = [];
        $basePath = app_path('Filament/Resources');

        if (! is_dir($basePath)) {
            return $classes;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath),
        );

        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            if (! str_ends_with($file->getFilename(), 'Resource.php')) {
                continue;
            }

            $relative = str_replace($basePath.DIRECTORY_SEPARATOR, '', $file->getPathname());
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
            $relative = substr($relative, 0, -4);
            $class = 'App\\Filament\\Resources\\'.str_replace('/', '\\', $relative);

            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
