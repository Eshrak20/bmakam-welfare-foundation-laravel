<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_root_url_opens_the_admin_login_page(): void { $this->get('/')->assertRedirect('/admin/login'); }
    public function test_unauthenticated_admin_access_is_blocked(): void { $this->get('/admin')->assertRedirect('/admin/login'); }
    public function test_authenticated_admin_can_access_panel(): void { $this->actingAs(User::factory()->create())->get('/admin')->assertRedirect('/admin/contact-messages'); }
}
