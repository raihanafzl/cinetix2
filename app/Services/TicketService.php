<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TicketService
{
    /** SVG QR Code yang isinya hanya kode booking. */
    public function qrSvg(Booking $booking, int $size = 220): string
    {
        $svg = (string) QrCode::format('svg')->size($size)->margin(1)->errorCorrection('M')->generate($booking->booking_code);

        // Buang deklarasi XML agar bisa disisipkan langsung ke HTML.
        return trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg));
    }

    /** Normalisasi input petugas: huruf besar, tanpa spasi. */
    public function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', $code));
    }

    public function validate(string $code): TicketValidation
    {
        $code = $this->normalizeCode($code);

        $booking = Booking::with(['user', 'showtime.film', 'showtime.studio.cinema', 'bookingSeats.seat'])
            ->where('booking_code', $code)
            ->first();

        return $booking
            ? $this->evaluate($booking)
            : new TicketValidation(TicketValidation::NOT_FOUND, "Tidak ada pemesanan dengan kode {$code}.");
    }

    /**
     * Tandai tiket sudah masuk. Status dicek ulang di dalam transaksi
     * dengan lock agar dua petugas tidak bisa check-in tiket yang sama.
     *
     * @throws BusinessRuleException jika tiket tidak valid saat ini
     */
    public function checkIn(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $locked = Booking::with(['showtime.film'])->lockForUpdate()->findOrFail($booking->id);

            $result = $this->evaluate($locked);

            if (! $result->isValid()) {
                throw new BusinessRuleException("Tiket {$locked->booking_code} tidak bisa ditandai masuk: {$result->message}");
            }

            $locked->update(['checked_in_at' => now()]);

            return $locked;
        });
    }

    private function evaluate(Booking $booking): TicketValidation
    {
        $showtime = $booking->showtime;

        if ($booking->status !== BookingStatus::Paid) {
            return new TicketValidation(
                TicketValidation::UNPAID,
                "Status pemesanan: {$booking->status->label()}. Tiket hanya berlaku untuk pemesanan yang lunas.",
                $booking,
            );
        }

        if ($booking->checked_in_at) {
            return new TicketValidation(
                TicketValidation::USED,
                'Tiket sudah digunakan pada '.$booking->checked_in_at->translatedFormat('j F Y H:i').'.',
                $booking,
            );
        }

        if ($showtime->endsAt()->lte(now())) {
            return new TicketValidation(
                TicketValidation::ENDED,
                'Film sudah selesai diputar pada '.$showtime->endsAt()->translatedFormat('j F Y H:i').'.',
                $booking,
            );
        }

        if (! $showtime->show_date->isToday()) {
            return new TicketValidation(
                TicketValidation::NOT_TODAY,
                'Tiket untuk '.$showtime->startsAt()->translatedFormat('l, j F Y').', bukan hari ini.',
                $booking,
            );
        }

        return new TicketValidation(TicketValidation::VALID, 'Tiket sah dan belum digunakan.', $booking);
    }
}
