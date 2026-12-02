<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Riwayat pemesanan milik satu user.
 *
 * Dipisah menjadi:
 * - watched: booking lunas yang filmnya sudah selesai diputar (kartu koleksi);
 * - transaksi lainnya (dipaginasi).
 */
class BookingHistoryService
{
    public const LABEL_SUCCESS = 'Berhasil';

    public const LABEL_PENDING = 'Pending';

    public const LABEL_CANCELLED = 'Dibatalkan';

    /**
     * @return array{watched: Collection<int, Booking>, transactions: LengthAwarePaginator}
     */
    public function forUser(User $user, int $page = 1, int $perPage = 10): array
    {
        $bookings = $user->bookings()
            ->with(['showtime.film', 'showtime.studio.cinema', 'bookingSeats.seat'])
            ->latest('id')
            ->get();

        [$watched, $others] = $bookings->partition(fn (Booking $b) => $this->isWatched($b));

        $watched = $watched
            ->sortByDesc(fn (Booking $b) => $b->showtime->startsAt()->getTimestamp())
            ->values();

        $transactions = new LengthAwarePaginator(
            $others->forPage($page, $perPage)->values(),
            $others->count(),
            $perPage,
            $page,
            ['path' => route('bookings.index'), 'pageName' => 'page'],
        );

        return ['watched' => $watched, 'transactions' => $transactions];
    }

    /** Lunas dan jam selesai film sudah lewat. */
    public function isWatched(Booking $booking): bool
    {
        return $booking->status === BookingStatus::Paid
            && $booking->showtime->endsAt()->lessThanOrEqualTo(now());
    }

    /**
     * Status yang ditampilkan ke user. Pending yang sudah lewat expires_at
     * dianggap batal meski scheduler belum sempat menandainya expired.
     */
    public function effectiveStatus(Booking $booking): BookingStatus
    {
        if ($booking->status === BookingStatus::Pending && $booking->expires_at?->lessThanOrEqualTo(now())) {
            return BookingStatus::Expired;
        }

        return $booking->status;
    }

    /** @return array{label: string, tone: string, note: ?string} */
    public function displayStatus(Booking $booking): array
    {
        return match ($this->effectiveStatus($booking)) {
            BookingStatus::Paid => ['label' => self::LABEL_SUCCESS, 'tone' => 'success', 'note' => null],
            BookingStatus::Pending => ['label' => self::LABEL_PENDING, 'tone' => 'warning', 'note' => null],
            BookingStatus::Cancelled => ['label' => self::LABEL_CANCELLED, 'tone' => 'danger', 'note' => null],
            BookingStatus::Expired => ['label' => self::LABEL_CANCELLED, 'tone' => 'danger', 'note' => 'Waktu pembayaran habis'],
        };
    }

    /** @return Collection<int, string> */
    public function seatCodes(Booking $booking): Collection
    {
        return $booking->bookingSeats
            ->map(fn ($bs) => $bs->seat->code)
            ->sort(SORT_NATURAL)
            ->values();
    }
}
