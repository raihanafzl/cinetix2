<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ShowtimeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['film_id', 'studio_id', 'show_date', 'start_time', 'price_weekday', 'price_weekend'])]
class Showtime extends Model
{
    /** @use HasFactory<ShowtimeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'show_date' => 'date',
            'price_weekday' => 'integer',
            'price_weekend' => 'integer',
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->show_date->toDateString().' '.$this->start_time);
    }

    /** Jam selesai film (tanpa jeda bersih-bersih). Butuh relasi film. */
    public function endsAt(): CarbonImmutable
    {
        return $this->startsAt()->addMinutes($this->film->duration_min);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }
}
