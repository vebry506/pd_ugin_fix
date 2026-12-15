<?php

namespace App\Exports;

use App\Exports\Sheets\BukuKasSheet;
use App\Exports\Sheets\LabaRugiSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PembukuanExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $laporan
     */
    public function __construct(private readonly array $laporan) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new BukuKasSheet($this->laporan['periode_label'], $this->laporan['buku_kas']),
            new LabaRugiSheet($this->laporan['periode_label'], $this->laporan['laba_rugi']),
        ];
    }
}
