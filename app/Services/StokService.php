<?php

namespace App\Services;

use App\Enums\TipeMutasiStok;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StokService
{
    /**
     * Kategori transaksi yang memengaruhi stok barang secara otomatis.
     *
     * @var array<int, string>
     */
    public const array KATEGORI_MUTASI = [
        'Penjualan',
        'Pembelian stok',
    ];

    /**
     * Bangun query daftar barang terfilter.
     *
     * @param  array{
     *     q?: string|null,
     *     status_stok?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $query = Barang::query();

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $sub) use ($keyword): void {
                $sub->where('kode', 'like', $keyword)
                    ->orWhere('nama', 'like', $keyword)
                    ->orWhere('satuan', 'like', $keyword);
            });
        }

        if (($filters['status_stok'] ?? null) === 'menipis') {
            $query->whereColumn('stok', '<=', 'stok_min');
        }

        return $query->orderBy('nama')->orderBy('kode');
    }

    /**
     * Ringkasan total barang, stok menipis, dan nilai persediaan (harga beli).
     *
     * @return array{total_barang: int, stok_menipis: int, nilai_persediaan: int}
     */
    public function summarize(): array
    {
        $row = Barang::query()
            ->selectRaw('COUNT(*) as total_barang')
            ->selectRaw('COALESCE(SUM(CASE WHEN stok <= stok_min THEN 1 ELSE 0 END), 0) as stok_menipis')
            ->selectRaw('COALESCE(SUM(ROUND(stok * harga_beli)), 0) as nilai_persediaan')
            ->first();

        return [
            'total_barang' => (int) ($row->total_barang ?? 0),
            'stok_menipis' => (int) ($row->stok_menipis ?? 0),
            'nilai_persediaan' => (int) ($row->nilai_persediaan ?? 0),
        ];
    }

    /**
     * Simpan barang baru dan catat mutasi awal bila stok > 0.
     *
     * @param  array{
     *     kode: string,
     *     nama: string,
     *     satuan: string,
     *     stok: float|int|string,
     *     stok_min: float|int|string,
     *     harga_beli: int|string,
     *     harga_jual: int|string,
     * }  $data
     */
    public function simpanBarang(array $data): Barang
    {
        return DB::transaction(function () use ($data): Barang {
            $stokAwal = round((float) $data['stok'], 2);

            $barang = Barang::query()->create([
                'kode' => trim((string) $data['kode']),
                'nama' => trim((string) $data['nama']),
                'satuan' => trim((string) $data['satuan']),
                'stok' => $stokAwal,
                'stok_min' => round((float) $data['stok_min'], 2),
                'harga_beli' => (int) $data['harga_beli'],
                'harga_jual' => (int) $data['harga_jual'],
            ]);

            if ($stokAwal > 0) {
                MutasiStok::query()->create([
                    'barang_id' => $barang->id,
                    'tanggal' => now()->toDateString(),
                    'tipe' => TipeMutasiStok::Masuk,
                    'jumlah' => $stokAwal,
                    'keterangan' => 'Stok awal barang',
                ]);
            }

            return $barang;
        });
    }

    /**
     * Perbarui master data barang (stok diubah melalui penyesuaian atau transaksi).
     *
     * @param  array{
     *     kode: string,
     *     nama: string,
     *     satuan: string,
     *     stok_min: float|int|string,
     *     harga_beli: int|string,
     *     harga_jual: int|string,
     * }  $data
     */
    public function ubahBarang(Barang $barang, array $data): Barang
    {
        return DB::transaction(function () use ($barang, $data): Barang {
            $barang->update([
                'kode' => trim((string) $data['kode']),
                'nama' => trim((string) $data['nama']),
                'satuan' => trim((string) $data['satuan']),
                'stok_min' => round((float) $data['stok_min'], 2),
                'harga_beli' => (int) $data['harga_beli'],
                'harga_jual' => (int) $data['harga_jual'],
            ]);

            return $barang->refresh();
        });
    }

    /**
     * Hapus data barang beserta riwayat mutasinya.
     */
    public function hapusBarang(Barang $barang): void
    {
        DB::transaction(function () use ($barang): void {
            $barang->delete();
        });
    }

    /**
     * Catat penyesuaian stok manual (tambah atau kurang) dengan keterangan wajib.
     *
     * @param  array{
     *     tanggal: string,
     *     arah: string,
     *     jumlah: float|int|string,
     *     keterangan: string,
     * }  $data
     */
    public function sesuaikanStok(Barang $barang, array $data): MutasiStok
    {
        return DB::transaction(function () use ($barang, $data): MutasiStok {
            $lockedBarang = Barang::query()
                ->whereKey($barang->id)
                ->lockForUpdate()
                ->firstOrFail();

            $qty = round((float) $data['jumlah'], 2);
            $delta = $data['arah'] === 'kurang' ? -$qty : $qty;
            $stokBaru = round((float) $lockedBarang->stok + $delta, 2);

            if ($stokBaru < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$lockedBarang->nama} tidak mencukupi untuk dikurangi (tersedia ".self::formatJumlah($lockedBarang->stok)." {$lockedBarang->satuan}).",
                ]);
            }

            $lockedBarang->update(['stok' => $stokBaru]);

            return MutasiStok::query()->create([
                'barang_id' => $lockedBarang->id,
                'tanggal' => $data['tanggal'],
                'tipe' => TipeMutasiStok::Penyesuaian,
                'jumlah' => $delta,
                'keterangan' => trim((string) $data['keterangan']),
            ]);
        });
    }

    /**
     * Terapkan mutasi stok otomatis dari transaksi kategori Penjualan atau Pembelian stok.
     */
    public function sinkronkanDariTransaksi(Transaksi $transaksi): ?MutasiStok
    {
        if (
            ! in_array($transaksi->kategori, self::KATEGORI_MUTASI, true)
            || $transaksi->barang_id === null
            || $transaksi->jumlah_barang === null
            || (float) $transaksi->jumlah_barang <= 0
        ) {
            return null;
        }

        $lockedBarang = Barang::query()
            ->whereKey($transaksi->barang_id)
            ->lockForUpdate()
            ->firstOrFail();

        $qty = round((float) $transaksi->jumlah_barang, 2);
        $isPenjualan = $transaksi->kategori === 'Penjualan';
        $tipe = $isPenjualan ? TipeMutasiStok::Keluar : TipeMutasiStok::Masuk;
        $delta = $isPenjualan ? -$qty : $qty;
        $stokBaru = round((float) $lockedBarang->stok + $delta, 2);

        if ($stokBaru < 0) {
            throw ValidationException::withMessages([
                'jumlah_barang' => "Stok {$lockedBarang->nama} tidak mencukupi (tersedia ".self::formatJumlah($lockedBarang->stok)." {$lockedBarang->satuan}).",
            ]);
        }

        $lockedBarang->update(['stok' => $stokBaru]);

        return MutasiStok::query()->create([
            'barang_id' => $lockedBarang->id,
            'tanggal' => $transaksi->tanggal,
            'tipe' => $tipe,
            'jumlah' => $qty,
            'keterangan' => Str::limit("{$transaksi->no_bukti} — {$transaksi->keterangan}", 255, ''),
            'transaksi_id' => $transaksi->id,
        ]);
    }

    /**
     * Balikkan seluruh mutasi stok yang ditimbulkan oleh transaksi (dipakai saat edit/hapus transaksi).
     */
    public function balikMutasiTransaksi(Transaksi $transaksi): void
    {
        $mutasiList = MutasiStok::query()
            ->where('transaksi_id', $transaksi->id)
            ->lockForUpdate()
            ->get();

        foreach ($mutasiList as $mutasi) {
            $lockedBarang = Barang::query()
                ->whereKey($mutasi->barang_id)
                ->lockForUpdate()
                ->first();

            if ($lockedBarang !== null) {
                $qty = (float) $mutasi->jumlah;
                $reverseDelta = match ($mutasi->tipe) {
                    TipeMutasiStok::Masuk => -$qty,
                    TipeMutasiStok::Keluar => $qty,
                    TipeMutasiStok::Penyesuaian => -$qty,
                };

                $stokBaru = round((float) $lockedBarang->stok + $reverseDelta, 2);

                if ($stokBaru < 0) {
                    throw ValidationException::withMessages([
                        'stok' => "Mutasi transaksi {$transaksi->no_bukti} tidak dapat dibalik karena stok {$lockedBarang->nama} akan menjadi negatif.",
                    ]);
                }

                $lockedBarang->update(['stok' => $stokBaru]);
            }

            $mutasi->delete();
        }
    }

    /**
     * Format angka desimal stok secara rapi dalam format Indonesia (hilangkan nol di belakang koma).
     */
    public static function formatJumlah(float|int|string|null $jumlah): string
    {
        if ($jumlah === null) {
            return '0';
        }

        $formatted = number_format((float) $jumlah, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
