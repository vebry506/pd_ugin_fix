<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Models\Barang;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\Utang;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Ambil seluruh metrik ringkasan, daftar stok menipis, 5 transaksi terakhir,
     * dan data grafik 6 bulan terakhir dengan agregasi langsung di database.
     *
     * @return array{
     *     periode_label: string,
     *     total_masuk: int,
     *     total_keluar: int,
     *     saldo_kas: int,
     *     masuk_bulan_ini: int,
     *     keluar_bulan_ini: int,
     *     total_transaksi: int,
     *     nilai_stok: int,
     *     total_barang: int,
     *     jumlah_stok_menipis: int,
     *     karyawan_aktif: int,
     *     total_karyawan: int,
     *     gaji_bulan_ini: int,
     *     gaji_dibayar_nominal: int,
     *     gaji_dibayar_count: int,
     *     gaji_belum_count: int,
     *     total_piutang: int,
     *     total_utang: int,
     *     daftar_stok_menipis: Collection<int, Barang>,
     *     transaksi_terakhir: Collection<int, Transaksi>,
     *     grafik_bulanan: array{
     *         items: array<int, array{periode: string, label: string, masuk: int, keluar: int}>,
     *         max_nilai: int,
     *     },
     * }
     */
    public function ringkasan(?CarbonImmutable $referensi = null): array
    {
        $now = ($referensi ?? CarbonImmutable::now())->locale('id');
        $periodeIni = $now->format('Y-m');
        $bulanStart = $now->startOfMonth()->toDateString();
        $bulanEnd = $now->endOfMonth()->toDateString();

        $trxSummary = Transaksi::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_transaksi')
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as total_masuk', [JenisTransaksi::Masuk->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as total_keluar', [JenisTransaksi::Keluar->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? AND tanggal BETWEEN ? AND ? THEN jumlah ELSE 0 END), 0) as masuk_bulan_ini', [JenisTransaksi::Masuk->value, $bulanStart, $bulanEnd])
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? AND tanggal BETWEEN ? AND ? THEN jumlah ELSE 0 END), 0) as keluar_bulan_ini', [JenisTransaksi::Keluar->value, $bulanStart, $bulanEnd])
            ->first();

        $totalMasuk = (int) ($trxSummary->total_masuk ?? 0);
        $totalKeluar = (int) ($trxSummary->total_keluar ?? 0);

        $barangSummary = Barang::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_barang')
            ->selectRaw('COALESCE(SUM(CASE WHEN stok <= stok_min THEN 1 ELSE 0 END), 0) as jumlah_stok_menipis')
            ->selectRaw('COALESCE(SUM(ROUND(stok * harga_beli)), 0) as nilai_stok')
            ->first();

        $karyawanSummary = Karyawan::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_karyawan')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as karyawan_aktif', [StatusKaryawan::Aktif->value])
            ->first();

        $gajiSummary = Gaji::query()
            ->toBase()
            ->where('periode', $periodeIni)
            ->selectRaw('COALESCE(SUM(total), 0) as total_nominal')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total ELSE 0 END), 0) as nominal_dibayar', [StatusGaji::Dibayar->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as jumlah_dibayar', [StatusGaji::Dibayar->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as jumlah_belum', [StatusGaji::Draft->value])
            ->first();

        $piutangRow = Piutang::query()
            ->toBase()
            ->selectRaw('COALESCE(SUM(piutang_baru) - SUM(cicilan), 0) as total_piutang')
            ->first();

        $utangRow = Utang::query()
            ->toBase()
            ->selectRaw('COALESCE(SUM(utang_baru) - SUM(pembayaran), 0) as total_utang')
            ->first();

        $daftarStokMenipis = Barang::query()
            ->select(['id', 'kode', 'nama', 'satuan', 'stok', 'stok_min'])
            ->whereColumn('stok', '<=', 'stok_min')
            ->orderByRaw('(stok - stok_min) asc')
            ->orderBy('nama')
            ->get();

        $transaksiTerakhir = Transaksi::query()
            ->select(['id', 'tanggal', 'no_bukti', 'keterangan', 'jenis', 'kategori', 'jumlah'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'periode_label' => $now->translatedFormat('F Y'),
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_kas' => $totalMasuk - $totalKeluar,
            'masuk_bulan_ini' => (int) ($trxSummary->masuk_bulan_ini ?? 0),
            'keluar_bulan_ini' => (int) ($trxSummary->keluar_bulan_ini ?? 0),
            'total_transaksi' => (int) ($trxSummary->total_transaksi ?? 0),
            'nilai_stok' => (int) ($barangSummary->nilai_stok ?? 0),
            'total_barang' => (int) ($barangSummary->total_barang ?? 0),
            'jumlah_stok_menipis' => (int) ($barangSummary->jumlah_stok_menipis ?? 0),
            'karyawan_aktif' => (int) ($karyawanSummary->karyawan_aktif ?? 0),
            'total_karyawan' => (int) ($karyawanSummary->total_karyawan ?? 0),
            'gaji_bulan_ini' => (int) ($gajiSummary->total_nominal ?? 0),
            'gaji_dibayar_nominal' => (int) ($gajiSummary->nominal_dibayar ?? 0),
            'gaji_dibayar_count' => (int) ($gajiSummary->jumlah_dibayar ?? 0),
            'gaji_belum_count' => (int) ($gajiSummary->jumlah_belum ?? 0),
            'total_piutang' => (int) ($piutangRow->total_piutang ?? 0),
            'total_utang' => (int) ($utangRow->total_utang ?? 0),
            'daftar_stok_menipis' => $daftarStokMenipis,
            'transaksi_terakhir' => $transaksiTerakhir,
            'grafik_bulanan' => $this->buildGrafikBulanan($now),
        ];
    }

    /**
     * Susun data grafik batang Uang Masuk vs Uang Keluar selama 6 bulan terakhir.
     *
     * @return array{
     *     items: array<int, array{periode: string, label: string, masuk: int, keluar: int}>,
     *     max_nilai: int,
     * }
     */
    private function buildGrafikBulanan(CarbonImmutable $now): array
    {
        $chartStart = $now->startOfMonth()->subMonths(5);
        $chartEnd = $now->endOfMonth();
        $monthExpr = $this->monthExpression('tanggal');

        $rows = Transaksi::query()
            ->toBase()
            ->whereBetween('tanggal', [$chartStart->toDateString(), $chartEnd->toDateString()])
            ->selectRaw("{$monthExpr} as periode")
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as masuk', [JenisTransaksi::Masuk->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as keluar', [JenisTransaksi::Keluar->value])
            ->groupByRaw($monthExpr)
            ->get()
            ->keyBy('periode');

        $items = [];
        $maxNilai = 0;

        for ($offset = 0; $offset < 6; $offset++) {
            $bulan = $chartStart->addMonths($offset)->locale('id');
            $key = $bulan->format('Y-m');
            $row = $rows->get($key);

            $masuk = (int) ($row->masuk ?? 0);
            $keluar = (int) ($row->keluar ?? 0);
            $maxNilai = max($maxNilai, $masuk, $keluar);

            $items[] = [
                'periode' => $key,
                'label' => $bulan->translatedFormat('M Y'),
                'masuk' => $masuk,
                'keluar' => $keluar,
            ];
        }

        return [
            'items' => $items,
            'max_nilai' => $maxNilai,
        ];
    }

    /**
     * Ekspresi SQL pengelompokan YYYY-MM yang kompatibel dengan MySQL/MariaDB dan SQLite.
     */
    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "TO_CHAR({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}
