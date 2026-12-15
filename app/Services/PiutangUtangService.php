<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\Utang;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PiutangUtangService
{
    public function __construct(private readonly KasService $kasService) {}

    /**
     * Ambil ringkasan piutang per pembeli beserta total keseluruhan.
     *
     * @return array{
     *     items: Collection<int, object{nama: string, total_pokok: int, total_bayar: int, total_sisa: int, terakhir_tanggal: string}>,
     *     totals: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    public function ringkasanPiutang(?string $q = null, ?string $status = null): array
    {
        return $this->buildRingkasan(Piutang::class, 'nama_pembeli', 'piutang_baru', 'cicilan', $q, $status);
    }

    /**
     * Ambil ringkasan utang per pemasok beserta total keseluruhan.
     *
     * @return array{
     *     items: Collection<int, object{nama: string, total_pokok: int, total_bayar: int, total_sisa: int, terakhir_tanggal: string}>,
     *     totals: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    public function ringkasanUtang(?string $q = null, ?string $status = null): array
    {
        return $this->buildRingkasan(Utang::class, 'nama_pemasok', 'utang_baru', 'pembayaran', $q, $status);
    }

    /**
     * Ambil riwayat lengkap dan saldo berjalan untuk satu pembeli.
     *
     * @return array{
     *     nama: string,
     *     entries: Collection<int, Piutang>,
     *     summary: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    public function riwayatPiutang(string $namaPembeli): array
    {
        return $this->buildRiwayat(Piutang::class, 'nama_pembeli', 'piutang_baru', 'cicilan', trim($namaPembeli));
    }

    /**
     * Ambil riwayat lengkap dan saldo berjalan untuk satu pemasok.
     *
     * @return array{
     *     nama: string,
     *     entries: Collection<int, Utang>,
     *     summary: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    public function riwayatUtang(string $namaPemasok): array
    {
        return $this->buildRiwayat(Utang::class, 'nama_pemasok', 'utang_baru', 'pembayaran', trim($namaPemasok));
    }

    /**
     * Catat piutang baru untuk pembeli (tidak langsung membuat transaksi kas).
     *
     * @param  array{
     *     tanggal: string,
     *     nama_pembeli: string,
     *     keterangan?: string|null,
     *     jumlah: int|string,
     *     no_bukti?: string|null,
     * }  $data
     */
    public function catatPiutangBaru(array $data): Piutang
    {
        return DB::transaction(function () use ($data): Piutang {
            $noBukti = ! empty($data['no_bukti'])
                ? trim((string) $data['no_bukti'])
                : $this->generateNoBukti(Piutang::class, 'PIU');

            return Piutang::query()->create([
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => trim((string) $data['nama_pembeli']),
                'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
                'piutang_baru' => (int) $data['jumlah'],
                'cicilan' => 0,
                'no_bukti' => $noBukti,
            ]);
        });
    }

    /**
     * Catat cicilan piutang diterima dan buat transaksi kas masuk (kategori Piutang) via KasService.
     *
     * @param  array{
     *     tanggal: string,
     *     nama_pembeli: string,
     *     keterangan?: string|null,
     *     jumlah: int|string,
     * }  $data
     */
    public function catatCicilanPiutang(array $data): Piutang
    {
        return DB::transaction(function () use ($data): Piutang {
            $nama = trim((string) $data['nama_pembeli']);
            $jumlah = (int) $data['jumlah'];
            $sisa = $this->hitungSisa(Piutang::class, 'nama_pembeli', 'piutang_baru', 'cicilan', $nama, true);

            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'nama_pembeli' => "Pembeli {$nama} tidak memiliki sisa piutang yang belum lunas.",
                ]);
            }

            if ($jumlah > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Cicilan tidak boleh melebihi sisa piutang (sisa: '.Rupiah::format($sisa).').',
                ]);
            }

            $keterangan = isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null;

            $piutang = Piutang::query()->create([
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => $nama,
                'keterangan' => $keterangan,
                'piutang_baru' => 0,
                'cicilan' => $jumlah,
                'no_bukti' => null,
            ]);

            $transaksi = $this->kasService->catat([
                'tanggal' => $data['tanggal'],
                'keterangan' => $keterangan !== null
                    ? "Cicilan piutang {$nama} — {$keterangan}"
                    : "Cicilan piutang {$nama}",
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Piutang',
                'jumlah' => $jumlah,
                'piutang_id' => $piutang->id,
            ]);

            $piutang->update(['no_bukti' => $transaksi->no_bukti]);

            return $piutang->refresh();
        });
    }

    /**
     * Catat utang baru ke pemasok (tidak langsung membuat transaksi kas).
     *
     * @param  array{
     *     tanggal: string,
     *     nama_pemasok: string,
     *     keterangan?: string|null,
     *     jumlah: int|string,
     *     no_bukti?: string|null,
     * }  $data
     */
    public function catatUtangBaru(array $data): Utang
    {
        return DB::transaction(function () use ($data): Utang {
            $noBukti = ! empty($data['no_bukti'])
                ? trim((string) $data['no_bukti'])
                : $this->generateNoBukti(Utang::class, 'UTG');

            return Utang::query()->create([
                'tanggal' => $data['tanggal'],
                'nama_pemasok' => trim((string) $data['nama_pemasok']),
                'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
                'utang_baru' => (int) $data['jumlah'],
                'pembayaran' => 0,
                'no_bukti' => $noBukti,
            ]);
        });
    }

    /**
     * Catat pembayaran utang ke pemasok dan buat transaksi kas keluar via KasService.
     *
     * @param  array{
     *     tanggal: string,
     *     nama_pemasok: string,
     *     keterangan?: string|null,
     *     jumlah: int|string,
     *     kategori?: string|null,
     * }  $data
     */
    public function catatPembayaranUtang(array $data): Utang
    {
        return DB::transaction(function () use ($data): Utang {
            $nama = trim((string) $data['nama_pemasok']);
            $jumlah = (int) $data['jumlah'];
            $sisa = $this->hitungSisa(Utang::class, 'nama_pemasok', 'utang_baru', 'pembayaran', $nama, true);

            if ($sisa <= 0) {
                throw ValidationException::withMessages([
                    'nama_pemasok' => "Pemasok {$nama} tidak memiliki sisa utang yang belum lunas.",
                ]);
            }

            if ($jumlah > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Pembayaran tidak boleh melebihi sisa utang (sisa: '.Rupiah::format($sisa).').',
                ]);
            }

            $keterangan = isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null;

            $utang = Utang::query()->create([
                'tanggal' => $data['tanggal'],
                'nama_pemasok' => $nama,
                'keterangan' => $keterangan,
                'utang_baru' => 0,
                'pembayaran' => $jumlah,
                'no_bukti' => null,
            ]);

            $transaksi = $this->kasService->catat([
                'tanggal' => $data['tanggal'],
                'keterangan' => $keterangan !== null
                    ? "Pembayaran utang {$nama} — {$keterangan}"
                    : "Pembayaran utang {$nama}",
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => ! empty($data['kategori']) ? (string) $data['kategori'] : 'Pembelian stok',
                'jumlah' => $jumlah,
                'utang_id' => $utang->id,
            ]);

            $utang->update(['no_bukti' => $transaksi->no_bukti]);

            return $utang->refresh();
        });
    }

    /**
     * Hapus entri piutang sekaligus batalkan transaksi kas terkait (bila cicilan).
     */
    public function hapusPiutang(Piutang $piutang): void
    {
        DB::transaction(function () use ($piutang): void {
            $locked = Piutang::query()->whereKey($piutang->id)->lockForUpdate()->firstOrFail();

            if ($locked->piutang_baru > 0) {
                $sisa = $this->hitungSisa(Piutang::class, 'nama_pembeli', 'piutang_baru', 'cicilan', $locked->nama_pembeli, true);
                if (($sisa - $locked->piutang_baru) < 0) {
                    throw ValidationException::withMessages([
                        'hapus' => 'Catatan piutang ini tidak dapat dihapus karena cicilan yang diterima sudah melebihi sisa piutang lain.',
                    ]);
                }
            }

            $transaksiList = Transaksi::query()->where('piutang_id', $locked->id)->get();
            foreach ($transaksiList as $transaksi) {
                $this->kasService->hapus($transaksi);
            }

            $locked->delete();
        });
    }

    /**
     * Hapus entri utang sekaligus batalkan transaksi kas terkait (bila pembayaran).
     */
    public function hapusUtang(Utang $utang): void
    {
        DB::transaction(function () use ($utang): void {
            $locked = Utang::query()->whereKey($utang->id)->lockForUpdate()->firstOrFail();

            if ($locked->utang_baru > 0) {
                $sisa = $this->hitungSisa(Utang::class, 'nama_pemasok', 'utang_baru', 'pembayaran', $locked->nama_pemasok, true);
                if (($sisa - $locked->utang_baru) < 0) {
                    throw ValidationException::withMessages([
                        'hapus' => 'Catatan utang ini tidak dapat dihapus karena pembayaran yang tercatat sudah melebihi sisa utang lain.',
                    ]);
                }
            }

            $transaksiList = Transaksi::query()->where('utang_id', $locked->id)->get();
            foreach ($transaksiList as $transaksi) {
                $this->kasService->hapus($transaksi);
            }

            $locked->delete();
        });
    }

    /**
     * Bangun ringkasan per pembeli atau pemasok dengan filter pencarian & status lunas.
     *
     * @param  class-string<Model>  $modelClass
     * @return array{
     *     items: Collection<int, object{nama: string, total_pokok: int, total_bayar: int, total_sisa: int, terakhir_tanggal: string}>,
     *     totals: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    private function buildRingkasan(
        string $modelClass,
        string $nameCol,
        string $baruCol,
        string $bayarCol,
        ?string $q,
        ?string $status,
    ): array {
        $query = $modelClass::query()
            ->selectRaw("{$nameCol} as nama")
            ->selectRaw("COALESCE(SUM({$baruCol}), 0) as total_pokok")
            ->selectRaw("COALESCE(SUM({$bayarCol}), 0) as total_bayar")
            ->selectRaw("COALESCE(SUM({$baruCol}) - SUM({$bayarCol}), 0) as total_sisa")
            ->selectRaw('MAX(tanggal) as terakhir_tanggal')
            ->groupBy($nameCol);

        if ($q !== null && trim($q) !== '') {
            $query->where($nameCol, 'like', '%'.trim($q).'%');
        }

        if ($status === 'belum_lunas') {
            $query->havingRaw("(SUM({$baruCol}) - SUM({$bayarCol})) > 0");
        } elseif ($status === 'lunas') {
            $query->havingRaw("(SUM({$baruCol}) - SUM({$bayarCol})) <= 0");
        }

        $rows = $query
            ->orderByDesc('total_sisa')
            ->orderBy($nameCol)
            ->get()
            ->map(function (Model $row): object {
                return (object) [
                    'nama' => (string) $row->getAttribute('nama'),
                    'total_pokok' => (int) $row->getAttribute('total_pokok'),
                    'total_bayar' => (int) $row->getAttribute('total_bayar'),
                    'total_sisa' => (int) $row->getAttribute('total_sisa'),
                    'terakhir_tanggal' => (string) $row->getAttribute('terakhir_tanggal'),
                ];
            });

        return [
            'items' => $rows,
            'totals' => [
                'total_pokok' => (int) $rows->sum('total_pokok'),
                'total_bayar' => (int) $rows->sum('total_bayar'),
                'total_sisa' => (int) $rows->sum('total_sisa'),
            ],
        ];
    }

    /**
     * Bangun riwayat kronologis dan saldo berjalan untuk satu pembeli/pemasok.
     *
     * @param  class-string<Model>  $modelClass
     * @return array{
     *     nama: string,
     *     entries: Collection<int, mixed>,
     *     summary: array{total_pokok: int, total_bayar: int, total_sisa: int},
     * }
     */
    private function buildRiwayat(
        string $modelClass,
        string $nameCol,
        string $baruCol,
        string $bayarCol,
        string $nama,
    ): array {
        $entries = $modelClass::query()
            ->with('transaksi:id,no_bukti')
            ->where($nameCol, $nama)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $running = 0;
        foreach ($entries as $entry) {
            $running += (int) $entry->getAttribute($baruCol) - (int) $entry->getAttribute($bayarCol);
            $entry->setAttribute('saldo_berjalan', $running);
        }

        $totalPokok = (int) $entries->sum($baruCol);
        $totalBayar = (int) $entries->sum($bayarCol);

        return [
            'nama' => $nama,
            'entries' => $entries->reverse()->values(),
            'summary' => [
                'total_pokok' => $totalPokok,
                'total_bayar' => $totalBayar,
                'total_sisa' => $totalPokok - $totalBayar,
            ],
        ];
    }

    /**
     * Hitung sisa piutang/utang untuk satu pihak (opsional mengunci baris untuk update).
     *
     * @param  class-string<Model>  $modelClass
     */
    private function hitungSisa(
        string $modelClass,
        string $nameCol,
        string $baruCol,
        string $bayarCol,
        string $nama,
        bool $lock = false,
    ): int {
        $query = $modelClass::query()->where($nameCol, $nama);

        if ($lock) {
            $query->lockForUpdate();
        }

        $rows = $query->get([$baruCol, $bayarCol]);

        return (int) ($rows->sum($baruCol) - $rows->sum($bayarCol));
    }

    /**
     * Hasilkan nomor bukti otomatis PIU-0001 / UTG-0001 untuk pencatatan pokok baru.
     *
     * @param  class-string<Model>  $modelClass
     */
    private function generateNoBukti(string $modelClass, string $prefix): string
    {
        $existing = $modelClass::query()
            ->where('no_bukti', 'like', "{$prefix}-%")
            ->lockForUpdate()
            ->pluck('no_bukti');

        $maxNumber = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';

        foreach ($existing as $noBukti) {
            if (preg_match($pattern, (string) $noBukti, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return sprintf('%s-%04d', $prefix, $maxNumber + 1);
    }
}
