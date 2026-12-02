<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\BookingSeat;
use App\Models\Studio;
use Illuminate\Support\Facades\DB;

class StudioService
{
    public function __construct(private SeatGenerator $seats)
    {
    }

    /** Kursi dibuat otomatis oleh event Studio::created. */
    public function create(array $data): Studio
    {
        return DB::transaction(fn () => Studio::create($data));
    }

    /**
     * Jika kapasitas berubah, kursi dibuat ulang. Ditolak bila ada kursi
     * studio ini yang pernah dipesan.
     */
    public function update(Studio $studio, array $data): Studio
    {
        $capacityChanged = (int) $data['rows'] !== $studio->rows
            || (int) $data['seats_per_row'] !== $studio->seats_per_row;

        if ($capacityChanged && $this->hasBookedSeats($studio)) {
            throw new BusinessRuleException('Kapasitas studio tidak bisa diubah karena sudah ada kursi yang dipesan.');
        }

        return DB::transaction(function () use ($studio, $data, $capacityChanged) {
            $studio->update($data);

            if ($capacityChanged) {
                $studio->seats()->delete();
                $this->seats->generate($studio);
            }

            return $studio;
        });
    }

    public function delete(Studio $studio): void
    {
        if ($studio->showtimes()->exists()) {
            throw new BusinessRuleException("Studio \"{$studio->name}\" masih memiliki jadwal tayang. Hapus jadwalnya terlebih dahulu.");
        }

        // Kursi ikut terhapus (cascade).
        $studio->delete();
    }

    private function hasBookedSeats(Studio $studio): bool
    {
        return BookingSeat::whereIn('seat_id', $studio->seats()->select('id'))->exists();
    }
}
