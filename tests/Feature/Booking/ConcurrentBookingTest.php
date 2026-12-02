<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Exceptions\SeatUnavailableException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Showtime;
use App\Models\User;
use App\Services\BookingService;

class ConcurrentBookingTest extends BookingTestCase
{
    public function test_dua_user_memesan_kursi_yang_sama_hanya_satu_berhasil(): void
    {
        $alice = User::factory()->create();
        $budi = User::factory()->create();
        $seat = $this->seatIds('B2');

        $first = $this->book($alice, $seat);
        $second = $this->book($budi, $seat);

        $booking = Booking::sole();
        $first->assertRedirect(route('bookings.show', $booking));
        $this->assertTrue($booking->user->is($alice));
        $this->assertSame(BookingStatus::Pending, $booking->status);

        $second->assertRedirect(route('seats.show', $this->showtime))
            ->assertSessionHas('error', 'Kursi B2 sudah dipesan orang lain. Silakan pilih kursi lain.');

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSeat::count());
        $this->assertSame(0, $budi->bookings()->count());
    }

    /**
     * Simulasi race sungguhan: kedua request membaca status kursi sebelum
     * yang lain menulis (pengecekan aplikasi melihat kursi masih kosong).
     * Constraint UNIQUE (showtime_id, seat_id) harus menolak yang kedua,
     * dan transaksinya di-rollback tanpa meninggalkan booking.
     */
    public function test_constraint_unik_menolak_kursi_ganda_walau_pengecekan_aplikasi_terlewati(): void
    {
        $staleReadService = new class extends BookingService
        {
            protected function occupiedSeatIds(Showtime $showtime): array
            {
                return []; // seolah membaca data sebelum transaksi lain commit
            }
        };
        $this->app->instance(BookingService::class, $staleReadService);

        $alice = User::factory()->create();
        $budi = User::factory()->create();
        $seats = $this->seatIds('C1');

        $this->book($alice, $seats)->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->book($budi, $seats)
            ->assertRedirect(route('seats.show', $this->showtime))
            ->assertSessionHas('error', 'Sebagian kursi yang Anda pilih baru saja dipesan orang lain. Silakan pilih kursi lain.');

        $this->assertSame(1, Booking::count(), 'Booking kedua harus ikut di-rollback.');
        $this->assertSame(1, BookingSeat::count());
        $this->assertSame(0, $budi->bookings()->count());
    }

    public function test_service_langsung_melempar_exception_untuk_kursi_ganda(): void
    {
        $service = app(BookingService::class);
        $seats = $this->seatIds('A1');

        $service->hold(User::factory()->create(), $this->showtime, $seats);

        $this->expectException(SeatUnavailableException::class);
        $service->hold(User::factory()->create(), $this->showtime, $seats);
    }

    public function test_pesanan_dengan_sebagian_kursi_bentrok_ditolak_seluruhnya(): void
    {
        $alice = User::factory()->create();
        $budi = User::factory()->create();

        $this->book($alice, $this->seatIds('A1', 'A2'))->assertSessionMissing('error');

        $this->book($budi, $this->seatIds('A2', 'A3'))
            ->assertSessionHas('error', 'Kursi A2 sudah dipesan orang lain. Silakan pilih kursi lain.');

        // A3 tidak tersimpan sebagian untuk Budi.
        $this->assertSame(0, $budi->bookings()->count());
        $this->assertFalse(BookingSeat::where('seat_id', $this->seat('A3')->id)->exists());
        $this->assertSame(2, BookingSeat::count());
    }

    public function test_kursi_berbeda_di_jadwal_sama_boleh_dipesan_bersamaan(): void
    {
        $this->book(User::factory()->create(), $this->seatIds('A1'))->assertSessionMissing('error');
        $this->book(User::factory()->create(), $this->seatIds('A2'))->assertSessionMissing('error');

        $this->assertSame(2, Booking::count());
    }

    public function test_kursi_sama_di_jadwal_berbeda_boleh_dipesan(): void
    {
        $other = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-06',
            'start_time' => '19:00:00',
        ]);

        $this->book(User::factory()->create(), $this->seatIds('A1'))->assertSessionMissing('error');
        $this->book(User::factory()->create(), $this->seatIds('A1'), $other)->assertSessionMissing('error');

        $this->assertSame(2, BookingSeat::count());
    }
}
