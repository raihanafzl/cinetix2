<?php

namespace Tests\Feature\Ticket;

use App\Enums\BookingStatus;
use App\Models\User;
use App\Services\TicketService;
use Tests\Feature\Booking\BookingTestCase;

class ETicketTest extends BookingTestCase
{
    public function test_pemilik_melihat_e_ticket_lengkap(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['B2', 'A3']);
        $booking->load('showtime.studio.cinema');

        $response = $this->actingAs($booking->user)->get(route('tickets.show', $booking));

        $response->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Film Uji')
            ->assertSee('19:00–20:40')
            ->assertSee($booking->showtime->studio->name)
            ->assertSee($booking->showtime->studio->cinema->name)
            ->assertSee('A3, B2')
            ->assertSee('Lunas · Siap digunakan')
            ->assertSee('<svg', false);
    }

    public function test_qr_berisi_kode_booking(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);
        $other = $this->existingBooking(BookingStatus::Paid, ['A2']);
        $service = app(TicketService::class);

        $qr = $service->qrSvg($booking);

        $this->assertStringStartsWith('<svg', ltrim($qr));
        $this->assertNotSame($qr, $service->qrSvg($other));

        $this->actingAs($booking->user)->get(route('tickets.show', $booking))
            ->assertOk()
            ->assertSee($qr, false);
    }

    public function test_user_lain_mendapat_403(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);

        $this->actingAs(User::factory()->create())
            ->get(route('tickets.show', $booking))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);

        $this->get(route('tickets.show', $booking))->assertRedirect(route('login'));
    }

    public function test_booking_belum_lunas_tidak_punya_e_ticket(): void
    {
        foreach ([BookingStatus::Pending, BookingStatus::Expired, BookingStatus::Cancelled] as $i => $status) {
            $booking = $this->existingBooking($status, ['C'.($i + 1)]);

            $this->actingAs($booking->user)
                ->get(route('tickets.show', $booking))
                ->assertRedirect(route('bookings.show', $booking))
                ->assertSessionHas('error', 'E-ticket tersedia setelah pembayaran lunas.');
        }
    }

    public function test_tiket_yang_sudah_dipakai_ditandai(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);
        $booking->update(['checked_in_at' => now()]);

        $this->actingAs($booking->user)->get(route('tickets.show', $booking))
            ->assertOk()
            ->assertSee('Sudah digunakan')
            ->assertDontSee('Siap digunakan');
    }

    public function test_detail_pesanan_lunas_menautkan_e_ticket(): void
    {
        $paid = $this->existingBooking(BookingStatus::Paid, ['A1']);
        $pending = $this->existingBooking(BookingStatus::Pending, ['A2']);

        $this->actingAs($paid->user)->get(route('bookings.show', $paid))
            ->assertOk()
            ->assertSee(route('tickets.show', $paid))
            ->assertSee('Lihat E-Ticket');

        $this->actingAs($pending->user)->get(route('bookings.show', $pending))
            ->assertDontSee('Lihat E-Ticket');
    }
}
