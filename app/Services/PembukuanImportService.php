<?php

namespace App\Services;

use App\Enums\JenisTransaksi;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\Utang;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class PembukuanImportService
{
    /**
     * Impor sheet Buku Kas, Piutang, dan Utang dari berkas Excel pembukuan simulasi.
     *
     * @return array{
     *     dry_run: bool,
     *     sheets: array{
     *         buku_kas: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         piutang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         utang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *     },
     *     total_dibaca: int,
     *     total_diimpor: int,
     *     total_dilewati: int,
     * }
     */
    public function import(string $path, bool $dryRun = false): array
    {
        $resolvedPath = $this->resolveFilePath($path);
        $spreadsheet = $this->loadSpreadsheet($resolvedPath);

        foreach (['Buku Kas', 'Piutang', 'Utang'] as $requiredSheet) {
            if ($spreadsheet->getSheetByName($requiredSheet) === null) {
                throw new InvalidArgumentException("Sheet \"{$requiredSheet}\" tidak ditemukan di berkas Excel.");
            }
        }

        $parsedPiutang = $this->parsePiutangSheet($spreadsheet->getSheetByName('Piutang')->toArray(null, true, true, false));
        $parsedUtang = $this->parseUtangSheet($spreadsheet->getSheetByName('Utang')->toArray(null, true, true, false));
        $parsedKas = $this->parseBukuKasSheet($spreadsheet->getSheetByName('Buku Kas')->toArray(null, true, true, false));

        if ($dryRun) {
            return $this->summarizeDryRun($parsedKas, $parsedPiutang, $parsedUtang);
        }

        return DB::transaction(function () use ($parsedKas, $parsedPiutang, $parsedUtang): array {
            $piutangResult = $this->persistPiutang($parsedPiutang);
            $utangResult = $this->persistUtang($parsedUtang);
            $kasResult = $this->persistTransaksi(
                $parsedKas,
                $piutangResult['cicilan_ids'],
                $utangResult['pembayaran_ids'],
            );

            return $this->formatResult(
                dryRun: false,
                kas: $kasResult['stats'],
                piutang: $piutangResult['stats'],
                utang: $utangResult['stats'],
            );
        });
    }

    /**
     * Validasi dan selesaikan path berkas Excel.
     */
    private function resolveFilePath(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Path berkas Excel wajib diisi.');
        }

        $candidates = [$trimmed, base_path($trimmed)];
        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        throw new InvalidArgumentException("Berkas Excel tidak ditemukan atau tidak dapat dibaca: {$path}");
    }

    /**
     * Muat workbook Excel dalam mode baca-saja untuk efisiensi memori.
     */
    private function loadSpreadsheet(string $filePath): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        return $reader->load($filePath);
    }

    /**
     * Simulasikan hasil impor tanpa mengubah database.
     *
     * @param  array<int, array{tanggal: string, no_bukti: string, keterangan: string, jenis: JenisTransaksi, kategori: string, jumlah: int}>  $parsedKas
     * @param  array<int, array{tanggal: string, nama_pembeli: string, keterangan: ?string, piutang_baru: int, cicilan: int, no_bukti: string}>  $parsedPiutang
     * @param  array<int, array{tanggal: string, nama_pemasok: string, keterangan: ?string, utang_baru: int, pembayaran: int, no_bukti: string}>  $parsedUtang
     * @return array{
     *     dry_run: bool,
     *     sheets: array{
     *         buku_kas: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         piutang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         utang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *     },
     *     total_dibaca: int,
     *     total_diimpor: int,
     *     total_dilewati: int,
     * }
     */
    private function summarizeDryRun(array $parsedKas, array $parsedPiutang, array $parsedUtang): array
    {
        $existingTransaksi = $this->existingNoBuktiMap(Transaksi::class);
        $existingPiutang = $this->existingNoBuktiMap(Piutang::class);
        $existingUtang = $this->existingNoBuktiMap(Utang::class);

        $kasStats = $this->countNewVsDuplicate($parsedKas, $existingTransaksi);
        $piutangStats = $this->countNewVsDuplicate($parsedPiutang, $existingPiutang);
        $utangStats = $this->countNewVsDuplicate($parsedUtang, $existingUtang);

        return $this->formatResult(
            dryRun: true,
            kas: $kasStats,
            piutang: $piutangStats,
            utang: $utangStats,
        );
    }

    /**
     * Hitung baris baru dan duplikat berdasarkan no_bukti pada mode simulasi.
     *
     * @param  array<int, array{no_bukti: string}>  $rows
     * @param  array<string, true>  $existing
     * @return array{dibaca: int, diimpor: int, dilewati: int}
     */
    private function countNewVsDuplicate(array $rows, array $existing): array
    {
        $seen = $existing;
        $diimpor = 0;
        $dilewati = 0;

        foreach ($rows as $row) {
            $noBukti = $row['no_bukti'];
            if ($noBukti !== '' && isset($seen[$noBukti])) {
                $dilewati++;

                continue;
            }

            if ($noBukti !== '') {
                $seen[$noBukti] = true;
            }
            $diimpor++;
        }

        return [
            'dibaca' => count($rows),
            'diimpor' => $diimpor,
            'dilewati' => $dilewati,
        ];
    }

    /**
     * Simpan data Piutang ke tabel piutang tanpa memicu transaksi kas ganda.
     *
     * @param  array<int, array{tanggal: string, nama_pembeli: string, keterangan: ?string, piutang_baru: int, cicilan: int, no_bukti: string}>  $rows
     * @return array{stats: array{dibaca: int, diimpor: int, dilewati: int}, cicilan_ids: array<string, int>}
     */
    private function persistPiutang(array $rows): array
    {
        $existing = $this->existingNoBuktiMap(Piutang::class);
        $cicilanIds = Piutang::query()
            ->whereNotNull('no_bukti')
            ->where('cicilan', '>', 0)
            ->pluck('id', 'no_bukti')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $diimpor = 0;
        $dilewati = 0;
        $now = now();

        foreach ($rows as $row) {
            $noBukti = $row['no_bukti'];
            if ($noBukti !== '' && isset($existing[$noBukti])) {
                $dilewati++;

                continue;
            }

            $created = Piutang::query()->create([
                'tanggal' => $row['tanggal'],
                'nama_pembeli' => $row['nama_pembeli'],
                'keterangan' => $row['keterangan'],
                'piutang_baru' => $row['piutang_baru'],
                'cicilan' => $row['cicilan'],
                'no_bukti' => $noBukti !== '' ? $noBukti : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($noBukti !== '') {
                $existing[$noBukti] = true;
                if ($created->cicilan > 0) {
                    $cicilanIds[$noBukti] = $created->id;
                }
            }

            $diimpor++;
        }

        return [
            'stats' => [
                'dibaca' => count($rows),
                'diimpor' => $diimpor,
                'dilewati' => $dilewati,
            ],
            'cicilan_ids' => $cicilanIds,
        ];
    }

    /**
     * Simpan data Utang ke tabel utang tanpa memicu transaksi kas ganda.
     *
     * @param  array<int, array{tanggal: string, nama_pemasok: string, keterangan: ?string, utang_baru: int, pembayaran: int, no_bukti: string}>  $rows
     * @return array{stats: array{dibaca: int, diimpor: int, dilewati: int}, pembayaran_ids: array<string, int>}
     */
    private function persistUtang(array $rows): array
    {
        $existing = $this->existingNoBuktiMap(Utang::class);
        $pembayaranIds = Utang::query()
            ->whereNotNull('no_bukti')
            ->where('pembayaran', '>', 0)
            ->pluck('id', 'no_bukti')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $diimpor = 0;
        $dilewati = 0;
        $now = now();

        foreach ($rows as $row) {
            $noBukti = $row['no_bukti'];
            if ($noBukti !== '' && isset($existing[$noBukti])) {
                $dilewati++;

                continue;
            }

            $created = Utang::query()->create([
                'tanggal' => $row['tanggal'],
                'nama_pemasok' => $row['nama_pemasok'],
                'keterangan' => $row['keterangan'],
                'utang_baru' => $row['utang_baru'],
                'pembayaran' => $row['pembayaran'],
                'no_bukti' => $noBukti !== '' ? $noBukti : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($noBukti !== '') {
                $existing[$noBukti] = true;
                if ($created->pembayaran > 0) {
                    $pembayaranIds[$noBukti] = $created->id;
                }
            }

            $diimpor++;
        }

        return [
            'stats' => [
                'dibaca' => count($rows),
                'diimpor' => $diimpor,
                'dilewati' => $dilewati,
            ],
            'pembayaran_ids' => $pembayaranIds,
        ];
    }

    /**
     * Simpan data Buku Kas ke tabel transaksi secara langsung tanpa mutasi stok ganda.
     *
     * @param  array<int, array{tanggal: string, no_bukti: string, keterangan: string, jenis: JenisTransaksi, kategori: string, jumlah: int}>  $rows
     * @param  array<string, int>  $piutangCicilanIds
     * @param  array<string, int>  $utangPembayaranIds
     * @return array{stats: array{dibaca: int, diimpor: int, dilewati: int}}
     */
    private function persistTransaksi(array $rows, array $piutangCicilanIds, array $utangPembayaranIds): array
    {
        $existing = $this->existingNoBuktiMap(Transaksi::class);
        $diimpor = 0;
        $dilewati = 0;

        foreach ($rows as $row) {
            $noBukti = $row['no_bukti'];
            if ($noBukti !== '' && isset($existing[$noBukti])) {
                $dilewati++;

                continue;
            }

            Transaksi::query()->create([
                'tanggal' => $row['tanggal'],
                'no_bukti' => $noBukti,
                'keterangan' => $row['keterangan'],
                'jenis' => $row['jenis'],
                'kategori' => $row['kategori'],
                'jumlah' => $row['jumlah'],
                'barang_id' => null,
                'jumlah_barang' => null,
                'karyawan_id' => null,
                'piutang_id' => $piutangCicilanIds[$noBukti] ?? null,
                'utang_id' => $utangPembayaranIds[$noBukti] ?? null,
            ]);

            $existing[$noBukti] = true;
            $diimpor++;
        }

        return [
            'stats' => [
                'dibaca' => count($rows),
                'diimpor' => $diimpor,
                'dilewati' => $dilewati,
            ],
        ];
    }

    /**
     * Parse baris sheet Buku Kas menjadi struktur transaksi siap simpan.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     * @return array<int, array{tanggal: string, no_bukti: string, keterangan: string, jenis: JenisTransaksi, kategori: string, jumlah: int}>
     */
    private function parseBukuKasSheet(array $rawRows): array
    {
        $parsed = [];

        foreach (array_slice($rawRows, 1) as $row) {
            $tanggalRaw = $row[0] ?? null;
            $keterangan = trim((string) ($row[1] ?? ''));
            $kategoriRaw = trim((string) ($row[2] ?? ''));
            $masuk = $this->parseRupiahInt($row[3] ?? 0);
            $keluar = $this->parseRupiahInt($row[4] ?? 0);
            $saldo = $this->parseRupiahInt($row[5] ?? 0);
            $noBukti = trim((string) ($row[6] ?? ''));

            if ($this->isEmptyOrSummaryRow($tanggalRaw, $noBukti) || $noBukti === '') {
                continue;
            }

            $tanggal = $this->parseTanggal($tanggalRaw);
            $isSaldoAwal = Str::lower($kategoriRaw) === 'saldo awal'
                || ($masuk === 0 && $keluar === 0 && $saldo > 0 && str_starts_with($noBukti, 'SAL-'));

            if ($isSaldoAwal) {
                $jenis = JenisTransaksi::Masuk;
                $jumlah = $saldo > 0 ? $saldo : $masuk;
            } elseif ($masuk > 0) {
                $jenis = JenisTransaksi::Masuk;
                $jumlah = $masuk;
            } elseif ($keluar > 0) {
                $jenis = JenisTransaksi::Keluar;
                $jumlah = $keluar;
            } else {
                continue;
            }

            if ($jumlah <= 0) {
                continue;
            }

            $parsed[] = [
                'tanggal' => $tanggal,
                'no_bukti' => $noBukti,
                'keterangan' => $keterangan !== '' ? $keterangan : $noBukti,
                'jenis' => $jenis,
                'kategori' => $this->mapKategoriKas($kategoriRaw, $keterangan),
                'jumlah' => $jumlah,
            ];
        }

        return $parsed;
    }

    /**
     * Parse baris sheet Piutang menjadi struktur model Piutang.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     * @return array<int, array{tanggal: string, nama_pembeli: string, keterangan: ?string, piutang_baru: int, cicilan: int, no_bukti: string}>
     */
    private function parsePiutangSheet(array $rawRows): array
    {
        $parsed = [];

        foreach (array_slice($rawRows, 1) as $row) {
            $tanggalRaw = $row[0] ?? null;
            $namaPembeli = trim((string) ($row[1] ?? ''));
            $keterangan = trim((string) ($row[2] ?? ''));
            $piutangBaru = $this->parseRupiahInt($row[3] ?? 0);
            $cicilan = $this->parseRupiahInt($row[4] ?? 0);
            $noBukti = trim((string) ($row[6] ?? ''));

            if ($this->isEmptyOrSummaryRow($tanggalRaw, $noBukti) || $namaPembeli === '') {
                continue;
            }

            if ($piutangBaru === 0 && $cicilan === 0) {
                continue;
            }

            $parsed[] = [
                'tanggal' => $this->parseTanggal($tanggalRaw),
                'nama_pembeli' => $namaPembeli,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'piutang_baru' => $piutangBaru,
                'cicilan' => $cicilan,
                'no_bukti' => $noBukti,
            ];
        }

        return $parsed;
    }

    /**
     * Parse baris sheet Utang menjadi struktur model Utang.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     * @return array<int, array{tanggal: string, nama_pemasok: string, keterangan: ?string, utang_baru: int, pembayaran: int, no_bukti: string}>
     */
    private function parseUtangSheet(array $rawRows): array
    {
        $parsed = [];

        foreach (array_slice($rawRows, 1) as $row) {
            $tanggalRaw = $row[0] ?? null;
            $namaPemasok = trim((string) ($row[1] ?? ''));
            $keterangan = trim((string) ($row[2] ?? ''));
            $utangBaru = $this->parseRupiahInt($row[3] ?? 0);
            $pembayaran = $this->parseRupiahInt($row[4] ?? 0);
            $noBukti = trim((string) ($row[6] ?? ''));

            if ($this->isEmptyOrSummaryRow($tanggalRaw, $noBukti) || $namaPemasok === '') {
                continue;
            }

            if ($utangBaru === 0 && $pembayaran === 0) {
                continue;
            }

            $parsed[] = [
                'tanggal' => $this->parseTanggal($tanggalRaw),
                'nama_pemasok' => $namaPemasok,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'utang_baru' => $utangBaru,
                'pembayaran' => $pembayaran,
                'no_bukti' => $noBukti,
            ];
        }

        return $parsed;
    }

    /**
     * Deteksi baris kosong atau baris total di bagian akhir sheet.
     */
    private function isEmptyOrSummaryRow(mixed $tanggalRaw, string $noBukti): bool
    {
        return ($tanggalRaw === null || trim((string) $tanggalRaw) === '') && $noBukti === '';
    }

    /**
     * Petakan kategori dari Excel Buku Kas ke daftar kategori resmi KasService.
     */
    private function mapKategoriKas(string $kategoriRaw, string $keterangan): string
    {
        $normalized = Str::lower(trim($kategoriRaw));
        $ketLower = Str::lower($keterangan);

        if (in_array($kategoriRaw, KasService::KATEGORI, true)) {
            return $kategoriRaw;
        }

        return match ($normalized) {
            'penjualan tunai', 'penjualan' => 'Penjualan',
            'pembelian stok', 'pembayaran utang' => 'Pembelian stok',
            'cicilan pembeli', 'piutang' => 'Piutang',
            'beban operasional' => $this->mapBebanOperasional($ketLower),
            'saldo awal' => 'Lainnya',
            default => 'Lainnya',
        };
    }

    /**
     * Pecah beban operasional Excel ke kategori resmi Gaji, BBM, Bongkar muat, atau Operasional.
     */
    private function mapBebanOperasional(string $keteranganLower): string
    {
        if (Str::contains($keteranganLower, ['upah', 'gaji'])) {
            return 'Gaji';
        }

        if (Str::contains($keteranganLower, ['solar', 'bensin', 'bbm'])) {
            return 'BBM';
        }

        if (Str::contains($keteranganLower, 'bongkar muat')) {
            return 'Bongkar muat';
        }

        return 'Operasional';
    }

    /**
     * Konversi nilai tanggal Excel (serial number atau string) menjadi format Y-m-d.
     */
    private function parseTanggal(mixed $value): string
    {
        if (is_numeric($value)) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))
                ->format('Y-m-d');
        }

        $text = trim((string) $value);
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $text) === 1) {
            return CarbonImmutable::createFromFormat('d/m/Y', $text)->format('Y-m-d');
        }

        return CarbonImmutable::parse($text)->format('Y-m-d');
    }

    /**
     * Konversi nilai nominal dari sel Excel menjadi integer rupiah.
     */
    private function parseRupiahInt(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value) || is_float($value)) {
            return (int) round((float) $value);
        }

        $cleaned = preg_replace('/[^\d\-]/', '', (string) $value);

        return $cleaned !== null && $cleaned !== '' ? (int) $cleaned : 0;
    }

    /**
     * Ambil peta no_bukti yang sudah tersimpan di tabel target.
     *
     * @param  class-string<Transaksi|Piutang|Utang>  $modelClass
     * @return array<string, true>
     */
    private function existingNoBuktiMap(string $modelClass): array
    {
        $map = [];

        foreach ($modelClass::query()->whereNotNull('no_bukti')->pluck('no_bukti') as $noBukti) {
            $key = trim((string) $noBukti);
            if ($key !== '') {
                $map[$key] = true;
            }
        }

        return $map;
    }

    /**
     * Susun ringkasan terstandar per sheet dan total keseluruhan.
     *
     * @param  array{dibaca: int, diimpor: int, dilewati: int}  $kas
     * @param  array{dibaca: int, diimpor: int, dilewati: int}  $piutang
     * @param  array{dibaca: int, diimpor: int, dilewati: int}  $utang
     * @return array{
     *     dry_run: bool,
     *     sheets: array{
     *         buku_kas: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         piutang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *         utang: array{label: string, dibaca: int, diimpor: int, dilewati: int},
     *     },
     *     total_dibaca: int,
     *     total_diimpor: int,
     *     total_dilewati: int,
     * }
     */
    private function formatResult(bool $dryRun, array $kas, array $piutang, array $utang): array
    {
        return [
            'dry_run' => $dryRun,
            'sheets' => [
                'buku_kas' => ['label' => 'Buku Kas -> transaksi', ...$kas],
                'piutang' => ['label' => 'Piutang -> piutang', ...$piutang],
                'utang' => ['label' => 'Utang -> utang', ...$utang],
            ],
            'total_dibaca' => $kas['dibaca'] + $piutang['dibaca'] + $utang['dibaca'],
            'total_diimpor' => $kas['diimpor'] + $piutang['diimpor'] + $utang['diimpor'],
            'total_dilewati' => $kas['dilewati'] + $piutang['dilewati'] + $utang['dilewati'],
        ];
    }
}
