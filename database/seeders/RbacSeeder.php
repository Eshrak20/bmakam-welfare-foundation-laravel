<?php

namespace Database\Seeders;

use App\Support\Rbac\PermissionRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $guard = config('rbac.guard');

        app(PermissionRegistry::class)->sync();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
