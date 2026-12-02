<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Waktu dibekukan Jumat 4 Des 2026 10:00. Jadwal default: Sabtu 5 Des 19:00 (belum tayang). */
class BookingHistoryTest extends BookingTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /** Booking milik $this->user. */
    private function booking(BookingStatus $status, array $seats, ?Showtime $showtime = null, ?Carbon $expiresAt = null): Booking
    {
        $showtime ??= $this->showtime;

        $booking = Booking::factory()->for($this->user)->for($showtime)->create([
            'status' => $status,
            'expires_at' => $expiresAt ?? now()->addMinutes(5),
            'paid_at' => $status === BookingStatus::Paid ? now() : null,
        ]);

        foreach ($seats as $code) {
            BookingSeat::factory()->forBookingSeat($booking, $this->seat($code, $showtime->studio))->create();
        }

        return $booking;
    }

    /** Jadwal lampau di studio yang sama. */
    private function pastShowtime(string $date, string $time, array $film = []): Showtime
    {
        return Showtime::factory()
            ->for($this->studio)
            ->for(Film::factory()->create(['duration_min' => 100] + $film))
            ->create(['show_date' => $date, 'start_time' => $time]);
    }

    private function history()
    {
        return $this->actingAs($this->user)->get(route('bookings.index'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }

    public function test_user_tanpa_booking_melihat_pesan_kosong(): void
    {
        $this->history()->assertOk()->assertSee('Belum ada pemesanan.');
    }

    public function test_hanya_menampilkan_booking_milik_sendiri(): void
    {
        $mine = $this->booking(BookingStatus::Paid, ['A1']);
        $others = $this->existingBooking(BookingStatus::Paid, ['A2']); // milik user lain

        $this->history()
            ->assertOk()
            ->assertSee($mine->booking_code)
            ->assertDontSee($others->booking_code);
    }

    public function test_label_status_dan_tautan_e_ticket(): void
    {
        $paid = $this->booking(BookingStatus::Paid, ['A1']);
        $pending = $this->booking(BookingStatus::Pending, ['A2']);
        $cancelled = $this->booking(BookingStatus::Cancelled, ['A3']);
        $expired = $this->booking(BookingStatus::Expired, ['A4'], expiresAt: now()->subMinute());

        $response = $this->history()->assertOk();
        $html = $response->getContent();

        $this->assertStatusLabel($html, $paid, 'Berhasil');
        $this->assertStatusLabel($html, $pending, 'Pending');
        $this->assertStatusLabel($html, $cancelled, 'Dibatalkan');
        $this->assertStatusLabel($html, $expired, 'Dibatalkan');

        $response->assertSee('Waktu pembayaran habis')
            ->assertSee(route('tickets.show', $paid))
            ->assertDontSee(route('tickets.show', $pending))
            ->assertDontSee(route('tickets.show', $cancelled))
            ->assertDontSee(route('tickets.show', $expired))
            ->assertSee(route('checkout.show', $pending))
            ->assertDontSee('Watched</span>', false);
    }

    public function test_pending_yang_lewat_batas_waktu_tampil_dibatalkan(): void
    {
        $stale = $this->booking(BookingStatus::Pending, ['B1'], expiresAt: now()->subMinute());

        $html = $this->history()->getContent();

        $this->assertStatusLabel($html, $stale, 'Dibatalkan');
        $this->assertStringNotContainsString(route('checkout.show', $stale), $html);
    }

    public function test_tiket_paid_yang_sudah_tayang_menjadi_kartu_watched(): void
    {
        $past = $this->pastShowtime('2026-12-01', '19:00:00', ['title' => 'Film Lampau', 'poster' => 'posters/lampau.jpg']);
        $booking = $this->booking(BookingStatus::Paid, ['C2', 'C1'], $past);

        $this->history()
            ->assertOk()
            ->assertSee('Koleksi Watched')
            ->assertSee('data-watched="'.$booking->booking_code.'"', false)
            ->assertSee('Film Lampau')
            ->assertSee('1 Desember 2026')
            ->assertSee('Kursi C1, C2')
            ->assertSee($past->film->poster_url)
            ->assertSee('Simpan sebagai gambar')
            ->assertSee('watched-'.$booking->booking_code.'.png')
            ->assertSee('data-html2canvas-ignore', false)
            // Tidak dobel di daftar transaksi.
            ->assertDontSee('data-booking="'.$booking->booking_code.'"', false);
    }

    public function test_film_tanpa_poster_tetap_tampil_sebagai_watched(): void
    {
        $past = $this->pastShowtime('2026-12-01', '19:00:00', ['title' => 'Tanpa Poster', 'poster' => null]);
        $booking = $this->booking(BookingStatus::Paid, ['A1'], $past);

        $this->history()
            ->assertSee('data-watched="'.$booking->booking_code.'"', false)
            ->assertSee('Tanpa Poster')
            ->assertDontSee('<img', false);
    }

    public function test_film_yang_sedang_diputar_belum_watched(): void
    {
        // Mulai 09:00 + 100 menit = selesai 10:40; sekarang 10:00.
        $now = $this->pastShowtime('2026-12-04', '09:00:00');
        $booking = $this->booking(BookingStatus::Paid, ['A1'], $now);

        $this->history()
            ->assertDontSee('data-watched="'.$booking->booking_code.'"', false)
            ->assertSee('data-booking="'.$booking->booking_code.'"', false)
            ->assertSee(route('tickets.show', $booking));
    }

    public function test_film_yang_baru_selesai_menjadi_watched(): void
    {
        // Mulai 08:20 + 100 menit = selesai tepat 10:00.
        $ended = $this->pastShowtime('2026-12-04', '08:20:00');
        $booking = $this->booking(BookingStatus::Paid, ['A1'], $ended);

        $this->history()->assertSee('data-watched="'.$booking->booking_code.'"', false);
    }

    public function test_booking_tidak_lunas_tidak_pernah_menjadi_watched(): void
    {
        $past = $this->pastShowtime('2026-12-01', '19:00:00');
        $bookings = [
            $this->booking(BookingStatus::Pending, ['A1'], $past, now()->subDays(3)),
            $this->booking(BookingStatus::Cancelled, ['A2'], $past),
            $this->booking(BookingStatus::Expired, ['A3'], $past, now()->subDays(3)),
        ];

        $response = $this->history()->assertDontSee('Koleksi Watched');

        foreach ($bookings as $booking) {
            $response->assertDontSee('data-watched="'.$booking->booking_code.'"', false)
                ->assertSee('data-booking="'.$booking->booking_code.'"', false);
        }
    }

    public function test_daftar_transaksi_dipaginasi(): void
    {
        $codes = collect(range(1, 12))->map(fn ($i) => $this->booking(BookingStatus::Cancelled, [])->booking_code);

        // Terbaru dulu: 10 terakhir di halaman 1, 2 pertama di halaman 2.
        $page1 = $this->history()->getContent();
        $page2 = $this->actingAs($this->user)->get(route('bookings.index', ['page' => 2]))->getContent();

        $this->assertSame(10, substr_count($page1, 'data-booking="'));
        $this->assertSame(2, substr_count($page2, 'data-booking="'));
        $this->assertStringContainsString($codes[0], $page2);
        $this->assertStringContainsString($codes[11], $page1);
    }

    public function test_menu_riwayat_ada_di_navigasi(): void
    {
        $this->actingAs($this->user)->get(route('home'))
            ->assertSee(route('bookings.index'))
            ->assertSee('Riwayat');
    }

    private function assertStatusLabel(string $html, Booking $booking, string $label): void
    {
        $pattern = '/data-booking="'.preg_quote($booking->booking_code, '/').'".*?data-status-label>([^<]+)</s';
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $m);
        $this->assertSame($label, trim($m[1]), "Label status untuk {$booking->booking_code}");
    }
}
