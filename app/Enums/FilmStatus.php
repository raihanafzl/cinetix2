<?php

namespace App\Enums;

enum FilmStatus: string
{
    case NowPlaying = 'now_playing';
    case Upcoming = 'upcoming';

    public function label(): string
    {
        return match ($this) {
            self::NowPlaying => 'Sedang Tayang',
            self::Upcoming => 'Segera Tayang',
        };
    }
}
