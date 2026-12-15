<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanPenggajianTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_karyawan_and_penggajian_routes(): void
    {
        $this->get(route('karyawan.index'))->assertRedirect(route('login'));
        $this->get(route('penggajian.index'))->assertRedirect(route('login'));
    }

    public function test_karyawan_crud_supports_aktif_cuti_nonaktif_filter_and_search(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->post(route('karyawan.store'), [
            'nama' => 'Cecep Supriatna',
            'jabatan' => 'Tukang Kayu',
            'telepon' => '0812-3333-4444',
            'tgl_masuk' => '2024-05-10',
            'gaji_pokok' => 3500000,
            'status' => StatusKaryawan::Aktif->value,
        ])->assertRedirect(route('karyawan.index'));

        $this->actingAs($user)->post(route('karyawan.store'), [
            'nama' => 'Rudi Hartono',
            'jabatan' => 'Sopir Truk',
            'telepon' => '0813-5555-6666',
            'tgl_masuk' => '2024-06-01',
            'gaji_pokok' => 3000000,
            'status' => StatusKaryawan::Cuti->value,
        ])->assertRedirect(route('karyawan.index'));

        $cecep = Karyawan::query()->where('nama', 'Cecep Supriatna')->firstOrFail();
        $this->assertSame(StatusKaryawan::Aktif, $cecep->status);

        // Filter status=cuti & q=Rudi
        $filtered = $this->actingAs($user)->get(route('karyawan.index', [
            'status' => StatusKaryawan::Cuti->value,
            'q' => 'Rudi',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('Rudi Hartono');
        $filtered->assertDontSee('Cecep Supriatna');

        // Update Cecep ke Nonaktif
        $this->actingAs($user)->patch(route('karyawan.update', $cecep), [
            'nama' => 'Cecep Supriatna',
            'jabatan' => 'Kepala Tukang',
            'telepon' => '0812-3333-4444',
            'tgl_masuk' => '2024-05-10',
            'gaji_pokok' => 4000000,
            'status' => StatusKaryawan::Nonaktif->value,
        ])->assertRedirect(route('karyawan.index'));

        $cecep->refresh();
        $this->assertSame(StatusKaryawan::Nonaktif, $cecep->status);
        $this->assertSame(4000000, $cecep->gaji_pokok);

        // Delete Cecep
        $this->actingAs($user)->delete(route('karyawan.destroy', $cecep))
            ->assertRedirect(route('karyawan.index'));
        $this->assertDatabaseMissing('karyawan', ['id' => $cecep->id]);
    }

    public function test_generate_gaji_only_for_active_employees_without_duplicating_existing(): void
    {
        $user = User::factory()->owner()->create();

        $aktif1 = Karyawan::query()->create([
            'nama' => 'Aktif Satu',
            'jabatan' => 'Kayu',
            'tgl_masuk' => '2023-01-01',
            'gaji_pokok' => 3500000,
            'status' => StatusKaryawan::Aktif,
        ]);

        $cuti = Karyawan::query()->create([
            'nama' => 'Karyawan Cuti',
            'jabatan' => 'Gudang',
            'tgl_masuk' => '2023-02-01',
            'gaji_pokok' => 3000000,
            'status' => StatusKaryawan::Cuti,
        ]);

        $nonaktif = Karyawan::query()->create([
            'nama' => 'Karyawan Nonaktif',
            'jabatan' => 'Admin',
            'tgl_masuk' => '2023-03-01',
            'gaji_pokok' => 2800000,
            'status' => StatusKaryawan::Nonaktif,
        ]);

        // Generate pertama untuk 2026-12 -> hanya 1 baris untuk Aktif Satu
        $this->actingAs($user)->post(route('penggajian.generate'), [
            'periode' => '2026-12',
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12']));

        $this->assertDatabaseCount('gaji', 1);
        $this->assertDatabaseHas('gaji', [
            'karyawan_id' => $aktif1->id,
            'periode' => '2026-12',
            'pokok' => 3500000,
            'total' => 3500000,
            'status' => StatusGaji::Draft->value,
        ]);
        $this->assertDatabaseMissing('gaji', ['karyawan_id' => $cuti->id]);
        $this->assertDatabaseMissing('gaji', ['karyawan_id' => $nonaktif->id]);

        // Tambah karyawan aktif baru, lalu generate ulang -> Aktif Satu tidak duplikat, Aktif Dua dibuat
        $aktif2 = Karyawan::query()->create([
            'nama' => 'Aktif Dua',
            'jabatan' => 'Finishing',
            'tgl_masuk' => '2024-01-01',
            'gaji_pokok' => 3200000,
            'status' => StatusKaryawan::Aktif,
        ]);

        $this->actingAs($user)->post(route('penggajian.generate'), [
            'periode' => '2026-12',
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12']));

        $this->assertDatabaseCount('gaji', 2);
        $this->assertDatabaseHas('gaji', [
            'karyawan_id' => $aktif2->id,
            'periode' => '2026-12',
        ]);
    }

    public function test_edit_gaji_status_dibayar_creates_single_transaksi_and_reverts_cleanly_and_downloads_pdf(): void
    {
        $user = User::factory()->owner()->create();
        $karyawan = Karyawan::query()->create([
            'nama' => 'Asep Sunandar',
            'jabatan' => 'Tukang Kayu Utama',
            'tgl_masuk' => '2021-03-15',
            'gaji_pokok' => 3800000,
            'status' => StatusKaryawan::Aktif,
        ]);

        $this->actingAs($user)->post(route('penggajian.generate'), ['periode' => '2026-12']);
        $gaji = Gaji::query()->where('karyawan_id', $karyawan->id)->firstOrFail();

        // Edit tunjangan & potongan -> total = 3.800.000 + 300.000 - 100.000 = 4.000.000
        $this->actingAs($user)->patch(route('penggajian.update', $gaji), [
            'tunjangan' => 300000,
            'potongan' => 100000,
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12']));

        $gaji->refresh();
        $this->assertSame(4000000, $gaji->total);

        // Tandai Dibayar -> 1 transaksi keluar kategori Gaji dibuat lewat KasService
        $this->actingAs($user)->patch(route('penggajian.status', $gaji), [
            'status' => StatusGaji::Dibayar->value,
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12']));

        $gaji->refresh();
        $this->assertSame(StatusGaji::Dibayar, $gaji->status);
        $this->assertNotNull($gaji->transaksi_id);
        $this->assertDatabaseCount('transaksi', 1);

        $trx = Transaksi::query()->findOrFail($gaji->transaksi_id);
        $this->assertSame(JenisTransaksi::Keluar, $trx->jenis);
        $this->assertSame('Gaji', $trx->kategori);
        $this->assertSame(4000000, $trx->jumlah);
        $this->assertSame($karyawan->id, $trx->karyawan_id);

        // Tandai Dibayar lagi -> tidak membuat duplikat transaksi
        $this->actingAs($user)->patch(route('penggajian.status', $gaji), [
            'status' => StatusGaji::Dibayar->value,
        ]);
        $this->assertDatabaseCount('transaksi', 1);

        // Slip PDF per baris dapat diunduh
        $slipResponse = $this->actingAs($user)->get(route('penggajian.slip', $gaji));
        $slipResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $slipResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $slipResponse->getContent());

        // Kembalikan status ke Belum (Draft) -> transaksi kas dibatalkan
        $this->actingAs($user)->patch(route('penggajian.status', $gaji), [
            'status' => StatusGaji::Draft->value,
        ])->assertRedirect(route('penggajian.index', ['periode' => '2026-12']));

        $gaji->refresh();
        $this->assertSame(StatusGaji::Draft, $gaji->status);
        $this->assertNull($gaji->transaksi_id);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_potongan_cannot_exceed_pokok_plus_tunjangan(): void
    {
        $user = User::factory()->owner()->create();
        $karyawan = Karyawan::query()->create([
            'nama' => 'Dedi Kusnadi',
            'jabatan' => 'Gudang',
            'tgl_masuk' => '2022-07-01',
            'gaji_pokok' => 3000000,
            'status' => StatusKaryawan::Aktif,
        ]);

        $this->actingAs($user)->post(route('penggajian.generate'), ['periode' => '2026-12']);
        $gaji = Gaji::query()->where('karyawan_id', $karyawan->id)->firstOrFail();

        $response = $this->actingAs($user)->patch(route('penggajian.update', $gaji), [
            'tunjangan' => 100000,
            'potongan' => 3500000,
        ]);

        $response->assertSessionHasErrors('potongan');
        $this->assertSame(3000000, $gaji->fresh()->total);
    }
}
