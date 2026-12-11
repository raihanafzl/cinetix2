<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Rekap transaksi untuk admin. Tanggal transaksi = bookings.created_at.
 *
 * Filter yang dipakai (semua opsional kecuali from/to):
 *   from, to   CarbonImmutable  rentang tanggal transaksi (inklusif, per hari)
 *   cinema_id  ?int
 *   status     ?BookingStatus   status efektif: pending yang lewat expires_at = expired
 *   search     ?string          kode booking, nama, atau email pemesan
 */
class TransactionReportService
{
    public const PER_PAGE = 15;

    public const DEFAULT_DAYS = 30;

    /** Subquery jumlah kursi per booking, dipakai di agregat. */
    private const SEAT_COUNT_SQL = '(select count(*) from booking_seats where booking_seats.booking_id = bookings.id)';

    /** @return array{from: CarbonImmutable, to: CarbonImmutable, cinema_id: ?int, status: ?BookingStatus, search: ?string} */
    public function filters(?string $from = null, ?string $to = null, ?int $cinemaId = null, ?BookingStatus $status = null, ?string $search = null): array
    {
        $today = CarbonImmutable::now()->startOfDay();

        return [
            'from' => $from ? CarbonImmutable::parse($from)->startOfDay() : $today->subDays(self::DEFAULT_DAYS - 1),
            'to' => $to ? CarbonImmutable::parse($to)->startOfDay() : $today,
            'cinema_id' => $cinemaId,
            'status' => $status,
            'search' => filled($search) ? trim($search) : null,
        ];
    }

    /** Filter untuk hari ini saja (dipakai dashboard). */
    public function todayFilters(): array
    {
        $today = CarbonImmutable::now()->toDateString();

        return $this->filters($today, $today);
    }

    /**
     * @return array{revenue: int, paid: int, tickets: int, pending: int, failed: int}
     */
    public function summary(array $filters): array
    {
        $now = $this->now();

        $row = $this->query($filters)
            ->toBase()
            ->selectRaw("coalesce(sum(case when status = 'paid' then total_price else 0 end), 0) as revenue")
            ->selectRaw("coalesce(sum(case when status = 'paid' then 1 else 0 end), 0) as paid")
            ->selectRaw("coalesce(sum(case when status = 'paid' then ".self::SEAT_COUNT_SQL.' else 0 end), 0) as tickets')
            ->selectRaw("coalesce(sum(case when status = 'pending' and expires_at > ? then 1 else 0 end), 0) as pending", [$now])
            ->selectRaw("coalesce(sum(case when status in ('cancelled', 'expired') or (status = 'pending' and (expires_at is null or expires_at <= ?)) then 1 else 0 end), 0) as failed", [$now])
            ->first();

        return [
            'revenue' => (int) $row->revenue,
            'paid' => (int) $row->paid,
            'tickets' => (int) $row->tickets,
            'pending' => (int) $row->pending,
            'failed' => (int) $row->failed,
        ];
    }

    /**
     * Transaksi lunas per bioskop.
     *
     * @return Collection<int, object{cinema_id: int, cinema_name: string, paid: int, tickets: int, revenue: int}>
     */
    public function perCinema(array $filters): Collection
    {
        return $this->query($filters)
            ->toBase()
            ->where('bookings.status', BookingStatus::Paid->value)
            ->join('showtimes', 'showtimes.id', '=', 'bookings.showtime_id')
            ->join('studios', 'studios.id', '=', 'showtimes.studio_id')
            ->join('cinemas', 'cinemas.id', '=', 'studios.cinema_id')
            ->groupBy('cinemas.id', 'cinemas.name')
            ->orderByDesc('revenue')
            ->orderBy('cinemas.name')
            ->select('cinemas.id as cinema_id', 'cinemas.name as cinema_name')
            ->selectRaw('count(*) as paid')
            ->selectRaw('sum('.self::SEAT_COUNT_SQL.') as tickets')
            ->selectRaw('sum(bookings.total_price) as revenue')
            ->get()
            ->map(function ($row) {
                $row->paid = (int) $row->paid;
                $row->tickets = (int) $row->tickets;
                $row->revenue = (int) $row->revenue;

                return $row;
            });
    }

    public function transactions(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with(['user', 'showtime.film', 'showtime.studio.cinema', 'payment'])
            ->withCount('bookingSeats')
            ->orderByDesc('bookings.created_at')
            ->orderByDesc('bookings.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** Query dasar booking sesuai filter. */
    public function query(array $filters): Builder
    {
        $now = $this->now();

        return Booking::query()
            ->whereBetween('bookings.created_at', [
                $filters['from']->startOfDay()->format('Y-m-d H:i:s'),
                $filters['to']->endOfDay()->format('Y-m-d H:i:s'),
            ])
            ->when($filters['cinema_id'] ?? null, fn (Builder $q, int $cinemaId) => $q->whereHas(
                'showtime.studio', fn (Builder $s) => $s->where('cinema_id', $cinemaId),
            ))
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $q->where(fn (Builder $w) => $w
                    ->where('bookings.booking_code', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, BookingStatus $status) => match ($status) {
                BookingStatus::Paid, BookingStatus::Cancelled => $q->where('bookings.status', $status->value),
                BookingStatus::Pending => $q->where('bookings.status', BookingStatus::Pending->value)
                    ->where('bookings.expires_at', '>', $now),
                BookingStatus::Expired => $q->where(fn (Builder $w) => $w
                    ->where('bookings.status', BookingStatus::Expired->value)
                    ->orWhere(fn (Builder $p) => $p
                        ->where('bookings.status', BookingStatus::Pending->value)
                        ->where(fn (Builder $e) => $e->whereNull('bookings.expires_at')->orWhere('bookings.expires_at', '<=', $now)))),
            });
    }

    /** Format yang sama dengan kolom timestamp, aman untuk MySQL dan SQLite. */
    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }
}
