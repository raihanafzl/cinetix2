<?php

namespace Tests\Feature\Admin;

use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array{0: string, 1: string}> */
    private function routes(): array
    {
        $showtime = Showtime::factory()->create();
        $film = $showtime->film;
        $studio = $showtime->studio;
        $cinema = $studio->cinema;

        return [
            ['GET', '/admin'],
            ['GET', '/admin/films'],
            ['GET', '/admin/films/create'],
            ['POST', '/admin/films'],
            ['GET', "/admin/films/{$film->id}/edit"],
            ['PUT', "/admin/films/{$film->id}"],
            ['DELETE', "/admin/films/{$film->id}"],
            ['GET', '/admin/cinemas'],
            ['POST', '/admin/cinemas'],
            ['PUT', "/admin/cinemas/{$cinema->id}"],
            ['DELETE', "/admin/cinemas/{$cinema->id}"],
            ['GET', '/admin/studios'],
            ['POST', '/admin/studios'],
            ['PUT', "/admin/studios/{$studio->id}"],
            ['DELETE', "/admin/studios/{$studio->id}"],
            ['GET', '/admin/showtimes'],
            ['POST', '/admin/showtimes'],
            ['PUT', "/admin/showtimes/{$showtime->id}"],
            ['DELETE', "/admin/showtimes/{$showtime->id}"],
        ];
    }

    public function test_user_biasa_mendapat_403_di_semua_route_admin(): void
    {
        $user = User::factory()->create();

        foreach ($this->routes() as [$method, $uri]) {
            $this->actingAs($user)->call($method, $uri)->assertForbidden();
        }

        // Tidak ada data yang berubah.
        $this->assertSame(1, Film::count());
        $this->assertSame(1, Cinema::count());
        $this->assertSame(1, Studio::count());
        $this->assertSame(1, Showtime::count());
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach ($this->routes() as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect('/login');
        }
    }

    public function test_dashboard_admin_menampilkan_ringkasan(): void
    {
        Showtime::factory()->create(['show_date' => now()->toDateString()]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Jadwal Hari Ini')
            ->assertSee('Bioskop');
    }
}
