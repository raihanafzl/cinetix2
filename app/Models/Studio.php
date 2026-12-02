<?php

namespace App\Models;

use App\Enums\StudioType;
use App\Services\SeatGenerator;
use Database\Factories\StudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['cinema_id', 'name', 'type', 'rows', 'seats_per_row'])]
class Studio extends Model
{
    /** @use HasFactory<StudioFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Kursi dibuat otomatis dari rows x seats_per_row saat studio dibuat.
        static::created(function (Studio $studio) {
            app(SeatGenerator::class)->generate($studio);
        });
    }

    protected function casts(): array
    {
        return [
            'type' => StudioType::class,
            'rows' => 'integer',
            'seats_per_row' => 'integer',
        ];
    }

    public function cinema(): BelongsTo
    {
        return $this->belongsTo(Cinema::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
