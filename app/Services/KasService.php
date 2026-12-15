<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class KasService
{
    public function __construct(private readonly StokService $stokService) {}

    /**
     * Daftar kategori transaksi resmi.
     *
     * @var array<int, string>
     */
    public const array KATEGORI = [
        'Penjualan',
        'Pembelian stok',
        'Gaji',
        'BBM',
        'Bongkar muat',
        'Operasional',
        'Piutang',
        'Lainnya',
    ];

    /**
     * Hasilkan nomor bukti transaksi otomatis berikutnya (TRX-0001 dst) secara aman.
     */
    public function generateNoBukti(): string
    {
        $existingNumbers = Transaksi::query()
            ->where('no_bukti', 'like', 'TRX-%')
            ->lockForUpdate()
            ->pluck('no_bukti');

        $maxNumber = 0;

        foreach ($existingNumbers as $noBukti) {
            if (preg_match('/^TRX-(\d+)$/', (string) $noBukti, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return sprintf('TRX-%04d', $maxNumber + 1);
    }

    /**
     * Catat transaksi kas baru. Satu-satunya pintu masuk pembuatan transaksi otomatis/manual.
     *
     * @param  array{
     *     tanggal: string,
     *     no_bukti?: string|null,
     *     keterangan: string,
     *     jenis: JenisTransaksi|string,
     *     kategori: string,
     *     jumlah: int,
     *     barang_id?: int|null,
     *     jumlah_barang?: float|int|string|null,
     *     karyawan_id?: int|null,
     *     piutang_id?: int|null,
     *     utang_id?: int|null,
     * }  $data
     */
    public function catat(array $data): Transaksi
    {
        $hasExplicitNoBukti = ! empty($data['no_bukti']);
        $maxAttempts = $hasExplicitNoBukti ? 1 : 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $hasExplicitNoBukti): Transaksi {
                    $payload = [
                        'tanggal' => $data['tanggal'],
                        'no_bukti' => $hasExplicitNoBukti ? $data['no_bukti'] : $this->generateNoBukti(),
                        'keterangan' => $data['keterangan'],
                        'jenis' => $data['jenis'],
                        'kategori' => $data['kategori'],
                        'jumlah' => (int) $data['jumlah'],
                        'barang_id' => $data['barang_id'] ?? null,
                        'jumlah_barang' => isset($data['jumlah_barang']) && $data['jumlah_barang'] !== ''
                            ? round((float) $data['jumlah_barang'], 2)
                            : null,
                        'karyawan_id' => $data['karyawan_id'] ?? null,
                        'piutang_id' => $data['piutang_id'] ?? null,
                        'utang_id' => $data['utang_id'] ?? null,
                    ];

                    $transaksi = Transaksi::query()->create($payload);
                    $this->stokService->sinkronkanDariTransaksi($transaksi);

                    return $transaksi;
                });
            } catch (QueryException $exception) {
                if ($attempt >= $maxAttempts || ! $this->isDuplicateKeyException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Gagal menghasilkan nomor bukti transaksi unik.');
    }

    /**
     * Perbarui data transaksi yang ada.
     *
     * @param  array{
     *     tanggal: string,
     *     keterangan: string,
     *     jenis: JenisTransaksi|string,
     *     kategori: string,
     *     jumlah: int,
     *     barang_id?: int|null,
     *     jumlah_barang?: float|int|string|null,
     *     karyawan_id?: int|null,
     *     piutang_id?: int|null,
     *     utang_id?: int|null,
     * }  $data
     */
    public function ubah(Transaksi $transaksi, array $data): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $data): Transaksi {
            $this->stokService->balikMutasiTransaksi($transaksi);

            $jumlahBarang = array_key_exists('jumlah_barang', $data)
                ? ($data['jumlah_barang'] !== null && $data['jumlah_barang'] !== '' ? round((float) $data['jumlah_barang'], 2) : null)
                : $transaksi->jumlah_barang;

            $transaksi->update([
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'],
                'jenis' => $data['jenis'],
                'kategori' => $data['kategori'],
                'jumlah' => (int) $data['jumlah'],
                'barang_id' => array_key_exists('barang_id', $data) ? $data['barang_id'] : $transaksi->barang_id,
                'jumlah_barang' => $jumlahBarang,
                'karyawan_id' => array_key_exists('karyawan_id', $data) ? $data['karyawan_id'] : $transaksi->karyawan_id,
                'piutang_id' => array_key_exists('piutang_id', $data) ? $data['piutang_id'] : $transaksi->piutang_id,
                'utang_id' => array_key_exists('utang_id', $data) ? $data['utang_id'] : $transaksi->utang_id,
            ]);

            $transaksi->refresh();
            $this->stokService->sinkronkanDariTransaksi($transaksi);

            return $transaksi;
        });
    }

    /**
     * Hapus transaksi kas sekaligus membalikkan mutasi stok terkait.
     */
    public function hapus(Transaksi $transaksi): void
    {
        DB::transaction(function () use ($transaksi): void {
            $this->stokService->balikMutasiTransaksi($transaksi);
            $transaksi->delete();
        });
    }

    /**
     * Bangun query transaksi terfilter untuk daftar dan ringkasan kas.
     *
     * @param  array{
     *     tanggal_dari?: string|null,
     *     tanggal_sampai?: string|null,
     *     jenis?: string|null,
     *     kategori?: string|null,
     *     q?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $query = Transaksi::query();

        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('tanggal', '>=', $filters['tanggal_dari']);
        }

        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('tanggal', '<=', $filters['tanggal_sampai']);
        }

        if (! empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }

        if (! empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $sub) use ($keyword): void {
                $sub->where('no_bukti', 'like', $keyword)
                    ->orWhere('keterangan', 'like', $keyword)
                    ->orWhere('kategori', 'like', $keyword);
            });
        }

        return $query->orderByDesc('tanggal')->orderByDesc('id');
    }

    /**
     * Hitung total masuk, total keluar, dan saldo dari filter aktif.
     *
     * @param  array{
     *     tanggal_dari?: string|null,
     *     tanggal_sampai?: string|null,
     *     jenis?: string|null,
     *     kategori?: string|null,
     *     q?: string|null,
     * }  $filters
     * @return array{total_masuk: int, total_keluar: int, saldo: int}
     */
    public function summarize(array $filters): array
    {
        $totals = $this->queryFiltered($filters)
            ->reorder()
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as total_masuk', [JenisTransaksi::Masuk->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END), 0) as total_keluar', [JenisTransaksi::Keluar->value])
            ->first();

        $totalMasuk = (int) ($totals->total_masuk ?? 0);
        $totalKeluar = (int) ($totals->total_keluar ?? 0);

        return [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo' => $totalMasuk - $totalKeluar,
        ];
    }

    /**
     * Deteksi pelanggaran unique key pada MySQL maupun SQLite.
     */
    private function isDuplicateKeyException(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }
}
