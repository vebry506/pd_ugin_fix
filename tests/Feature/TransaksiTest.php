<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Models\Barang;
use App\Models\Karyawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\KasService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_transaksi_routes(): void
    {
        $this->get(route('transaksi.index'))->assertRedirect(route('login'));
        $this->post(route('transaksi.store'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_update_and_delete_transaksi(): void
    {
        $user = User::factory()->owner()->create();

        $createResponse = $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '2026-12-08',
            'keterangan' => 'Penjualan kayu jati tunai',
            'jenis' => JenisTransaksi::Masuk->value,
            'kategori' => 'Penjualan',
            'jumlah' => 1500000,
        ]);

        $createResponse->assertRedirect(route('transaksi.index'));

        $trx = Transaksi::query()->where('keterangan', 'Penjualan kayu jati tunai')->firstOrFail();
        $this->assertSame('TRX-0001', $trx->no_bukti);
        $this->assertSame(1500000, $trx->jumlah);

        $updateResponse = $this->actingAs($user)->patch(route('transaksi.update', $trx), [
            'tanggal' => '2026-12-09',
            'keterangan' => 'Penjualan kayu jati revisi',
            'jenis' => JenisTransaksi::Keluar->value,
            'kategori' => 'Operasional',
            'jumlah' => 750000,
        ]);

        $updateResponse->assertRedirect(route('transaksi.index'));
        $trx->refresh();
        $this->assertSame('TRX-0001', $trx->no_bukti);
        $this->assertSame('Penjualan kayu jati revisi', $trx->keterangan);
        $this->assertSame(JenisTransaksi::Keluar, $trx->jenis);
        $this->assertSame('Operasional', $trx->kategori);
        $this->assertSame(750000, $trx->jumlah);

        $deleteResponse = $this->actingAs($user)->delete(route('transaksi.destroy', $trx));
        $deleteResponse->assertRedirect(route('transaksi.index'));
        $this->assertDatabaseMissing('transaksi', ['id' => $trx->id]);
    }

    public function test_store_validates_required_date_positive_amount_and_valid_category(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->actingAs($user)->post(route('transaksi.store'), [
            'tanggal' => '',
            'keterangan' => 'Uji validasi',
            'jenis' => 'masuk',
            'kategori' => 'Kategori Tidak Valid',
            'jumlah' => 0,
        ]);

        $response->assertSessionHasErrors(['tanggal', 'kategori', 'jumlah']);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_kas_service_generates_sequential_non_duplicating_no_bukti(): void
    {
        $kas = app(KasService::class);

        $trx1 = $kas->catat([
            'tanggal' => '2026-12-01',
            'keterangan' => 'Transaksi pertama',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Penjualan',
            'jumlah' => 100000,
        ]);

        $trx2 = $kas->catat([
            'tanggal' => '2026-12-02',
            'keterangan' => 'Transaksi kedua',
            'jenis' => JenisTransaksi::Keluar,
            'kategori' => 'BBM',
            'jumlah' => 50000,
        ]);

        $this->assertSame('TRX-0001', $trx1->no_bukti);
        $this->assertSame('TRX-0002', $trx2->no_bukti);

        // Delete the first record and ensure the next number still increments safely
        $kas->hapus($trx1);

        $trx3 = $kas->catat([
            'tanggal' => '2026-12-03',
            'keterangan' => 'Transaksi ketiga',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Piutang',
            'jumlah' => 250000,
        ]);

        $this->assertSame('TRX-0003', $trx3->no_bukti);
    }

    public function test_transaksi_index_filters_summarizes_and_paginates_15_per_page(): void
    {
        $user = User::factory()->owner()->create();
        $kas = app(KasService::class);
        $barang = Barang::query()->create([
            'kode' => 'BRG-01',
            'nama' => 'Kayu Mahoni',
            'satuan' => 'batang',
            'stok' => 10,
            'stok_min' => 2,
            'harga_beli' => 100000,
            'harga_jual' => 150000,
        ]);
        $karyawan = Karyawan::query()->create([
            'nama' => 'Ujang',
            'jabatan' => 'Sopir',
            'tgl_masuk' => '2024-01-01',
            'gaji_pokok' => 3000000,
        ]);

        for ($i = 1; $i <= 16; $i++) {
            $kas->catat([
                'tanggal' => sprintf('2026-12-%02d', min($i, 28)),
                'keterangan' => "Penjualan batch {$i}",
                'jenis' => JenisTransaksi::Masuk,
                'kategori' => 'Penjualan',
                'jumlah' => 100000,
                'barang_id' => $barang->id,
            ]);
        }

        $kas->catat([
            'tanggal' => '2026-12-10',
            'keterangan' => 'Solar truk pengiriman',
            'jenis' => JenisTransaksi::Keluar,
            'kategori' => 'BBM',
            'jumlah' => 300000,
            'karyawan_id' => $karyawan->id,
        ]);

        // Unfiltered page 1 should show 15 items and summary totals (1,600,000 masuk, 300,000 keluar, saldo 1,300,000)
        $index = $this->actingAs($user)->get(route('transaksi.index'));
        $index->assertOk();
        $index->assertSee('Rp 1.600.000');
        $index->assertSee('Rp 300.000');
        $index->assertSee('Rp 1.300.000');
        $this->assertCount(15, $index->viewData('transaksi'));

        // Filtered by jenis=keluar and kategori=BBM and search=Solar
        $filtered = $this->actingAs($user)->get(route('transaksi.index', [
            'tanggal_dari' => '2026-12-10',
            'tanggal_sampai' => '2026-12-10',
            'jenis' => 'keluar',
            'kategori' => 'BBM',
            'q' => 'Solar',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('Solar truk pengiriman');
        $filtered->assertDontSee('Penjualan batch 1');
        $this->assertSame(0, $filtered->viewData('ringkasan')['total_masuk']);
        $this->assertSame(300000, $filtered->viewData('ringkasan')['total_keluar']);
        $this->assertSame(-300000, $filtered->viewData('ringkasan')['saldo']);
    }
}
