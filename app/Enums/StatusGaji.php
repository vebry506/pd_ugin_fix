<?php

namespace App\Enums;

enum StatusGaji: string
{
    case Draft = 'draft';
    case Dibayar = 'dibayar';

    /**
     * Label status penggajian dalam Bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Belum Dibayar',
            self::Dibayar => 'Dibayar',
        };
    }
}
