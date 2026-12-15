<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LabaRugiSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $labaRugi
     */
    public function __construct(
        private readonly string $periodeLabel,
        private readonly array $labaRugi,
    ) {}

    public function title(): string
    {
        return 'Laba Rugi';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Uraian',
            "Nominal ({$this->periodeLabel}) (Rp)",
        ];
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    public function array(): array
    {
        $rows = [
            ['Penjualan', (int) $this->labaRugi['penjualan']],
        ];

        if ((int) $this->labaRugi['pendapatan_lainnya'] > 0) {
            $rows[] = ['Pendapatan Lainnya', (int) $this->labaRugi['pendapatan_lainnya']];
        }

        $rows[] = ['Pembelian Stok', (int) $this->labaRugi['pembelian_stok']];
        $rows[] = ['Laba Kotor', (int) $this->labaRugi['laba_kotor']];

        foreach ($this->labaRugi['beban_per_kategori'] as $beban) {
            $rows[] = ["Beban {$beban['kategori']}", (int) $beban['jumlah']];
        }

        $rows[] = ['Total Beban Operasional', (int) $this->labaRugi['total_beban']];
        $rows[] = ['Laba Bersih', (int) $this->labaRugi['laba_bersih']];

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => '#,##0',
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>|null
     */
    public function styles(Worksheet $sheet): ?array
    {
        $lastRow = $sheet->getHighestRow();

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FBF6EC']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0E2A47'],
                ],
            ],
            $lastRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '0E2A47']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FBF6EC'],
                ],
            ],
        ];
    }
}
