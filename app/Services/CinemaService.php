<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Cinema;
use App\Models\Showtime;

class CinemaService
{
    public function delete(Cinema $cinema): void
    {
        $hasShowtimes = Showtime::whereIn('studio_id', $cinema->studios()->select('id'))->exists();

        if ($hasShowtimes) {
            throw new BusinessRuleException("Bioskop \"{$cinema->name}\" memiliki studio dengan jadwal tayang. Hapus jadwalnya terlebih dahulu.");
        }

        // Studio dan kursi ikut terhapus (cascade).
        $cinema->delete();
    }
}
