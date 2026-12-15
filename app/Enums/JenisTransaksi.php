<?php

namespace App\Enums;

enum JenisTransaksi: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';

    /**
     * Label jenis transaksi dalam Bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Kas Masuk',
            self::Keluar => 'Kas Keluar',
        };
    }
}
