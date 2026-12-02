<?php

namespace App\Exceptions;

/**
 * Kursi yang dipilih sudah terisi (dipesan orang lain atau sedang ditahan).
 */
class SeatUnavailableException extends BusinessRuleException
{
    /** @param array<int, string> $seatCodes */
    public static function forSeats(array $seatCodes): self
    {
        if ($seatCodes === []) {
            return new self('Sebagian kursi yang Anda pilih baru saja dipesan orang lain. Silakan pilih kursi lain.');
        }

        return new self('Kursi '.implode(', ', $seatCodes).' sudah dipesan orang lain. Silakan pilih kursi lain.');
    }
}
