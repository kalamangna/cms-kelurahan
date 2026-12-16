<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminIdleTimeout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminIdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_active_admin_within_idle_timeout_stays_authenticated(): void
    {
        config(['session.admin_idle_timeout' => 30]);
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)
            ->withSession([AdminIdleTimeout::SESSION_KEY => now()->subMinutes(10)->timestamp])
            ->get('/admin/samaenre');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_idle_admin_exceeding_timeout_is_logged_out_and_redirected_to_login(): void
    {
        config(['session.admin_idle_timeout' => 30]);
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)
            ->withSession([AdminIdleTimeout::SESSION_KEY => now()->subMinutes(31)->timestamp])
            ->get('/admin/samaenre');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_zero_idle_timeout_disables_auto_logout(): void
    {
        config(['session.admin_idle_timeout' => 0]);
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)
            ->withSession([AdminIdleTimeout::SESSION_KEY => now()->subHours(5)->timestamp])
            ->get('/admin/samaenre');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }
}
