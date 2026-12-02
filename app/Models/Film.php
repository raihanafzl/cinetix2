<?php

namespace App\Models;

use App\Enums\FilmStatus;
use App\Services\FilmService;
use Database\Factories\FilmFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'synopsis', 'poster', 'duration_min', 'genre', 'rating', 'release_date', 'status'])]
class Film extends Model
{
    /** @use HasFactory<FilmFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'duration_min' => 'integer',
            'status' => FilmStatus::class,
        ];
    }

    /** URL poster di disk public, atau null bila belum ada. */
    public function getPosterUrlAttribute(): ?string
    {
        return $this->poster ? Storage::disk(FilmService::POSTER_DISK)->url($this->poster) : null;
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
