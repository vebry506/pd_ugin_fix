<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenggajianService
{
    public function __construct(private readonly KasService $kasService) {}

    /**
     * Normalisasi string periode (Y-m) agar valid, default ke bulan berjalan.
     */
    public function resolvePeriode(?string $periode): string
    {
        if ($periode !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1) {
            return $periode;
        }

        return now()->format('Y-m');
    }

    /**
     * Format periode "2026-12" menjadi label Bahasa Indonesia "Desember 2026".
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
     * Bangun query daftar gaji berdasarkan periode, status, dan pencarian karyawan.
     *
     * @param  array{
     *     periode: string,
     *     status?: string|null,
     *     q?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $query = Gaji::query()
            ->where('periode', $filters['periode'])
            ->with(['karyawan:id,nama,jabatan,status', 'transaksi:id,no_bukti']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->whereHas('karyawan', function (Builder $sub) use ($keyword): void {
                $sub->where('nama', 'like', $keyword)
                    ->orWhere('jabatan', 'like', $keyword);
            });
        }

        return $query->orderBy(
            Karyawan::query()
                ->select('nama')
                ->whereColumn('karyawan.id', 'gaji.karyawan_id')
                ->limit(1)
        );
    }

    /**
     * Ringkasan penggajian untuk satu periode.
     *
     * @return array{total_nominal: int, sudah_dibayar: int, belum_dibayar: int, jumlah_dibayar: int, jumlah_belum: int}
     */
    public function summarize(string $periode): array
    {
        $row = Gaji::query()
            ->where('periode', $periode)
            ->selectRaw('COALESCE(SUM(total), 0) as total_nominal')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total ELSE 0 END), 0) as sudah_dibayar', [StatusGaji::Dibayar->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total ELSE 0 END), 0) as belum_dibayar', [StatusGaji::Draft->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as jumlah_dibayar', [StatusGaji::Dibayar->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as jumlah_belum', [StatusGaji::Draft->value])
            ->first();

        return [
            'total_nominal' => (int) ($row->total_nominal ?? 0),
            'sudah_dibayar' => (int) ($row->sudah_dibayar ?? 0),
            'belum_dibayar' => (int) ($row->belum_dibayar ?? 0),
            'jumlah_dibayar' => (int) ($row->jumlah_dibayar ?? 0),
            'jumlah_belum' => (int) ($row->jumlah_belum ?? 0),
        ];
    }

    /**
     * Generate baris gaji untuk semua karyawan Aktif pada periode tertentu (hanya yang belum ada).
     */
    public function generateUntukPeriode(string $periode): int
    {
        return DB::transaction(function () use ($periode): int {
            $existingIds = Gaji::query()
                ->where('periode', $periode)
                ->lockForUpdate()
                ->pluck('karyawan_id')
                ->all();

            $activeEmployees = Karyawan::query()
                ->where('status', StatusKaryawan::Aktif->value)
                ->whereNotIn('id', $existingIds)
                ->orderBy('nama')
                ->get();

            $created = 0;

            foreach ($activeEmployees as $karyawan) {
                Gaji::query()->create([
                    'karyawan_id' => $karyawan->id,
                    'periode' => $periode,
                    'pokok' => $karyawan->gaji_pokok,
                    'tunjangan' => 0,
                    'potongan' => 0,
                    'total' => $karyawan->gaji_pokok,
                    'status' => StatusGaji::Draft,
                ]);
                $created++;
            }

            return $created;
        });
    }

    /**
     * Perbarui tunjangan dan potongan, hitung total otomatis, dan sinkronkan transaksi bila sudah dibayar.
     *
     * @param  array{tunjangan: int|string, potongan: int|string}  $data
     */
    public function ubahKomponen(Gaji $gaji, array $data): Gaji
    {
        return DB::transaction(function () use ($gaji, $data): Gaji {
            $lockedGaji = Gaji::query()
                ->whereKey($gaji->id)
                ->lockForUpdate()
                ->with('karyawan')
                ->firstOrFail();

            $tunjangan = (int) $data['tunjangan'];
            $potongan = (int) $data['potongan'];
            $total = (int) $lockedGaji->pokok + $tunjangan - $potongan;

            if ($total < 0) {
                throw ValidationException::withMessages([
                    'potongan' => 'Potongan tidak boleh melebihi gaji pokok ditambah tunjangan.',
                ]);
            }

            if ($lockedGaji->status === StatusGaji::Dibayar && $total <= 0) {
                throw ValidationException::withMessages([
                    'potongan' => 'Total gaji yang sudah dibayar harus lebih besar dari Rp 0.',
                ]);
            }

            $lockedGaji->update([
                'tunjangan' => $tunjangan,
                'potongan' => $potongan,
                'total' => $total,
            ]);

            if ($lockedGaji->status === StatusGaji::Dibayar && $lockedGaji->transaksi_id !== null) {
                $transaksi = Transaksi::query()->find($lockedGaji->transaksi_id);
                if ($transaksi !== null) {
                    $this->kasService->ubah($transaksi, [
                        'tanggal' => $transaksi->tanggal->format('Y-m-d'),
                        'keterangan' => $this->keteranganTransaksi($lockedGaji),
                        'jenis' => JenisTransaksi::Keluar,
                        'kategori' => 'Gaji',
                        'jumlah' => $total,
                        'karyawan_id' => $lockedGaji->karyawan_id,
                    ]);
                }
            }

            return $lockedGaji->refresh();
        });
    }

    /**
     * Ubah status gaji ke Dibayar (buat 1 transaksi keluar kategori Gaji) atau kembalikan ke Belum (batalkan transaksi).
     */
    public function ubahStatus(Gaji $gaji, StatusGaji $targetStatus): Gaji
    {
        return DB::transaction(function () use ($gaji, $targetStatus): Gaji {
            $lockedGaji = Gaji::query()
                ->whereKey($gaji->id)
                ->lockForUpdate()
                ->with('karyawan')
                ->firstOrFail();

            if ($targetStatus === StatusGaji::Dibayar) {
                if (
                    $lockedGaji->status === StatusGaji::Dibayar
                    && $lockedGaji->transaksi_id !== null
                    && Transaksi::query()->whereKey($lockedGaji->transaksi_id)->exists()
                ) {
                    return $lockedGaji;
                }

                if ($lockedGaji->total <= 0) {
                    throw ValidationException::withMessages([
                        'gaji' => 'Total gaji harus lebih besar dari Rp 0 sebelum ditandai dibayar.',
                    ]);
                }

                $transaksi = $this->kasService->catat([
                    'tanggal' => now()->toDateString(),
                    'keterangan' => $this->keteranganTransaksi($lockedGaji),
                    'jenis' => JenisTransaksi::Keluar,
                    'kategori' => 'Gaji',
                    'jumlah' => $lockedGaji->total,
                    'karyawan_id' => $lockedGaji->karyawan_id,
                ]);

                $lockedGaji->update([
                    'status' => StatusGaji::Dibayar,
                    'transaksi_id' => $transaksi->id,
                ]);

                return $lockedGaji->refresh();
            }

            // Kembalikan ke status Belum (Draft): batalkan transaksi kas terkait jika ada
            $transaksiId = $lockedGaji->transaksi_id;
            $lockedGaji->update([
                'status' => StatusGaji::Draft,
                'transaksi_id' => null,
            ]);

            if ($transaksiId !== null) {
                $transaksi = Transaksi::query()->find($transaksiId);
                if ($transaksi !== null) {
                    $this->kasService->hapus($transaksi);
                }
            }

            return $lockedGaji->refresh();
        });
    }

    /**
     * Hapus baris gaji (batalkan transaksi terkait bila sudah dibayar).
     */
    public function hapus(Gaji $gaji): void
    {
        DB::transaction(function () use ($gaji): void {
            $lockedGaji = Gaji::query()
                ->whereKey($gaji->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transaksiId = $lockedGaji->transaksi_id;
            $lockedGaji->delete();

            if ($transaksiId !== null) {
                $transaksi = Transaksi::query()->find($transaksiId);
                if ($transaksi !== null) {
                    $this->kasService->hapus($transaksi);
                }
            }
        });
    }

    /**
     * Susun keterangan standar untuk transaksi kas penggajian.
     */
    private function keteranganTransaksi(Gaji $gaji): string
    {
        $nama = $gaji->karyawan?->nama ?? 'Karyawan';
        $periodeLabel = self::formatPeriode($gaji->periode);

        return "Pembayaran gaji {$nama} ({$periodeLabel})";
    }
}
