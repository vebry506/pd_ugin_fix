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

class BukuKasSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $bukuKas
     */
    public function __construct(
        private readonly string $periodeLabel,
        private readonly array $bukuKas,
    ) {}

    public function title(): string
    {
        return 'Buku Kas';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Tanggal',
            'No. Bukti',
            'Keterangan',
            'Kategori',
            'Uang Masuk (Rp)',
            'Uang Keluar (Rp)',
            'Saldo Berjalan (Rp)',
        ];
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    public function array(): array
    {
        $rows = [
            [
                '-',
                '-',
                "Saldo Awal ({$this->periodeLabel})",
                'Saldo Awal',
                0,
                0,
                (int) $this->bukuKas['saldo_awal'],
            ],
        ];

        foreach ($this->bukuKas['entries'] as $entry) {
            $rows[] = [
                $entry->tanggal->format('d/m/Y'),
                (string) $entry->no_bukti,
                (string) $entry->keterangan,
                (string) $entry->kategori,
                (int) $entry->getAttribute('masuk'),
                (int) $entry->getAttribute('keluar'),
                (int) $entry->getAttribute('saldo_berjalan'),
            ];
        }

        $rows[] = [
            '-',
            '-',
            "Total & Saldo Akhir ({$this->periodeLabel})",
            'Ringkasan',
            (int) $this->bukuKas['total_masuk'],
            (int) $this->bukuKas['total_keluar'],
            (int) $this->bukuKas['saldo_akhir'],
        ];

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'E' => '#,##0',
            'F' => '#,##0',
            'G' => '#,##0',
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
