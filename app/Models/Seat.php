<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['studio_id', 'row_label', 'number'])]
class Seat extends Model
{
    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    /** Kode kursi, mis. "A1". */
    public function getCodeAttribute(): string
    {
        return $this->row_label.$this->number;
    }
}
