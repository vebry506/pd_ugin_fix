<?php

namespace Database\Seeders;

use App\Models\Barang;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    /**
     * Seed sample inventory items for PD. Ugin Sugianto.
     */
    public function run(): void
    {
        $items = [
            [
                'kode' => 'KY-MRN-01',
                'nama' => 'Kayu Meranti Balok 6x12x400',
                'satuan' => 'batang',
                'stok' => 45.00,
                'stok_min' => 10.00,
                'harga_beli' => 145000,
                'harga_jual' => 185000,
            ],
            [
                'kode' => 'KY-JTI-02',
                'nama' => 'Papan Kayu Jati Perhutani 3x20x200',
                'satuan' => 'lembar',
                'stok' => 28.50,
                'stok_min' => 8.00,
                'harga_beli' => 320000,
                'harga_jual' => 410000,
            ],
            [
                'kode' => 'MT-SMN-03',
                'nama' => 'Semen Tiga Roda 50 kg',
                'satuan' => 'sak',
                'stok' => 120.00,
                'stok_min' => 25.00,
                'harga_beli' => 58000,
                'harga_jual' => 68000,
            ],
            [
                'kode' => 'MT-TRG-04',
                'nama' => 'Tripleks Meranti 9 mm',
                'satuan' => 'lembar',
                'stok' => 60.00,
                'stok_min' => 15.00,
                'harga_beli' => 115000,
                'harga_jual' => 145000,
            ],
            [
                'kode' => 'FN-MJA-05',
                'nama' => 'Meja Makan Jati Minimalis 4 Kursi',
                'satuan' => 'set',
                'stok' => 4.00,
                'stok_min' => 2.00,
                'harga_beli' => 2800000,
                'harga_jual' => 3750000,
            ],
        ];

        foreach ($items as $item) {
            Barang::query()->updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }
}
