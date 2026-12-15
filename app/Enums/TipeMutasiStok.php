<?php

namespace App\Enums;

enum TipeMutasiStok: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';
    case Penyesuaian = 'penyesuaian';

    /**
     * Label tipe mutasi stok dalam Bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Stok Masuk',
            self::Keluar => 'Stok Keluar',
            self::Penyesuaian => 'Penyesuaian',
        };
    }
}
