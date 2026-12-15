<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class PembukuanService
{
    /**
     * Kategori beban operasional standar di luar Pembelian stok.
     *
     * @var array<int, string>
     */
    public const array KATEGORI_BEBAN = [
        'Gaji',
        'BBM',
        'Bongkar muat',
        'Operasional',
        'Lainnya',
    ];

    /**
     * Normalisasi parameter periode (Y-m), default ke bulan berjalan.
     */
    public function resolvePeriode(?string $periode): string
    {
        if ($periode !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1) {
            return $periode;
        }

        return now()->format('Y-m');
    }

    /**
     * Format "2026-12" menjadi label Bahasa Indonesia "Desember 2026".
     */
    public static function formatPeriode(string $periode): string
    {
        try {
            return CarbonImmutable::createFromFormat('Y-m', $periode)
                ->locale('id')
                ->translatedFormat('F Y');
        } catch (\Throwable) {
            return $periode;
        }
    }

    /**
     * Susun data lengkap pembukuan (Buku Kas + Laba Rugi) untuk satu periode bulan.
     *
     * @return array{
     *     periode: string,
     *     periode_label: string,
     *     buku_kas: array{
     *         saldo_awal: int,
     *         total_masuk: int,
     *         total_keluar: int,
     *         saldo_akhir: int,
     *         entries: Collection<int, Transaksi>,
     *     },
     *     laba_rugi: array{
     *         penjualan: int,
     *         pendapatan_lainnya: int,
     *         total_pendapatan: int,
     *         pembelian_stok: int,
     *         laba_kotor: int,
     *         beban_per_kategori: array<int, array{kategori: string, jumlah: int}>,
     *         total_beban: int,
     *         laba_bersih: int,
     *         penerimaan_piutang: int,
     *     },
     * }
     */
    public function laporan(string $periode): array
    {
        return [
            'periode' => $periode,
            'periode_label' => self::formatPeriode($periode),
            'buku_kas' => $this->bukuKas($periode),
            'laba_rugi' => $this->labaRugi($periode),
        ];
    }

    /**
     * Susun buku kas kronologis dengan saldo awal dan saldo berjalan per transaksi.
     *
     * @return array{
     *     saldo_awal: int,
     *     total_masuk: int,
     *     total_keluar: int,
     *     saldo_akhir: int,
     *     entries: Collection<int, Transaksi>,
     * }
     */
    public function bukuKas(string $periode): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $periode)->startOfMonth();
        $end = $start->endOfMonth();

        $saldoAwalRow = Transaksi::query()
            ->toBase()
            ->whereDate('tanggal', '<', $start->toDateString())
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah WHEN jenis = ? THEN -jumlah ELSE 0 END), 0) as saldo_awal',
                [JenisTransaksi::Masuk->value, JenisTransaksi::Keluar->value]
            )
            ->first();

        $saldoAwal = (int) ($saldoAwalRow->saldo_awal ?? 0);

        $entries = Transaksi::query()
            ->select(['id', 'tanggal', 'no_bukti', 'keterangan', 'jenis', 'kategori', 'jumlah'])
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $running = $saldoAwal;
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($entries as $entry) {
            $isMasuk = $entry->jenis === JenisTransaksi::Masuk;
            $masuk = $isMasuk ? (int) $entry->jumlah : 0;
            $keluar = $isMasuk ? 0 : (int) $entry->jumlah;

            $totalMasuk += $masuk;
            $totalKeluar += $keluar;
            $running += $masuk - $keluar;

            $entry->setAttribute('masuk', $masuk);
            $entry->setAttribute('keluar', $keluar);
            $entry->setAttribute('saldo_berjalan', $running);
        }

        return [
            'saldo_awal' => $saldoAwal,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_akhir' => $saldoAwal + $totalMasuk - $totalKeluar,
            'entries' => $entries,
        ];
    }

    /**
     * Hitung Laporan Laba Rugi per bulan langsung via agregasi GROUP BY di database.
     *
     * @return array{
     *     penjualan: int,
     *     pendapatan_lainnya: int,
     *     total_pendapatan: int,
     *     pembelian_stok: int,
     *     laba_kotor: int,
     *     beban_per_kategori: array<int, array{kategori: string, jumlah: int}>,
     *     total_beban: int,
     *     laba_bersih: int,
     *     penerimaan_piutang: int,
     * }
     */
    public function labaRugi(string $periode): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $periode)->startOfMonth();
        $end = $start->endOfMonth();

        $rows = Transaksi::query()
            ->toBase()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('jenis, kategori, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('jenis', 'kategori')
            ->get();

        $penjualan = 0;
        $pendapatanLainnya = 0;
        $penerimaanPiutang = 0;
        $pembelianStok = 0;
        $bebanMap = [];

        foreach (self::KATEGORI_BEBAN as $kategoriBeban) {
            $bebanMap[$kategoriBeban] = 0;
        }

        foreach ($rows as $row) {
            $jenis = (string) $row->jenis;
            $kategori = (string) $row->kategori;
            $total = (int) $row->total;

            if ($jenis === JenisTransaksi::Masuk->value) {
                if ($kategori === 'Penjualan') {
                    $penjualan += $total;
                } elseif ($kategori === 'Piutang') {
                    $penerimaanPiutang += $total;
                } else {
                    $pendapatanLainnya += $total;
                }

                continue;
            }

            if ($jenis === JenisTransaksi::Keluar->value) {
                if ($kategori === 'Pembelian stok') {
                    $pembelianStok += $total;
                } else {
                    $bebanMap[$kategori] = ($bebanMap[$kategori] ?? 0) + $total;
                }
            }
        }

        $bebanPerKategori = [];
        $totalBeban = 0;

        foreach ($bebanMap as $kategori => $jumlah) {
            $bebanPerKategori[] = [
                'kategori' => $kategori,
                'jumlah' => $jumlah,
            ];
            $totalBeban += $jumlah;
        }

        $totalPendapatan = $penjualan + $pendapatanLainnya;
        $labaKotor = $totalPendapatan - $pembelianStok;
        $labaBersih = $labaKotor - $totalBeban;

        return [
            'penjualan' => $penjualan,
            'pendapatan_lainnya' => $pendapatanLainnya,
            'total_pendapatan' => $totalPendapatan,
            'pembelian_stok' => $pembelianStok,
            'laba_kotor' => $labaKotor,
            'beban_per_kategori' => $bebanPerKategori,
            'total_beban' => $totalBeban,
            'laba_bersih' => $labaBersih,
            'penerimaan_piutang' => $penerimaanPiutang,
        ];
    }
}
