<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menandai booking pending yang lewat expires_at sebagai expired dan
 * menghapus baris booking_seats-nya agar kursi bebas kembali.
 * Dijadwalkan tiap menit (routes/console.php).
 */
class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai booking pending yang lewat batas waktu sebagai expired dan bebaskan kursinya';

    public function handle(BookingService $bookings): int
    {
        $count = DB::transaction(fn () => $bookings->releaseExpired());

        $this->info("{$count} pemesanan kedaluwarsa dilepas.");

        return self::SUCCESS;
    }
}
