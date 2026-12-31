<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    public function test_google_created_accounts_are_not_allowed_into_the_admin_panel_without_approval(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-pending',
            'is_active' => false,
        ]);

        $this->assertFalse($user->canAccessPanel(filament()->getPanel('admin')));
    }

    public function test_approved_admins_have_email_authentication_enabled(): void
    {
        Permission::create(['name' => 'admin.access', 'guard_name' => 'web']);
        $user = User::factory()->create(['email_authentication_enabled' => true]);
        $user->givePermissionTo('admin.access');

        $this->assertTrue($user->hasEmailAuthentication());
        $this->assertTrue($user->canAccessPanel(filament()->getPanel('admin')));
    }
}
