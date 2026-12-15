<?php

namespace Database\Seeders;

use App\Enums\StatusKaryawan;
use App\Models\Karyawan;
use Illuminate\Database\Seeder;

class KaryawanSeeder extends Seeder
{
    /**
     * Seed sample employees for PD. Ugin Sugianto.
     */
    public function run(): void
    {
        $employees = [
            [
                'nama' => 'Asep Sunandar',
                'jabatan' => 'Tukang Kayu Utama',
                'telepon' => '0812-2100-1101',
                'tgl_masuk' => '2021-03-15',
                'gaji_pokok' => 3800000,
                'status' => StatusKaryawan::Aktif,
            ],
            [
                'nama' => 'Dedi Kusnadi',
                'jabatan' => 'Operator Gudang & Pengiriman',
                'telepon' => '0813-2200-2202',
                'tgl_masuk' => '2022-07-01',
                'gaji_pokok' => 3200000,
                'status' => StatusKaryawan::Aktif,
            ],
            [
                'nama' => 'Siti Nurhaliza',
                'jabatan' => 'Admin Penjualan & Kasir',
                'telepon' => '0856-2300-3303',
                'tgl_masuk' => '2023-02-10',
                'gaji_pokok' => 3400000,
                'status' => StatusKaryawan::Aktif,
            ],
        ];

        foreach ($employees as $employee) {
            Karyawan::query()->updateOrCreate(
                ['nama' => $employee['nama'], 'jabatan' => $employee['jabatan']],
                $employee
            );
        }
    }
}
