<?php

namespace Tests\Feature;

use App\Enums\JenisTransaksi;
use App\Enums\StatusGaji;
use App\Enums\StatusKaryawan;
use App\Enums\StatusKonten;
use App\Models\Barang;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\KontenMedsos;
use App\Models\MutasiStok;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Utang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportAndSheetsSyncTest extends TestCase
{
    use RefreshDatabase;

    private string $tempExcelPath = '';

    protected function tearDown(): void
    {
        if ($this->tempExcelPath !== '' && is_file($this->tempExcelPath)) {
            @unlink($this->tempExcelPath);
        }

        parent::tearDown();
    }

    public function test_import_pembukuan_dry_run_shows_summary_without_writing_database(): void
    {
        $path = $this->createSimulationWorkbook();

        $this->artisan('import:pembukuan', [
            'path' => $path,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('SIMULASI')
            ->expectsOutputToContain('Buku Kas -> transaksi')
            ->expectsOutputToContain('Piutang -> piutang')
            ->expectsOutputToContain('Utang -> utang')
            ->expectsOutputToContain('Simulasi impor selesai tanpa mengubah database.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('piutang', 0);
        $this->assertDatabaseCount('utang', 0);
        $this->assertDatabaseCount('mutasi_stok', 0);
    }

    public function test_import_pembukuan_imports_once_prevents_duplicates_and_triggers_no_stock_or_double_cash_mutations(): void
    {
        $path = $this->createSimulationWorkbook();

        $barang = Barang::query()->create([
            'kode' => 'MT-HBL-01',
            'nama' => 'Hebel 10 cm',
            'satuan' => 'm3',
            'stok' => 50,
            'stok_min' => 10,
            'harga_beli' => 690000,
            'harga_jual' => 850000,
        ]);

        // Pre-existing TRX-0001 must not be duplicated or overwritten.
        Transaksi::query()->create([
            'tanggal' => '2026-12-01',
            'no_bukti' => 'TRX-0001',
            'keterangan' => 'Transaksi awal existing',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Penjualan',
            'jumlah' => 1000000,
        ]);

        // First import:
        // Buku Kas has 6 rows (SAL-001, TRX-0001 [dup], TRX-0002, TRX-0005, TRX-0010, TRX-0039) -> 5 inserted, 1 skipped
        // Piutang has 2 rows (TRX-0007, TRX-0010) -> 2 inserted
        // Utang has 2 rows (TRX-0005, TRX-0039) -> 2 inserted
        $this->artisan('import:pembukuan', ['path' => $path])
            ->expectsOutputToContain('Impor selesai: 9 baris ditambahkan, 1 baris duplikat dilewati.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transaksi', 6);
        $this->assertDatabaseCount('piutang', 2);
        $this->assertDatabaseCount('utang', 2);
        $this->assertSame(0, MutasiStok::query()->count());
        $this->assertSame(50.0, (float) $barang->fresh()->stok);

        // Existing TRX-0001 remained untouched
        $this->assertDatabaseHas('transaksi', [
            'no_bukti' => 'TRX-0001',
            'keterangan' => 'Transaksi awal existing',
            'jumlah' => 1000000,
        ]);

        // Saldo awal SAL-001 imported with Rp 45.000.000
        $this->assertDatabaseHas('transaksi', [
            'no_bukti' => 'SAL-001',
            'jenis' => JenisTransaksi::Masuk->value,
            'jumlah' => 45000000,
        ]);

        // Cicilan piutang (TRX-0010) and pembayaran utang (TRX-0039) linked without creating extra transaksi rows
        $piutangCicilan = Piutang::query()->where('no_bukti', 'TRX-0010')->firstOrFail();
        $trxCicilan = Transaksi::query()->where('no_bukti', 'TRX-0010')->firstOrFail();
        $this->assertSame($piutangCicilan->id, $trxCicilan->piutang_id);
        $this->assertSame('Piutang', $trxCicilan->kategori);

        $utangBayar = Utang::query()->where('no_bukti', 'TRX-0039')->firstOrFail();
        $trxBayar = Transaksi::query()->where('no_bukti', 'TRX-0039')->firstOrFail();
        $this->assertSame($utangBayar->id, $trxBayar->utang_id);

        // Operational expense mapped to BBM
        $this->assertDatabaseHas('transaksi', [
            'no_bukti' => 'TRX-0002',
            'kategori' => 'BBM',
            'jenis' => JenisTransaksi::Keluar->value,
            'jumlah' => 500000,
        ]);

        // Second import: 0 rows added, all 10 skipped as duplicates
        $this->artisan('import:pembukuan', ['path' => $path])
            ->expectsOutputToContain('Impor selesai: 0 baris ditambahkan, 10 baris duplikat dilewati.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transaksi', 6);
        $this->assertDatabaseCount('piutang', 2);
        $this->assertDatabaseCount('utang', 2);
    }

    public function test_import_pembukuan_fails_when_file_does_not_exist(): void
    {
        $this->artisan('import:pembukuan', ['path' => 'tidak-ada-file.xlsx'])
            ->expectsOutputToContain('Impor gagal:')
            ->assertFailed();
    }

    public function test_sheets_sync_command_is_inactive_when_env_credentials_are_not_set(): void
    {
        Config::set('services.google_sheets.spreadsheet_id', null);
        Config::set('services.google_sheets.credentials', null);

        Http::fake();

        $this->artisan('sheets:sync')
            ->expectsOutputToContain('Sinkronisasi Google Sheets belum aktif.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_sheets_sync_command_and_owner_button_sync_one_tab_per_feature(): void
    {
        $privateKey = $this->generateTestRsaPrivateKey();
        $credentialsJson = json_encode([
            'client_email' => 'pd-ugin-sync@example-project.iam.gserviceaccount.com',
            'private_key' => $privateKey,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], JSON_THROW_ON_ERROR);

        Config::set('services.google_sheets.spreadsheet_id', 'spreadsheet-test-123');
        Config::set('services.google_sheets.credentials', $credentialsJson);

        // Seed minimal data across all 7 features
        $barang = Barang::query()->create([
            'kode' => 'KY-01',
            'nama' => 'Kayu Meranti',
            'satuan' => 'batang',
            'stok' => 12,
            'stok_min' => 5,
            'harga_beli' => 150000,
            'harga_jual' => 185000,
        ]);
        $karyawan = Karyawan::query()->create([
            'nama' => 'Asep Sunandar',
            'jabatan' => 'Supir',
            'telepon' => '08123456789',
            'tgl_masuk' => '2025-01-10',
            'gaji_pokok' => 3000000,
            'status' => StatusKaryawan::Aktif,
        ]);
        $transaksi = Transaksi::query()->create([
            'tanggal' => '2026-12-08',
            'no_bukti' => 'TRX-9001',
            'keterangan' => 'Penjualan kayu',
            'jenis' => JenisTransaksi::Masuk,
            'kategori' => 'Penjualan',
            'jumlah' => 1850000,
            'barang_id' => $barang->id,
            'jumlah_barang' => 10,
            'karyawan_id' => $karyawan->id,
        ]);
        Gaji::query()->create([
            'karyawan_id' => $karyawan->id,
            'periode' => '2026-12',
            'pokok' => 3000000,
            'tunjangan' => 250000,
            'potongan' => 0,
            'total' => 3250000,
            'status' => StatusGaji::Dibayar,
            'transaksi_id' => $transaksi->id,
        ]);
        Piutang::query()->create([
            'tanggal' => '2026-12-08',
            'nama_pembeli' => 'Ibu Siti',
            'keterangan' => 'Pembelian kredit',
            'piutang_baru' => 2000000,
            'cicilan' => 0,
            'no_bukti' => 'PIU-0001',
        ]);
        Utang::query()->create([
            'tanggal' => '2026-12-08',
            'nama_pemasok' => 'Pemasok Utama',
            'keterangan' => 'Stok hebel',
            'utang_baru' => 5000000,
            'pembayaran' => 0,
            'no_bukti' => 'UTG-0001',
        ]);
        KontenMedsos::query()->create([
            'tanggal' => '2026-12-08',
            'platform' => 'Instagram',
            'judul' => 'Promo Akhir Tahun',
            'status' => StatusKonten::Terbit,
            'jangkauan' => 1200,
            'link' => 'https://instagram.com/p/test',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            'https://sheets.googleapis.com/v4/spreadsheets/spreadsheet-test-123?fields=sheets.properties.title' => Http::response([
                'sheets' => [
                    ['properties' => ['title' => 'Transaksi']],
                ],
            ], 200),
            'https://sheets.googleapis.com/v4/spreadsheets/spreadsheet-test-123:batchUpdate' => Http::response([], 200),
            'https://sheets.googleapis.com/v4/spreadsheets/spreadsheet-test-123/values/*' => Http::response([], 200),
        ]);

        $this->artisan('sheets:sync')
            ->expectsOutputToContain('Sinkronisasi ke Google Sheets selesai (7 baris pada spreadsheet-test-123).')
            ->assertSuccessful();

        Http::assertSent(function (HttpClientRequest $request): bool {
            return str_ends_with($request->url(), ':batchUpdate')
                && count($request->data()['requests'] ?? []) === 6;
        });

        foreach (['Transaksi', 'Stok', 'Karyawan', 'Penggajian', 'Piutang', 'Utang', 'Media Sosial'] as $tab) {
            Http::assertSent(function (HttpClientRequest $request) use ($tab): bool {
                return $request->method() === 'PUT'
                    && str_contains(urldecode($request->url()), "'{$tab}'!A1")
                    && count($request->data()['values'] ?? []) === 2;
            });
        }

        // Only owner can see and trigger the Sinkronkan button on Pembukuan
        $staf = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($staf)->post(route('pembukuan.sinkronkan'))->assertForbidden();
        $this->actingAs($admin)->post(route('pembukuan.sinkronkan'))->assertForbidden();

        $adminPage = $this->actingAs($admin)->get(route('pembukuan.index'));
        $adminPage->assertOk();
        $adminPage->assertDontSee(route('pembukuan.sinkronkan'), false);

        $ownerPage = $this->actingAs($owner)->get(route('pembukuan.index'));
        $ownerPage->assertOk();
        $ownerPage->assertSee('Sinkronkan');
        $ownerPage->assertSee(route('pembukuan.sinkronkan'), false);

        $syncResponse = $this->actingAs($owner)->post(route('pembukuan.sinkronkan'), [
            'periode' => '2026-12',
        ]);

        $syncResponse->assertRedirect(route('pembukuan.index', ['periode' => '2026-12']));
        $syncResponse->assertSessionHas('status', 'Sinkronisasi ke Google Sheets berhasil: 7 baris disinkronkan ke 7 tab.');
    }

    private function createSimulationWorkbook(): string
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Buku Kas
        $kas = $spreadsheet->getActiveSheet();
        $kas->setTitle('Buku Kas');
        $kas->fromArray([
            ['Tanggal', 'Keterangan', 'Kategori', 'Uang Masuk (Rp)', 'Uang Keluar (Rp)', 'Saldo Kas (Rp)', 'No. Bukti'],
            [ExcelDate::PHPToExcel('2026-07-31'), 'Saldo awal kas', 'Saldo awal', 0, 0, 45000000, 'SAL-001'],
            [ExcelDate::PHPToExcel('2026-08-01'), 'Penjualan hebel - Toko Sumber', 'Penjualan tunai', 5533500, 0, 50533500, 'TRX-0001'],
            [ExcelDate::PHPToExcel('2026-08-02'), 'Pembelian solar/bensin', 'Beban operasional', 0, 500000, 50033500, 'TRX-0002'],
            [ExcelDate::PHPToExcel('2026-08-04'), 'Pembelian stok hebel - Pemasok Hebel', 'Pembelian stok', 0, 50401050, 13003450, 'TRX-0005'],
            [ExcelDate::PHPToExcel('2026-08-07'), 'Cicilan dari Ibu Siti', 'Cicilan pembeli', 2000000, 0, 15003450, 'TRX-0010'],
            [ExcelDate::PHPToExcel('2026-08-26'), 'Pembayaran utang - Pemasok Hebel', 'Pembayaran utang', 0, 18000000, 77953450, 'TRX-0039'],
            [null, null, null, 7533500, 68901050, null, null],
        ]);

        // Sheet 2: Piutang
        $piutang = $spreadsheet->createSheet();
        $piutang->setTitle('Piutang');
        $piutang->fromArray([
            ['Tanggal', 'Nama Pembeli', 'Keterangan', 'Piutang Baru (Rp)', 'Cicilan Diterima (Rp)', 'Sisa Piutang Pembeli (Rp)', 'No. Bukti'],
            [ExcelDate::PHPToExcel('2026-08-05'), 'Ibu Siti', 'Penjualan hebel - Ibu Siti', 3147200, 0, 3147200, 'TRX-0007'],
            [ExcelDate::PHPToExcel('2026-08-07'), 'Ibu Siti', 'Cicilan dari Ibu Siti', 0, 2000000, 1147200, 'TRX-0010'],
            [null, null, null, 3147200, 2000000, null, null],
        ]);

        // Sheet 3: Utang
        $utang = $spreadsheet->createSheet();
        $utang->setTitle('Utang');
        $utang->fromArray([
            ['Tanggal', 'Nama Pemasok', 'Keterangan', 'Utang Baru (Rp)', 'Pembayaran Utang (Rp)', 'Sisa Utang Pemasok (Rp)', 'No. Bukti'],
            [ExcelDate::PHPToExcel('2026-08-04'), 'Pemasok Hebel', 'Pembelian stok hebel', 21600450, 0, 21600450, 'TRX-0005'],
            [ExcelDate::PHPToExcel('2026-08-26'), 'Pemasok Hebel', 'Pembayaran utang', 0, 18000000, 3600450, 'TRX-0039'],
            [null, null, null, 21600450, 18000000, null, null],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'ugin_import_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $this->tempExcelPath = $path;

        return $path;
    }

    private function generateTestRsaPrivateKey(): string
    {
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $resource = @openssl_pkey_new($options);
        $tempConfig = null;

        if ($resource === false) {
            $tempConfig = tempnam(sys_get_temp_dir(), 'openssl_cfg_');
            if ($tempConfig !== false) {
                file_put_contents($tempConfig, "[req]\ndistinguished_name=dn\n[dn]\n");
                $options['config'] = $tempConfig;
                $resource = openssl_pkey_new($options);
            }
        }

        try {
            if ($resource === false) {
                $this->fail('OpenSSL tidak dapat membuat kunci uji RSA.');
            }

            $privateKey = '';
            openssl_pkey_export($resource, $privateKey, null, $options);

            return $privateKey;
        } finally {
            if (is_string($tempConfig) && is_file($tempConfig)) {
                @unlink($tempConfig);
            }
        }
    }
}
