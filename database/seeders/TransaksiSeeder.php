<?php

namespace Database\Seeders;

use App\Enums\JenisTransaksi;
use App\Models\Barang;
use App\Models\Karyawan;
use App\Models\Transaksi;
use Illuminate\Database\Seeder;

class TransaksiSeeder extends Seeder
{
    /**
     * Seed 10 sample transactions aligned with official categories and TRX-0001 numbering.
     */
    public function run(): void
    {
        $meranti = Barang::query()->where('kode', 'KY-MRN-01')->first();
        $jati = Barang::query()->where('kode', 'KY-JTI-02')->first();
        $semen = Barang::query()->where('kode', 'MT-SMN-03')->first();
        $tripleks = Barang::query()->where('kode', 'MT-TRG-04')->first();
        $meja = Barang::query()->where('kode', 'FN-MJA-05')->first();

        $asep = Karyawan::query()->where('nama', 'Asep Sunandar')->first();
        $dedi = Karyawan::query()->where('nama', 'Dedi Kusnadi')->first();

        $transactions = [
            [
                'tanggal' => '2026-12-01',
                'no_bukti' => 'TRX-0001',
                'keterangan' => 'Penjualan 12 batang Kayu Meranti Balok - Proyek Buahbatu',
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Penjualan',
                'jumlah' => 2220000,
                'barang_id' => $meranti?->id,
                'karyawan_id' => $dedi?->id,
            ],
            [
                'tanggal' => '2026-12-02',
                'no_bukti' => 'TRX-0002',
                'keterangan' => 'Penjualan 30 sak Semen Tiga Roda - Toko Bangunan Sukajadi',
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Penjualan',
                'jumlah' => 2040000,
                'barang_id' => $semen?->id,
                'karyawan_id' => null,
            ],
            [
                'tanggal' => '2026-12-02',
                'no_bukti' => 'TRX-0003',
                'keterangan' => 'Pembelian stok Papan Kayu Jati dari pemasok Garut',
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => 'Pembelian stok',
                'jumlah' => 3200000,
                'barang_id' => $jati?->id,
                'karyawan_id' => null,
            ],
            [
                'tanggal' => '2026-12-03',
                'no_bukti' => 'TRX-0004',
                'keterangan' => 'Biaya listrik workshop dan air bulan Desember',
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => 'Operasional',
                'jumlah' => 650000,
                'barang_id' => null,
                'karyawan_id' => null,
            ],
            [
                'tanggal' => '2026-12-04',
                'no_bukti' => 'TRX-0005',
                'keterangan' => 'Penjualan 1 set Meja Makan Jati Minimalis - Ibu Rina Dago',
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Penjualan',
                'jumlah' => 3750000,
                'barang_id' => $meja?->id,
                'karyawan_id' => $asep?->id,
            ],
            [
                'tanggal' => '2026-12-05',
                'no_bukti' => 'TRX-0006',
                'keterangan' => 'Penjualan 20 lembar Tripleks Meranti 9 mm - Kontraktor Antapani',
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Penjualan',
                'jumlah' => 2900000,
                'barang_id' => $tripleks?->id,
                'karyawan_id' => null,
            ],
            [
                'tanggal' => '2026-12-05',
                'no_bukti' => 'TRX-0007',
                'keterangan' => 'Pengisian BBM solar armada angkut kayu',
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => 'BBM',
                'jumlah' => 420000,
                'barang_id' => null,
                'karyawan_id' => $dedi?->id,
            ],
            [
                'tanggal' => '2026-12-06',
                'no_bukti' => 'TRX-0008',
                'keterangan' => 'Upah bongkar muat kiriman kayu jati 1 truk',
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => 'Bongkar muat',
                'jumlah' => 350000,
                'barang_id' => null,
                'karyawan_id' => $dedi?->id,
            ],
            [
                'tanggal' => '2026-12-07',
                'no_bukti' => 'TRX-0009',
                'keterangan' => 'Pelunasan cicilan piutang pelanggan CV Maju Jaya',
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Piutang',
                'jumlah' => 2460000,
                'barang_id' => $jati?->id,
                'karyawan_id' => null,
            ],
            [
                'tanggal' => '2026-12-08',
                'no_bukti' => 'TRX-0010',
                'keterangan' => 'Pembelian perlengkapan amplas, lem kayu, dan finishing melamin',
                'jenis' => JenisTransaksi::Keluar,
                'kategori' => 'Lainnya',
                'jumlah' => 540000,
                'barang_id' => null,
                'karyawan_id' => $asep?->id,
            ],
        ];

        foreach ($transactions as $transaction) {
            Transaksi::query()->updateOrCreate(
                ['no_bukti' => $transaction['no_bukti']],
                $transaction
            );
        }
    }
}
