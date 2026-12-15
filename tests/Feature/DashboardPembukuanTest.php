<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Models\Barang;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Utang;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DashboardPembukuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_dashboard_or_pembukuan_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('pembukuan.index'))->assertRedirect(route('login'));
        $this->get(route('pembukuan.ekspor-excel'))->assertRedirect(route('login'));
        $this->get(route('pembukuan.ekspor-pdf'))->assertRedirect(route('login'));
    }

    public function test_dashboard_metrics_match_manual_calculations_without_n_plus_one(): void
    {
        $this->travelTo(CarbonImmutable::create(2026, 12, 8, 10, 0, 0));

        $user = User::factory()->owner()->create();

        // Barang: nilai stok = (10 * 100000) + (2 * 250000) + (5 * 80000) = 1.900.000
        // Stok menipis: Meranti (2 <= 5) dan Tripleks (5 <= 5)
        Barang::query()->create([
            'kode' => 'BRG-01',
            'nama' => 'Kayu Jati',
            'satuan' => 'batang',
            'stok' => 10,
            'stok_min' => 3,
            'harga_beli' => 100000,
            'harga_jual' => 150000,
        ]);
        Barang::query()->create([
            'kode' => 'BRG-02',
            'nama' => 'Kayu Meranti',
            'satuan' => 'batang',
            'stok' => 2,
            'stok_min' => 5,
            'harga_beli' => 250000,
            'harga_jual' => 320000,
        ]);
        Barang::query()->create([
            'kode' => 'BRG-03',
            'nama' => 'Tripleks 9mm',
            'satuan' => 'lembar',
            'stok' => 5,
            'stok_min' => 5,
            'harga_beli' => 80000,
            'harga_jual' => 110000,
        ]);

        // Karyawan: 2 aktif, 1 nonaktif; Gaji bulan ini (2026-12): 3.200.000 + 2.800.000 = 6.000.000
        $karyawan1 = Karyawan::query()->create([
            'nama' => 'Asep',
            'jabatan' => 'Tukang Kayu',
            'telepon' => '0811111111',
            'tgl_masuk' => '2024-01-10',
            'gaji_pokok' => 3000000,
            'status' => StatusKaryawan::Aktif,
        ]);
        $karyawan2 = Karyawan::query()->create([
            'nama' => 'Dedi',
            'jabatan' => 'Sopir',
            'telepon' => '0822222222',
            'tgl_masuk' => '2024-03-15',
            'gaji_pokok' => 2800000,
            'status' => StatusKaryawan::Aktif,
        ]);
        Karyawan::query()->create([
            'nama' => 'Ujang',
            'jabatan' => 'Gudang',
            'telepon' => '0833333333',
            'tgl_masuk' => '2023-06-01',
            'gaji_pokok' => 2500000,
            'status' => StatusKaryawan::Nonaktif,
        ]);

        Gaji::query()->create([
            'karyawan_id' => $karyawan1->id,
            'periode' => '2026-12',
            'pokok' => 3000000,
            'tunjangan' => 200000,
            'potongan' => 0,
            'total' => 3200000,
            'status' => StatusGaji::Dibayar,
        ]);
        Gaji::query()->create([
            'karyawan_id' => $karyawan2->id,
            'periode' => '2026-12',
            'pokok' => 2800000,
            'tunjangan' => 0,
            'potongan' => 0,
            'total' => 2800000,
            'status' => StatusGaji::Draft,
        ]);
        // Gaji bulan sebelumnya tidak masuk hitungan gaji bulan ini
        Gaji::query()->create([
            'karyawan_id' => $karyawan1->id,
            'periode' => '2026-11',
            'pokok' => 3000000,
            'tunjangan' => 0,
            'potongan' => 0,
            'total' => 3000000,
            'status' => StatusGaji::Dibayar,
        ]);

        // Piutang: 5.000.000 - 1.500.000 = 3.500.000
        Piutang::query()->create([
            'tanggal' => '2026-12-01',
            'nama_pembeli' => 'Pak Hendra',
            'keterangan' => 'Faktur kayu',
            'piutang_baru' => 5000000,
            'cicilan' => 0,
            'no_bukti' => 'PIU-0001',
        ]);
        Piutang::query()->create([
            'tanggal' => '2026-12-05',
            'nama_pembeli' => 'Pak Hendra',
            'keterangan' => 'Cicilan 1',
            'piutang_baru' => 0,
            'cicilan' => 1500000,
            'no_bukti' => 'TRX-0004',
        ]);

        // Utang: 4.000.000 - 1.250.000 = 2.750.000
        Utang::query()->create([
            'tanggal' => '2026-12-02',
            'nama_pemasok' => 'CV Rimba Garut',
            'keterangan' => 'Kayu jati',
            'utang_baru' => 4000000,
            'pembayaran' => 0,
            'no_bukti' => 'UTG-0001',
        ]);
        Utang::query()->create([
            'tanggal' => '2026-12-06',
            'nama_pemasok' => 'CV Rimba Garut',
            'keterangan' => 'Bayar sebagian',
            'utang_baru' => 0,
            'pembayaran' => 1250000,
            'no_bukti' => 'TRX-0005',
        ]);

        // Transaksi lintas bulan (6 bulan terakhir: 2026-10, 2026-11, 2026-12)
        // Total masuk = 2.000.000 + 3.000.000 + 4.500.000 + 1.500.000 = 11.000.000
        // Total keluar = 800.000 + 1.200.000 + 500.000 + 1.250.000 = 3.750.000
        // Saldo kas = 7.250.000
        $trxSeed = [
            ['2026-10-15', 'TRX-0001', 'Penjualan Okt', JenisTransaksi::Masuk, 'Penjualan', 2000000],
            ['2026-10-20', 'TRX-0002', 'BBM Okt', JenisTransaksi::Keluar, 'BBM', 800000],
            ['2026-11-10', 'TRX-0003', 'Penjualan Nov', JenisTransaksi::Masuk, 'Penjualan', 3000000],
            ['2026-12-03', 'TRX-0004', 'Cicilan Pak Hendra', JenisTransaksi::Masuk, 'Piutang', 1500000],
            ['2026-12-04', 'TRX-0005', 'Bayar CV Rimba', JenisTransaksi::Keluar, 'Pembelian stok', 1250000],
            ['2026-12-05', 'TRX-0006', 'Penjualan Des', JenisTransaksi::Masuk, 'Penjualan', 4500000],
            ['2026-12-06', 'TRX-0007', 'Listrik Workshop', JenisTransaksi::Keluar, 'Operasional', 1200000],
            ['2026-12-07', 'TRX-0008', 'Bongkar Muat', JenisTransaksi::Keluar, 'Bongkar muat', 500000],
        ];

        foreach ($trxSeed as [$tanggal, $noBukti, $ket, $jenis, $kategori, $jumlah]) {
            Transaksi::query()->create([
                'tanggal' => $tanggal,
                'no_bukti' => $noBukti,
                'keterangan' => $ket,
                'jenis' => $jenis,
                'kategori' => $kategori,
                'jumlah' => $jumlah,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($user)->get(route('dashboard'));
        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(12, $queryCount, 'Dashboard query count must remain aggregated and free of N+1.');

        $this->assertSame(11000000, $response->viewData('total_masuk'));
        $this->assertSame(3750000, $response->viewData('total_keluar'));
        $this->assertSame(7250000, $response->viewData('saldo_kas'));
        $this->assertSame(6000000, $response->viewData('masuk_bulan_ini'));
        $this->assertSame(2950000, $response->viewData('keluar_bulan_ini'));
        $this->assertSame(1900000, $response->viewData('nilai_stok'));
        $this->assertSame(2, $response->viewData('karyawan_aktif'));
        $this->assertSame(6000000, $response->viewData('gaji_bulan_ini'));
        $this->assertSame(3500000, $response->viewData('total_piutang'));
        $this->assertSame(2750000, $response->viewData('total_utang'));

        $stokMenipis = $response->viewData('daftar_stok_menipis');
        $this->assertSame(['BRG-02', 'BRG-03'], $stokMenipis->pluck('kode')->all());

        $transaksiTerakhir = $response->viewData('transaksi_terakhir');
        $this->assertCount(5, $transaksiTerakhir);
        $this->assertSame(['TRX-0008', 'TRX-0007', 'TRX-0006', 'TRX-0005', 'TRX-0004'], $transaksiTerakhir->pluck('no_bukti')->all());

        $grafik = collect($response->viewData('grafik_bulanan')['items'])->keyBy('periode');
        $this->assertCount(6, $grafik);
        $this->assertSame(2000000, $grafik['2026-10']['masuk']);
        $this->assertSame(800000, $grafik['2026-10']['keluar']);
        $this->assertSame(3000000, $grafik['2026-11']['masuk']);
        $this->assertSame(6000000, $grafik['2026-12']['masuk']);
        $this->assertSame(2950000, $grafik['2026-12']['keluar']);

        $response->assertSee('Rp 11.000.000');
        $response->assertSee('Rp 3.750.000');
        $response->assertSee('Rp 7.250.000');
        $response->assertSee('Rp 1.900.000');
        $response->assertSee('Rp 6.000.000');
        $response->assertSee('Rp 3.500.000');
        $response->assertSee('Rp 2.750.000');
        $response->assertSee('Kayu Meranti');
    }

    public function test_pembukuan_buku_kas_running_balance_and_laba_rugi_and_exports(): void
    {
        $this->travelTo(CarbonImmutable::create(2026, 12, 8, 10, 0, 0));

        $user = User::factory()->owner()->create();

        // Transaksi bulan sebelumnya (November 2026): Masuk 2.500.000, Keluar 500.000 => Saldo Awal Des = 2.000.000
        Transaksi::query()->create([
            'tanggal' => '2026-11-12',
            'no_bukti' => 'TRX-0001',
            'keterangan' => 'Penjualan Nov',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Penjualan',
            'jumlah' => 2500000,
        ]);
        Transaksi::query()->create([
            'tanggal' => '2026-11-20',
            'no_bukti' => 'TRX-0002',
            'keterangan' => 'BBM Nov',
            'jenis' => JenisTransaksi::Keluar,
            'kategori' => 'BBM',
            'jumlah' => 500000,
        ]);

        // Transaksi Desember 2026:
        // Penjualan = 5.000.000 + 1.500.000 = 6.500.000
        // Pembelian stok = 2.200.000
        // Beban: Gaji 1.200.000, BBM 300.000, Operasional 400.000 => Total Beban = 1.900.000
        // Penerimaan Piutang = 750.000 (masuk kas, bukan pendapatan penjualan)
        // Laba Kotor = 6.500.000 - 2.200.000 = 4.300.000
        // Laba Bersih = 4.300.000 - 1.900.000 = 2.400.000
        // Saldo Berjalan:
        //   Saldo Awal: 2.000.000
        //   TRX-0003 (+5.000.000): 7.000.000
        //   TRX-0004 (-2.200.000): 4.800.000
        //   TRX-0005 (-1.200.000): 3.600.000
        //   TRX-0006 (-300.000):   3.300.000
        //   TRX-0007 (+1.500.000): 4.800.000
        //   TRX-0008 (-400.000):   4.400.000
        //   TRX-0009 (+750.000):   5.150.000 (Saldo Akhir)
        $desember = [
            ['2026-12-01', 'TRX-0003', 'Penjualan Kayu Jati', JenisTransaksi::Masuk, 'Penjualan', 5000000],
            ['2026-12-02', 'TRX-0004', 'Beli Stok Meranti', JenisTransaksi::Keluar, 'Pembelian stok', 2200000],
            ['2026-12-03', 'TRX-0005', 'Gaji Karyawan', JenisTransaksi::Keluar, 'Gaji', 1200000],
            ['2026-12-04', 'TRX-0006', 'BBM Armada', JenisTransaksi::Keluar, 'BBM', 300000],
            ['2026-12-05', 'TRX-0007', 'Penjualan Meja', JenisTransaksi::Masuk, 'Penjualan', 1500000],
            ['2026-12-06', 'TRX-0008', 'Listrik Toko', JenisTransaksi::Keluar, 'Operasional', 400000],
            ['2026-12-07', 'TRX-0009', 'Cicilan Piutang', JenisTransaksi::Masuk, 'Piutang', 750000],
        ];

        foreach ($desember as [$tanggal, $noBukti, $ket, $jenis, $kategori, $jumlah]) {
            Transaksi::query()->create([
                'tanggal' => $tanggal,
                'no_bukti' => $noBukti,
                'keterangan' => $ket,
                'jenis' => $jenis,
                'kategori' => $kategori,
                'jumlah' => $jumlah,
            ]);
        }

        $page = $this->actingAs($user)->get(route('pembukuan.index', ['periode' => '2026-12']));
        $page->assertOk();
        $page->assertDontSee('&amp;amp;', false);
        $page->assertSee('Desember 2026');
        $page->assertSee('Rp 2.000.000');
        $page->assertSee('Rp 5.150.000');
        $page->assertSee('Rp 6.500.000');
        $page->assertSee('Rp 2.400.000');

        $bukuKas = $page->viewData('buku_kas');
        $this->assertSame(2000000, $bukuKas['saldo_awal']);
        $this->assertSame(7250000, $bukuKas['total_masuk']);
        $this->assertSame(4100000, $bukuKas['total_keluar']);
        $this->assertSame(5150000, $bukuKas['saldo_akhir']);
        $this->assertSame(
            [7000000, 4800000, 3600000, 3300000, 4800000, 4400000, 5150000],
            $bukuKas['entries']->map(fn (Transaksi $entry): int => (int) $entry->getAttribute('saldo_berjalan'))->all()
        );

        $labaRugi = $page->viewData('laba_rugi');
        $this->assertSame(6500000, $labaRugi['penjualan']);
        $this->assertSame(2200000, $labaRugi['pembelian_stok']);
        $this->assertSame(4300000, $labaRugi['laba_kotor']);
        $this->assertSame(1900000, $labaRugi['total_beban']);
        $this->assertSame(2400000, $labaRugi['laba_bersih']);
        $this->assertSame(750000, $labaRugi['penerimaan_piutang']);

        // Uji validasi format periode salah
        $this->actingAs($user)
            ->from(route('pembukuan.index'))
            ->get(route('pembukuan.index', ['periode' => '2026/12']))
            ->assertSessionHasErrors(['periode']);

        // Uji ekspor Excel (.xlsx valid & isi sheet terbaca PhpSpreadsheet)
        $excelResponse = $this->actingAs($user)->get(route('pembukuan.ekspor-excel', ['periode' => '2026-12']));
        $excelResponse->assertOk();
        $excelResponse->assertDownload('pembukuan-pd-ugin-2026-12.xlsx');

        $xlsxFile = $excelResponse->getFile();
        $spreadsheet = IOFactory::load($xlsxFile->getPathname());
        $this->assertSame(['Buku Kas', 'Laba Rugi'], $spreadsheet->getSheetNames());

        $bukuKasSheet = $spreadsheet->getSheetByName('Buku Kas');
        $this->assertNotNull($bukuKasSheet);
        $this->assertSame(2000000, (int) $bukuKasSheet->getCell('G2')->getValue());
        $this->assertSame(5150000, (int) $bukuKasSheet->getCell('G9')->getValue());

        $labaRugiSheet = $spreadsheet->getSheetByName('Laba Rugi');
        $this->assertNotNull($labaRugiSheet);
        $this->assertSame('Penjualan', $labaRugiSheet->getCell('A2')->getValue());
        $this->assertSame(6500000, (int) $labaRugiSheet->getCell('B2')->getValue());
        $this->assertSame('Laba Bersih', $labaRugiSheet->getCell('A11')->getValue());
        $this->assertSame(2400000, (int) $labaRugiSheet->getCell('B11')->getValue());

        // Uji ekspor PDF
        $pdfResponse = $this->actingAs($user)->get(route('pembukuan.ekspor-pdf', ['periode' => '2026-12']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }
}
