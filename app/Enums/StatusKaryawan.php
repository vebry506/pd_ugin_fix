<?php

namespace App\Enums;

enum StatusKaryawan: string
{
    case Aktif = 'aktif';
    case Cuti = 'cuti';
    case Nonaktif = 'nonaktif';

    /**
     * Label status karyawan dalam Bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Cuti => 'Cuti',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
