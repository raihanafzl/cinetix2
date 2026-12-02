<?php

namespace App\Enums;

enum StudioType: string
{
    case Regular = 'regular';
    case Premiere = 'premiere';
    case Imax = 'imax';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Reguler',
            self::Premiere => 'Premiere',
            self::Imax => 'IMAX',
        };
    }
}
