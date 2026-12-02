<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_membuka_dashboard_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Admin');
    }

    public function test_user_biasa_tidak_bisa_membuka_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_user_dengan_email_berdomain_admin_tetap_ditolak_jika_role_user(): void
    {
        // Role ditentukan kolom users.role, bukan domain email.
        $user = User::factory()->create(['email' => 'palsu@admin.com']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_menu_admin_hanya_tampil_untuk_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertDontSee(route('admin.dashboard'));

        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertOk()
            ->assertSee(route('admin.dashboard'));
    }
}
