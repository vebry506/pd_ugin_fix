<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Enums\TipeMutasiStok;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_stok_routes(): void
    {
        $this->get(route('stok.index'))->assertRedirect(route('login'));
        $this->post(route('stok.store'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_view_detail_update_and_delete_barang(): void
    {
        $user = User::factory()->owner()->create();

        $createResponse = $this->actingAs($user)->post(route('stok.store'), [
            'kode' => 'KY-KMP-01',
            'nama' => 'Kayu Kamper Samarinda',
            'satuan' => 'batang',
            'stok' => 15,
            'stok_min' => 5,
            'harga_beli' => 120000,
            'harga_jual' => 155000,
        ]);

        $createResponse->assertRedirect(route('stok.index'));

        $barang = Barang::query()->where('kode', 'KY-KMP-01')->firstOrFail();
        $this->assertEquals(15.0, (float) $barang->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $barang->id,
            'tipe' => TipeMutasiStok::Masuk->value,
            'jumlah' => 15.00,
            'keterangan' => 'Stok awal barang',
        ]);

        $detailResponse = $this->actingAs($user)->get(route('stok.show', $barang));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Kayu Kamper Samarinda');
        $detailResponse->assertSee('Stok awal barang');
        $detailResponse->assertSee('Aman');

        $updateResponse = $this->actingAs($user)->patch(route('stok.update', $barang), [
            'kode' => 'KY-KMP-01',
            'nama' => 'Kayu Kamper Oven',
            'satuan' => 'batang',
            'stok_min' => 20,
            'harga_beli' => 130000,
            'harga_jual' => 170000,
        ]);

        $updateResponse->assertRedirect(route('stok.index'));
        $barang->refresh();
        $this->assertSame('Kayu Kamper Oven', $barang->nama);
        $this->assertTrue($barang->isStokMenipis());

        $deleteResponse = $this->actingAs($user)->delete(route('stok.destroy', $barang));
        $deleteResponse->assertRedirect(route('stok.index'));
        $this->assertDatabaseMissing('barang', ['id' => $barang->id]);
    }

    public function test_stok_index_filters_menipis_and_paginates_15_per_page(): void
    {
        $user = User::factory()->owner()->create();

        for ($i = 1; $i <= 16; $i++) {
            Barang::query()->create([
                'kode' => sprintf('BRG-%02d', $i),
                'nama' => "Material Bangunan {$i}",
                'satuan' => 'pcs',
                'stok' => $i <= 3 ? 2 : 50,
                'stok_min' => 5,
                'harga_beli' => 10000,
                'harga_jual' => 15000,
            ]);
        }

        $index = $this->actingAs($user)->get(route('stok.index'));
        $index->assertOk();
        $this->assertCount(15, $index->viewData('barang'));
        $this->assertSame(16, $index->viewData('ringkasan')['total_barang']);
        $this->assertSame(3, $index->viewData('ringkasan')['stok_menipis']);

        $filtered = $this->actingAs($user)->get(route('stok.index', [
            'status_stok' => 'menipis',
            'q' => 'Material Bangunan 1',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('BRG-01');
        $filtered->assertSee('Menipis');
        $filtered->assertDontSee('BRG-04');
    }

    public function test_penyesuaian_stok_adds_subtracts_and_prevents_negative_stock(): void
    {
        $user = User::factory()->owner()->create();
        $barang = Barang::query()->create([
            'kode' => 'KY-JTI-99',
            'nama' => 'Kayu Jati Balok',
            'satuan' => 'batang',
            'stok' => 10,
            'stok_min' => 4,
            'harga_beli' => 200000,
            'harga_jual' => 260000,
        ]);

        // Tambah 5
        $this->actingAs($user)->post(route('stok.penyesuaian', $barang), [
            'tanggal' => '2026-12-08',
            'arah' => 'tambah',
            'jumlah' => 5,
            'keterangan' => 'Temuan stok opname',
            '_redirect_to' => 'show',
        ])->assertRedirect(route('stok.show', $barang));

        $this->assertEquals(15.0, (float) $barang->fresh()->stok);

        // Kurang 3
        $this->actingAs($user)->post(route('stok.penyesuaian', $barang), [
            'tanggal' => '2026-12-08',
            'arah' => 'kurang',
            'jumlah' => 3,
            'keterangan' => 'Kayu retak',
            '_redirect_to' => 'show',
        ])->assertRedirect(route('stok.show', $barang));

        $this->assertEquals(12.0, (float) $barang->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $barang->id,
            'tipe' => TipeMutasiStok::Penyesuaian->value,
            'jumlah' => -3.00,
            'keterangan' => 'Kayu retak',
        ]);

        // Gagal bila melebihi stok tersedia
        $failResponse = $this->actingAs($user)->post(route('stok.penyesuaian', $barang), [
            'tanggal' => '2026-12-08',
            'arah' => 'kurang',
            'jumlah' => 20,
            'keterangan' => 'Pengurangan berlebih',
        ]);

        $failResponse->assertSessionHasErrors('jumlah');
        $this->assertEquals(12.0, (float) $barang->fresh()->stok);
    }

    public function test_transaksi_penjualan_dan_pembelian_otomatis_mutasi_dan_balik_saat_edit_hapus(): void
    {
        $user = User::factory()->owner()->create();
        $kayu = Barang::query()->create([
            'kode' => 'KY-MRN-10',
            'nama' => 'Kayu Meranti Balok',
            'satuan' => 'batang',
            'stok' => 20,
            'stok_min' => 5,
            'harga_beli' => 145000,
            'harga_jual' => 185000,
        ]);

        // 1. Jual 5 batang -> stok turun jadi 15 dan tercatat di mutasi_stok
        $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Jual 5 batang kayu meranti',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 925000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 5,
        ])->assertRedirect(route('transaksi.index'));

        $this->assertEquals(15.0, (float) $kayu->fresh()->stok);
        $trxJual = Transaksi::query()->where('keterangan', 'Jual 5 batang kayu meranti')->firstOrFail();
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $kayu->id,
            'transaksi_id' => $trxJual->id,
            'tipe' => TipeMutasiStok::Keluar->value,
            'jumlah' => 5.00,
        ]);

        // 2. Edit penjualan 5 -> 8 batang -> stok turun lagi jadi 12
        $this->actingAs($user)->patch(route('transaksi.update', $trxJual), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Jual 8 batang kayu meranti',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 1480000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 8,
        ])->assertRedirect(route('transaksi.index'));

        $this->assertEquals(12.0, (float) $kayu->fresh()->stok);
        $this->assertSame(1, MutasiStok::query()->where('transaksi_id', $trxJual->id)->count());
        $this->assertDatabaseHas('mutasi_stok', [
            'transaksi_id' => $trxJual->id,
            'jumlah' => 8.00,
        ]);

        // 3. Hapus transaksi penjualan -> stok kembali ke 20
        $this->actingAs($user)->delete(route('transaksi.destroy', $trxJual))
            ->assertRedirect(route('transaksi.index'));

        $this->assertEquals(20.0, (float) $kayu->fresh()->stok);
        $this->assertDatabaseMissing('mutasi_stok', ['transaksi_id' => $trxJual->id]);

        // 4. Pembelian stok 10 batang -> stok bertambah jadi 30
        $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Beli 10 batang kayu meranti',
            'jenis' => JenisTransaksi::Keluar->value,
            'kategori' => 'Pembelian stok',
            'jumlah' => 1450000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 10,
        ])->assertRedirect(route('transaksi.index'));

        $this->assertEquals(30.0, (float) $kayu->fresh()->stok);
        $trxBeli = Transaksi::query()->where('keterangan', 'Beli 10 batang kayu meranti')->firstOrFail();
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $kayu->id,
            'transaksi_id' => $trxBeli->id,
            'tipe' => TipeMutasiStok::Masuk->value,
            'jumlah' => 10.00,
        ]);
    }

    public function test_transaksi_tidak_boleh_membuat_stok_negatif_dan_validasi_pasangan_barang(): void
    {
        $user = User::factory()->owner()->create();
        $kayu = Barang::query()->create([
            'kode' => 'KY-MIN-01',
            'nama' => 'Kayu Terbatas',
            'satuan' => 'batang',
            'stok' => 4,
            'stok_min' => 2,
            'harga_beli' => 100000,
            'harga_jual' => 140000,
        ]);

        // Jual melebihi stok -> gagal dan stok tetap 4
        $overSell = $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Jual melebihi stok',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 700000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 5,
        ]);

        $overSell->assertSessionHasErrors('jumlah_barang');
        $this->assertEquals(4.0, (float) $kayu->fresh()->stok);
        $this->assertDatabaseCount('transaksi', 0);

        // Pilih barang tanpa jumlah_barang -> gagal validasi
        $missingQty = $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Pilih barang tanpa jumlah',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 140000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => '',
        ]);

        $missingQty->assertSessionHasErrors('jumlah_barang');

        // Beli 6 (stok jadi 10), lalu jual 8 (stok jadi 2), lalu coba hapus transaksi pembelian -> ditolak karena stok akan negatif
        $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Beli 6 batang',
            'jenis' => JenisTransaksi::Keluar->value,
            'kategori' => 'Pembelian stok',
            'jumlah' => 600000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 6,
        ])->assertRedirect(route('transaksi.index'));

        $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Jual 8 batang',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 1120000,
            'barang_id' => $kayu->id,
            'jumlah_barang' => 8,
        ])->assertRedirect(route('transaksi.index'));

        $this->assertEquals(2.0, (float) $kayu->fresh()->stok);
        $trxBeli = Transaksi::query()->where('keterangan', 'Beli 6 batang')->firstOrFail();

        $deleteBeli = $this->actingAs($user)->delete(route('transaksi.destroy', $trxBeli));
        $deleteBeli->assertSessionHasErrors('stok');
        $this->assertDatabaseHas('transaksi', ['id' => $trxBeli->id]);
        $this->assertEquals(2.0, (float) $kayu->fresh()->stok);
    }
}
