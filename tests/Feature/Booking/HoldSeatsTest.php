<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;

class HoldSeatsTest extends BookingTestCase
{
    public function test_lanjut_membuat_booking_pending_dengan_batas_10_menit(): void
    {
        $user = User::factory()->create();

        $response = $this->book($user, $this->seatIds('A1', 'A2', 'B4'));

        $booking = Booking::sole();
        $response->assertRedirect(route('checkout.show', $booking))->assertSessionHas('success');

        $this->assertTrue($booking->user->is($user));
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertTrue($booking->expires_at->equalTo(Carbon::parse('2026-12-04 10:10:00')));
        $this->assertNull($booking->paid_at);
        $this->assertMatchesRegularExpression('/^CTX-[A-Z0-9]{8}$/', $booking->booking_code);

        // Sabtu → harga weekend 50.000 × 3 kursi.
        $this->assertSame(150000, $booking->total_price);
        $this->assertSame([50000, 50000, 50000], $booking->bookingSeats->pluck('price')->all());
        $this->assertSame(3, $booking->bookingSeats->where('showtime_id', $this->showtime->id)->count());
    }

    public function test_harga_weekday_untuk_jadwal_hari_kerja(): void
    {
        $monday = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-07',
            'start_time' => '19:00:00',
            'price_weekday' => 40000,
            'price_weekend' => 50000,
        ]);

        $this->book(User::factory()->create(), $this->seatIds('A1', 'A2'), $monday);

        $this->assertSame(80000, Booking::sole()->total_price);
    }

    public function test_gagal_tanpa_kursi(): void
    {
        $this->book(User::factory()->create(), [])
            ->assertSessionHasErrors(['seats' => 'Pilih minimal satu kursi.']);

        $this->assertSame(0, Booking::count());
    }

    public function test_gagal_lebih_dari_delapan_kursi(): void
    {
        $nine = $this->studio->seats()->limit(9)->pluck('id')->all();

        $this->book(User::factory()->create(), $nine)
            ->assertSessionHasErrors(['seats' => 'Maksimal 8 kursi per pemesanan.']);

        $this->assertSame(0, Booking::count());
    }

    public function test_gagal_kursi_ganda_dalam_satu_request(): void
    {
        $id = $this->seat('A1')->id;

        $this->book(User::factory()->create(), [$id, $id])->assertSessionHasErrors('seats.0');

        $this->assertSame(0, Booking::count());
    }

    public function test_gagal_kursi_dari_studio_lain(): void
    {
        $otherStudio = Studio::factory()->create(['rows' => 1, 'seats_per_row' => 2]);

        $this->book(User::factory()->create(), [$this->seat('A1', $otherStudio)->id])
            ->assertSessionHas('error', 'Kursi yang dipilih tidak valid untuk jadwal ini.');

        $this->book(User::factory()->create(), [999999])
            ->assertSessionHas('error', 'Kursi yang dipilih tidak valid untuk jadwal ini.');

        $this->assertSame(0, Booking::count());
    }

    public function test_gagal_jadwal_yang_sudah_mulai(): void
    {
        $started = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-04',
            'start_time' => '09:30:00',
        ]);

        $this->book(User::factory()->create(), $this->seatIds('A1'), $started)
            ->assertSessionHas('error', 'Jadwal ini sudah dimulai dan tidak bisa dipesan lagi.');

        $this->assertSame(0, Booking::count());
    }

    public function test_tamu_tidak_bisa_memesan(): void
    {
        $this->post(route('seats.store', $this->showtime), ['seats' => $this->seatIds('A1')])
            ->assertRedirect('/login');

        $this->assertSame(0, Booking::count());
    }

    public function test_hold_kedaluwarsa_dilepas_dan_kursi_bisa_dipesan_lagi(): void
    {
        $old = $this->existingBooking(BookingStatus::Pending, ['A1'], now()->subMinute());

        $this->book(User::factory()->create(), $this->seatIds('A1'))->assertSessionMissing('error');

        $old->refresh();
        $this->assertSame(BookingStatus::Expired, $old->status);
        $this->assertSame(0, $old->bookingSeats()->count(), 'Kursi booking kedaluwarsa harus dihapus.');
        $this->assertSame(2, Booking::count(), 'Baris booking lama tetap ada sebagai riwayat.');
        $this->assertSame(1, BookingSeat::count());
    }

    public function test_kursi_booking_paid_tidak_bisa_dipesan(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['C4'], now()->subHour());

        $this->book(User::factory()->create(), $this->seatIds('C4'))
            ->assertSessionHas('error', 'Kursi C4 sudah dipesan orang lain. Silakan pilih kursi lain.');
    }
}
