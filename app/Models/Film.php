<?php

namespace App\Models;

use App\Enums\FilmStatus;
use Database\Factories\FilmFactory;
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

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
