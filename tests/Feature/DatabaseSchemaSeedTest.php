<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Enums\StatusKonten;
use App\Enums\TipeMutasiStok;
use App\Enums\UserRole;
use App\Models\Barang;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\KontenMedsos;
use App\Models\MutasiStok;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Utang;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_owner_barang_karyawan_and_transaksi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', config('app.owner.email'))->first();
        $this->assertNotNull($owner);
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertTrue($owner->isOwner());

        $this->assertDatabaseCount('barang', 5);
        $this->assertDatabaseCount('karyawan', 3);
        $this->assertDatabaseCount('transaksi', 10);

        $trx = Transaksi::query()->where('no_bukti', 'TRX-0001')->firstOrFail();
        $this->assertSame(JenisTransaksi::Masuk, $trx->jenis);
        $this->assertIsInt($trx->jumlah);
        $this->assertNotNull($trx->barang);
        $this->assertNotNull($trx->karyawan);
    }

    public function test_unique_constraints_and_model_relationships_work(): void
    {
        $barang = Barang::query()->create([
            'kode' => 'TEST-01',
            'nama' => 'Kayu Kamper 4x6',
            'satuan' => 'batang',
            'stok' => 12.50,
            'stok_min' => 5.00,
            'harga_beli' => 95000,
            'harga_jual' => 125000,
        ]);

        $karyawan = Karyawan::query()->create([
            'nama' => 'Budi Santoso',
            'jabatan' => 'Finishing',
            'telepon' => '08123456789',
            'tgl_masuk' => '2025-01-10',
            'gaji_pokok' => 3500000,
            'status' => StatusKaryawan::Aktif,
        ]);

        $piutang = Piutang::query()->create([
            'tanggal' => '2026-12-08',
            'nama_pembeli' => 'CV Maju Jaya',
            'keterangan' => 'Pembelian kredit kayu',
            'piutang_baru' => 5000000,
            'cicilan' => 0,
            'no_bukti' => 'PIU-001',
        ]);

        $utang = Utang::query()->create([
            'tanggal' => '2026-12-08',
            'nama_pemasok' => 'UD Rimba Sejati',
            'keterangan' => 'Pembelian bahan baku kredit',
            'utang_baru' => 4000000,
            'pembayaran' => 0,
            'no_bukti' => 'UTG-001',
        ]);

        $transaksi = Transaksi::query()->create([
            'tanggal' => '2026-12-08',
            'no_bukti' => 'TRX-TEST-001',
            'keterangan' => 'Uji relasi transaksi',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Penjualan',
            'jumlah' => 500000,
            'barang_id' => $barang->id,
            'karyawan_id' => $karyawan->id,
            'piutang_id' => $piutang->id,
            'utang_id' => $utang->id,
        ]);

        $mutasi = MutasiStok::query()->create([
            'barang_id' => $barang->id,
            'tanggal' => '2026-12-08',
            'tipe' => TipeMutasiStok::Keluar,
            'jumlah' => 2.50,
            'keterangan' => 'Penjualan uji',
            'transaksi_id' => $transaksi->id,
        ]);

        $gaji = Gaji::query()->create([
            'karyawan_id' => $karyawan->id,
            'periode' => '2026-12',
            'pokok' => 3500000,
            'tunjangan' => 250000,
            'potongan' => 50000,
            'total' => 3700000,
            'status' => StatusGaji::Draft,
        ]);

        $konten = KontenMedsos::query()->create([
            'tanggal' => '2026-12-08',
            'platform' => 'Instagram',
            'judul' => 'Promo Meja Jati Akhir Tahun',
            'status' => StatusKonten::Terbit,
            'jangkauan' => 1450,
            'link' => 'https://instagram.com/p/contoh',
        ]);

        $this->assertTrue($transaksi->barang->is($barang));
        $this->assertTrue($transaksi->karyawan->is($karyawan));
        $this->assertTrue($transaksi->piutang->is($piutang));
        $this->assertTrue($transaksi->utang->is($utang));
        $this->assertTrue($mutasi->barang->is($barang));
        $this->assertTrue($mutasi->transaksi->is($transaksi));
        $this->assertTrue($gaji->karyawan->is($karyawan));
        $this->assertSame(StatusKonten::Terbit, $konten->status);

        $this->expectException(QueryException::class);
        Gaji::query()->create([
            'karyawan_id' => $karyawan->id,
            'periode' => '2026-12',
            'pokok' => 3500000,
            'tunjangan' => 0,
            'potongan' => 0,
            'total' => 3500000,
            'status' => StatusGaji::Draft,
        ]);
    }
}
