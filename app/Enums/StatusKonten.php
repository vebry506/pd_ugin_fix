<?php

namespace App\Enums;

enum StatusKonten: string
{
    case Rencana = 'rencana';
    case Terjadwal = 'terjadwal';
    case Terbit = 'terbit';

    /**
     * Label status konten media sosial dalam Bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Rencana => 'Ide',
            self::Terjadwal => 'Dijadwalkan',
            self::Terbit => 'Terbit',
        };
    }
}
