<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Utang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PiutangUtangTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_piutang_utang_routes(): void
    {
        $this->get(route('piutang-utang.index'))->assertRedirect(route('login'));
        $this->post(route('piutang-utang.piutang.store'), [])->assertRedirect(route('login'));
        $this->post(route('piutang-utang.utang.store'), [])->assertRedirect(route('login'));
    }

    public function test_piutang_3jt_cicilan_2jt_leaves_sisa_1jt_and_creates_kas_masuk(): void
    {
        $user = User::factory()->owner()->create();

        // Catat piutang baru Rp 3.000.000 -> belum ada transaksi kas
        $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'baru',
            'tanggal' => '2026-12-08',
            'nama_pembeli' => 'CV Maju Jaya',
            'jumlah' => 3000000,
            'keterangan' => 'Pembelian kayu meranti tempo',
        ])->assertRedirect(route('piutang-utang.index'));

        $this->assertDatabaseCount('transaksi', 0);

        // Catat cicilan Rp 2.000.000 -> sisa Rp 1.000.000 dan kas masuk Rp 2.000.000 (kategori Piutang)
        $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'cicilan',
            'tanggal' => '2026-12-08',
            'nama_pembeli' => 'CV Maju Jaya',
            'jumlah' => 2000000,
            'keterangan' => 'Cicilan pertama',
        ])->assertRedirect(route('piutang-utang.index'));

        $this->assertDatabaseCount('transaksi', 1);
        $trx = Transaksi::query()->firstOrFail();
        $this->assertSame(JenisTransaksi::Masuk, $trx->jenis);
        $this->assertSame('Piutang', $trx->kategori);
        $this->assertSame(2000000, $trx->jumlah);
        $this->assertNotNull($trx->piutang_id);

        // Ringkasan menampilkan sisa Rp 1.000.000
        $index = $this->actingAs($user)->get(route('piutang-utang.index'));
        $index->assertOk();
        $index->assertSee('CV Maju Jaya');
        $index->assertSee('Rp 3.000.000');
        $index->assertSee('Rp 2.000.000');
        $index->assertSee('Rp 1.000.000');

        // Halaman riwayat pembeli menampilkan rincian & saldo berjalan
        $riwayat = $this->actingAs($user)->get(route('piutang-utang.piutang.show', ['nama' => 'CV Maju Jaya']));
        $riwayat->assertOk();
        $riwayat->assertSee('Pembelian kayu meranti tempo');
        $riwayat->assertSee('Cicilan pertama');
        $riwayat->assertSee($trx->no_bukti);

        // Cicilan melebihi sisa Rp 1.000.000 ditolak
        $overPay = $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'cicilan',
            'tanggal' => '2026-12-08',
            'nama_pembeli' => 'CV Maju Jaya',
            'jumlah' => 1500000,
        ]);

        $overPay->assertSessionHasErrors('jumlah');
        $this->assertDatabaseCount('transaksi', 1);
    }

    public function test_utang_pembayaran_creates_kas_keluar_and_prevents_overpayment(): void
    {
        $user = User::factory()->owner()->create();

        // Catat utang baru Rp 5.000.000
        $this->actingAs($user)->post(route('piutang-utang.utang.store'), [
            'jenis_entri' => 'baru',
            'tanggal' => '2026-12-08',
            'nama_pemasok' => 'UD Rimba Sejati',
            'jumlah' => 5000000,
            'keterangan' => 'Pasokan kayu jati',
        ])->assertRedirect(route('piutang-utang.index'));

        $this->assertDatabaseCount('transaksi', 0);

        // Bayar Rp 3.500.000 -> kas keluar tercatat & sisa Rp 1.500.000
        $this->actingAs($user)->post(route('piutang-utang.utang.store'), [
            'jenis_entri' => 'bayar',
            'tanggal' => '2026-12-08',
            'nama_pemasok' => 'UD Rimba Sejati',
            'jumlah' => 3500000,
            'kategori' => 'Pembelian stok',
            'keterangan' => 'Transfer tahap 1',
        ])->assertRedirect(route('piutang-utang.index'));

        $this->assertDatabaseCount('transaksi', 1);
        $trx = Transaksi::query()->firstOrFail();
        $this->assertSame(JenisTransaksi::Keluar, $trx->jenis);
        $this->assertSame('Pembelian stok', $trx->kategori);
        $this->assertSame(3500000, $trx->jumlah);
        $this->assertNotNull($trx->utang_id);

        // Pembayaran melebihi sisa Rp 1.500.000 ditolak
        $overPay = $this->actingAs($user)->post(route('piutang-utang.utang.store'), [
            'jenis_entri' => 'bayar',
            'tanggal' => '2026-12-08',
            'nama_pemasok' => 'UD Rimba Sejati',
            'jumlah' => 2000000,
        ]);

        $overPay->assertSessionHasErrors('jumlah');
        $this->assertDatabaseCount('transaksi', 1);

        // Riwayat pemasok menampilkan sisa Rp 1.500.000
        $riwayat = $this->actingAs($user)->get(route('piutang-utang.utang.show', ['nama' => 'UD Rimba Sejati']));
        $riwayat->assertOk();
        $riwayat->assertSee('Rp 1.500.000');

        // Hapus entri pembayaran -> transaksi kas dibatalkan
        $bayarRow = Utang::query()->where('pembayaran', 3500000)->firstOrFail();
        $this->actingAs($user)->delete(route('piutang-utang.utang.destroy', $bayarRow))
            ->assertRedirect(route('piutang-utang.utang.show', ['nama' => 'UD Rimba Sejati']));

        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_deleting_pokok_blocked_if_cicilan_exceeds_remaining_and_filters_work(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'baru',
            'tanggal' => '2026-12-01',
            'nama_pembeli' => 'Toko Lunas',
            'jumlah' => 1000000,
        ]);

        $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'cicilan',
            'tanggal' => '2026-12-02',
            'nama_pembeli' => 'Toko Lunas',
            'jumlah' => 1000000,
        ]);

        $this->actingAs($user)->post(route('piutang-utang.piutang.store'), [
            'jenis_entri' => 'baru',
            'tanggal' => '2026-12-03',
            'nama_pembeli' => 'Toko Belum',
            'jumlah' => 2000000,
        ]);

        // Filter belum_lunas -> hanya Toko Belum muncul di tabel ringkasan
        $belum = $this->actingAs($user)->get(route('piutang-utang.index', ['status' => 'belum_lunas']));
        $belum->assertOk();
        $this->assertSame(['Toko Belum'], $belum->viewData('piutang')['items']->pluck('nama')->all());

        // Hapus piutang_baru Toko Lunas saat cicilan sudah ada -> ditolak
        $pokokLunas = Piutang::query()->where('nama_pembeli', 'Toko Lunas')->where('piutang_baru', 1000000)->firstOrFail();
        $this->actingAs($user)->delete(route('piutang-utang.piutang.destroy', $pokokLunas))
            ->assertSessionHasErrors('hapus');
    }
}
