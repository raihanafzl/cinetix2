<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('No. HP');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect('/');

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('Test User', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame(UserRole::User, $user->fresh()->role);
    }

    public function test_registrasi_gagal_tanpa_nomor_hp(): void
    {
        $this->post('/register', $this->payload(['phone' => '']))
            ->assertSessionHasErrors(['phone' => 'Nomor HP wajib diisi.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_registrasi_gagal_dengan_format_nomor_hp_salah(): void
    {
        foreach (['12345', '0212345678', '08abc1234567', '0812345678901234567'] as $phone) {
            $this->post('/register', $this->payload(['phone' => $phone]))
                ->assertSessionHasErrors('phone');
        }

        $this->assertGuest();
    }

    public function test_format_nomor_hp_62_diterima(): void
    {
        $this->post('/register', $this->payload(['phone' => '+6281234567890']))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_tidak_bisa_mendaftar_sebagai_admin_lewat_request(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin']))
            ->assertRedirect('/');

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertFalse($user->fresh()->isAdmin());
    }
}
