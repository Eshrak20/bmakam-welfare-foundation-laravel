<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RbacSeeder;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_root_url_opens_the_admin_login_page(): void { $this->get('/')->assertRedirect('/admin/login'); }
    public function test_unauthenticated_admin_access_is_blocked(): void { $this->get('/admin')->assertRedirect('/admin/login'); }
    public function test_authenticated_super_admin_can_access_panel(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(Role::findByName(config('rbac.super_admin_role'), config('rbac.guard')));

        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/contact-messages');
    }
}
