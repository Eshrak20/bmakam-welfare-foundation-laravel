<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (! $email || ! $password) { throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be set before seeding.'); }
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        if (Schema::hasTable('roles')) {
            $role = Role::findOrCreate(config('rbac.super_admin_role'), config('rbac.guard'));
            $user->assignRole($role);
        }
    }
}
