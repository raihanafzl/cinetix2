<?php

namespace App\Services;

use App\Models\Seat;
use App\Models\Studio;

class SeatGenerator
{
    /**
     * Buat kursi studio dari rows x seats_per_row.
     * Baris diberi label A, B, ..., Z, AA, AB, ... dan nomor kursi 1..n.
     */
    public function generate(Studio $studio): int
    {
        if ($studio->rows < 1 || $studio->seats_per_row < 1) {
            return 0;
        }

        $now = now();
        $rows = [];

        for ($r = 1; $r <= $studio->rows; $r++) {
            $label = $this->rowLabel($r);

            for ($n = 1; $n <= $studio->seats_per_row; $n++) {
                $rows[] = [
                    'studio_id' => $studio->id,
                    'row_label' => $label,
                    'number' => $n,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Seat::insert($chunk);
        }

        return count($rows);
    }

    public function rowLabel(int $index): string
    {
        $label = '';

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $label = chr(65 + $mod).$label;
            $index = intdiv($index - 1, 26);
        }

        return $label;
    }
}
