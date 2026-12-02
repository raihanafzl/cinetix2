<?php

namespace App\Services;

use App\Models\Booking;

/**
 * Hasil validasi tiket di pintu masuk.
 */
final class TicketValidation
{
    public const VALID = 'valid';

    public const NOT_TODAY = 'belum_hari_tayang';

    public const USED = 'sudah_digunakan';

    public const ENDED = 'jadwal_lewat';

    public const UNPAID = 'belum_lunas';

    public const NOT_FOUND = 'tidak_ditemukan';

    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?Booking $booking = null,
    ) {
    }

    public function isValid(): bool
    {
        return $this->status === self::VALID;
    }

    public function label(): string
    {
        return match ($this->status) {
            self::VALID => 'VALID',
            self::NOT_TODAY => 'BELUM HARI TAYANG',
            self::USED => 'SUDAH DIGUNAKAN',
            self::ENDED => 'JADWAL SUDAH LEWAT',
            self::UNPAID => 'BELUM LUNAS',
            self::NOT_FOUND => 'TIDAK DITEMUKAN',
        };
    }

    /** success | warning | danger, untuk warna tampilan. */
    public function tone(): string
    {
        return match ($this->status) {
            self::VALID => 'success',
            self::NOT_TODAY => 'warning',
            default => 'danger',
        };
    }
}
