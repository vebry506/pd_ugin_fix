<?php

namespace App\Services;

use App\Enums\StatusKaryawan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class KaryawanService
{
    /**
     * Bangun query daftar karyawan terfilter berdasarkan status dan kata kunci.
     *
     * @param  array{
     *     q?: string|null,
     *     status?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $query = Karyawan::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $sub) use ($keyword): void {
                $sub->where('nama', 'like', $keyword)
                    ->orWhere('jabatan', 'like', $keyword)
                    ->orWhere('telepon', 'like', $keyword);
            });
        }

        return $query->orderBy('nama');
    }

    /**
     * Hitung ringkasan jumlah karyawan dan total beban gaji pokok aktif.
     *
     * @return array{total_karyawan: int, total_aktif: int, total_cuti: int, beban_pokok_aktif: int}
     */
    public function summarize(): array
    {
        $row = Karyawan::query()
            ->selectRaw('COUNT(*) as total_karyawan')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as total_aktif', [StatusKaryawan::Aktif->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as total_cuti', [StatusKaryawan::Cuti->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN gaji_pokok ELSE 0 END), 0) as beban_pokok_aktif', [StatusKaryawan::Aktif->value])
            ->first();

        return [
            'total_karyawan' => (int) ($row->total_karyawan ?? 0),
            'total_aktif' => (int) ($row->total_aktif ?? 0),
            'total_cuti' => (int) ($row->total_cuti ?? 0),
            'beban_pokok_aktif' => (int) ($row->beban_pokok_aktif ?? 0),
        ];
    }

    /**
     * Simpan data karyawan baru.
     *
     * @param  array{
     *     nama: string,
     *     jabatan: string,
     *     telepon?: string|null,
     *     tgl_masuk: string,
     *     gaji_pokok: int|string,
     *     status: StatusKaryawan|string,
     * }  $data
     */
    public function simpan(array $data): Karyawan
    {
        return DB::transaction(function () use ($data): Karyawan {
            return Karyawan::query()->create([
                'nama' => trim((string) $data['nama']),
                'jabatan' => trim((string) $data['jabatan']),
                'telepon' => isset($data['telepon']) && trim((string) $data['telepon']) !== ''
                    ? trim((string) $data['telepon'])
                    : null,
                'tgl_masuk' => $data['tgl_masuk'],
                'gaji_pokok' => (int) $data['gaji_pokok'],
                'status' => $data['status'],
            ]);
        });
    }

    /**
     * Perbarui data karyawan.
     *
     * @param  array{
     *     nama: string,
     *     jabatan: string,
     *     telepon?: string|null,
     *     tgl_masuk: string,
     *     gaji_pokok: int|string,
     *     status: StatusKaryawan|string,
     * }  $data
     */
    public function ubah(Karyawan $karyawan, array $data): Karyawan
    {
        return DB::transaction(function () use ($karyawan, $data): Karyawan {
            $karyawan->update([
                'nama' => trim((string) $data['nama']),
                'jabatan' => trim((string) $data['jabatan']),
                'telepon' => isset($data['telepon']) && trim((string) $data['telepon']) !== ''
                    ? trim((string) $data['telepon'])
                    : null,
                'tgl_masuk' => $data['tgl_masuk'],
                'gaji_pokok' => (int) $data['gaji_pokok'],
                'status' => $data['status'],
            ]);

            return $karyawan->refresh();
        });
    }

    /**
     * Hapus data karyawan.
     */
    public function hapus(Karyawan $karyawan): void
    {
        DB::transaction(function () use ($karyawan): void {
            $karyawan->delete();
        });
    }
}
