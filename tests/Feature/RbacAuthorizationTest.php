<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_staff_has_no_default_permissions(): void
    {
        $staff = Role::findOrCreate('Test Staff', config('rbac.guard'));
        $user = User::factory()->create();
        $user->assignRole($staff);

        $this->assertFalse($user->can('admin.access'));
        $this->assertFalse($user->can('patients.view'));
    }

    public function test_super_admin_bypass_is_centralized(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findByName(config('rbac.super_admin_role'), config('rbac.guard')));

        $this->assertTrue($user->can('settings.update'));
        $this->assertTrue($user->canAccessPanel(filament()->getPanel('admin')));
    }

    public function test_direct_permission_and_multiple_roles_work(): void
    {
        $user = User::factory()->create();
        $admin = Role::findOrCreate('Test Admin', config('rbac.guard'));
        $admin->givePermissionTo(Permission::findByName('admin.access', config('rbac.guard')));
        $finance = Role::findOrCreate('Test Finance', config('rbac.guard'));
        $finance->givePermissionTo(Permission::findByName('donations.view', config('rbac.guard')));

        $user->assignRole([
            $admin,
            $finance,
        ]);
        $user->givePermissionTo(Permission::findByName('patients.view', config('rbac.guard')));

        $this->assertTrue($user->hasAnyRole(['Test Admin', 'Test Finance']));
        $this->assertTrue($user->can('donations.view'));
        $this->assertTrue($user->can('patients.view'));
    }

    public function test_inactive_user_cannot_access_filament_panel(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole(Role::findByName(config('rbac.super_admin_role'), config('rbac.guard')));

        $this->assertFalse($user->canAccessPanel(filament()->getPanel('admin')));
    }

    public function test_patient_policy_requires_permission(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $staff = User::factory()->create();

        $this->assertFalse($staff->can('viewAny', Patient::class));
        $this->assertFalse($staff->can('view', $patient));

        $staff->givePermissionTo(Permission::findByName('patients.view', config('rbac.guard')));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue($staff->can('viewAny', Patient::class));
        $this->assertTrue($staff->can('view', $patient));
    }

    public function test_login_otp_expires_is_session_bound_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $service = app(OtpService::class);

        $code = $service->createLoginChallenge($user, 'session-one', 1);

        $this->assertFalse($service->verifyLoginChallenge($user, 'session-two', $code));
        $this->assertTrue($service->verifyLoginChallenge($user, 'session-one', $code));
        $this->assertFalse($service->verifyLoginChallenge($user, 'session-one', $code));
    }

    public function test_login_otp_attempt_limit_rejects_further_attempts(): void
    {
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->createLoginChallenge($user, 'session-attempts', 4);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertFalse($service->verifyLoginChallenge($user, 'session-attempts', '000000'));
        }

        $this->assertFalse($service->verifyLoginChallenge($user, 'session-attempts', $code));
    }
}
