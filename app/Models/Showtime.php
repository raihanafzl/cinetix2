<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ShowtimeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    /** Jadwal yang belum mulai: tanggal setelah hari ini, atau hari ini dengan jam belum lewat. */
    public function scopeUpcoming(Builder $query): Builder
    {
        $now = CarbonImmutable::now();

        return $query->where(function (Builder $q) use ($now) {
            $q->whereDate('show_date', '>', $now->toDateString())
                ->orWhere(function (Builder $today) use ($now) {
                    $today->whereDate('show_date', $now->toDateString())
                        ->where('start_time', '>', $now->format('H:i:s'));
                });
        });
    }

    public function isWeekend(): bool
    {
        return $this->show_date->isWeekend();
    }

    /** Harga tiket sesuai hari tayang: weekend (Sabtu/Minggu) atau weekday. */
    public function price(): int
    {
        return $this->isWeekend() ? $this->price_weekend : $this->price_weekday;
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
