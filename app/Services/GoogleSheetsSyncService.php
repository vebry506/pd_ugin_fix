<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Gaji;
use App\Models\Karyawan;
use App\Models\KontenMedsos;
use App\Models\Piutang;
use App\Models\Transaksi;
use App\Models\Utang;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSheetsSyncService
{
    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const string SHEETS_API_BASE = 'https://sheets.googleapis.com/v4/spreadsheets';

    private const string SHEETS_SCOPE = 'https://www.googleapis.com/auth/spreadsheets';

    /**
     * Periksa apakah ID spreadsheet dan kredensial service account sudah diisi dan valid.
     */
    public function isConfigured(): bool
    {
        $spreadsheetId = trim((string) config('services.google_sheets.spreadsheet_id', ''));
        if ($spreadsheetId === '') {
            return false;
        }

        return $this->loadCredentials() !== null;
    }

    /**
     * Sinkronkan seluruh data fitur dari database ke Google Sheets (satu tab per fitur).
     *
     * @return array{spreadsheet_id: string, tabs: array<string, int>, total_rows: int}
     */
    public function sync(): array
    {
        $spreadsheetId = trim((string) config('services.google_sheets.spreadsheet_id', ''));
        $credentials = $this->loadCredentials();

        if ($spreadsheetId === '' || $credentials === null) {
            throw new RuntimeException('Sinkronisasi Google Sheets belum aktif. Pastikan GOOGLE_SHEETS_SPREADSHEET_ID dan GOOGLE_SHEETS_CREDENTIALS telah diisi dengan benar.');
        }

        $accessToken = $this->fetchAccessToken($credentials);
        $http = $this->sheetsClient($accessToken);

        $tabs = $this->buildTabsPayload();
        $this->ensureTabsExist($http, $spreadsheetId, array_keys($tabs));

        $syncedCounts = [];
        $totalRows = 0;

        foreach ($tabs as $tabName => $rows) {
            $encodedTitle = rawurlencode("'{$tabName}'!A:Z");
            $clearResponse = $http->post(self::SHEETS_API_BASE."/{$spreadsheetId}/values/{$encodedTitle}:clear");

            if (! $clearResponse->successful()) {
                throw new RuntimeException("Gagal mengosongkan tab \"{$tabName}\" di Google Sheets (HTTP {$clearResponse->status()}).");
            }

            $writeRange = rawurlencode("'{$tabName}'!A1");
            $updateResponse = $http->put(
                self::SHEETS_API_BASE."/{$spreadsheetId}/values/{$writeRange}?valueInputOption=USER_ENTERED",
                [
                    'range' => "'{$tabName}'!A1",
                    'majorDimension' => 'ROWS',
                    'values' => $rows,
                ]
            );

            if (! $updateResponse->successful()) {
                throw new RuntimeException("Gagal menulis data ke tab \"{$tabName}\" di Google Sheets (HTTP {$updateResponse->status()}).");
            }

            $dataCount = max(0, count($rows) - 1);
            $syncedCounts[$tabName] = $dataCount;
            $totalRows += $dataCount;
        }

        return [
            'spreadsheet_id' => $spreadsheetId,
            'tabs' => $syncedCounts,
            'total_rows' => $totalRows,
        ];
    }

    /**
     * Susun data satu tab per fitur aplikasi dari database.
     *
     * @return array<string, array<int, array<int, string|int|float>>>
     */
    public function buildTabsPayload(): array
    {
        return [
            'Transaksi' => $this->transaksiRows(),
            'Stok' => $this->stokRows(),
            'Karyawan' => $this->karyawanRows(),
            'Penggajian' => $this->penggajianRows(),
            'Piutang' => $this->piutangRows(),
            'Utang' => $this->utangRows(),
            'Media Sosial' => $this->mediaSosialRows(),
        ];
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function transaksiRows(): array
    {
        $rows = [
            ['Tanggal', 'No. Bukti', 'Keterangan', 'Jenis', 'Kategori', 'Jumlah (Rp)', 'Barang', 'Jumlah Barang', 'Karyawan'],
        ];

        $records = Transaksi::query()
            ->with(['barang:id,nama', 'karyawan:id,nama'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        foreach ($records as $item) {
            $rows[] = [
                $item->tanggal?->format('Y-m-d') ?? '',
                (string) $item->no_bukti,
                (string) $item->keterangan,
                $item->jenis?->label() ?? (string) $item->jenis,
                (string) $item->kategori,
                (int) $item->jumlah,
                $item->barang?->nama ?? '',
                $item->jumlah_barang !== null ? (float) $item->jumlah_barang : '',
                $item->karyawan?->nama ?? '',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function stokRows(): array
    {
        $rows = [
            ['Kode', 'Nama Barang', 'Satuan', 'Stok', 'Stok Minimum', 'Harga Beli (Rp)', 'Harga Jual (Rp)', 'Status Stok'],
        ];

        foreach (Barang::query()->orderBy('nama')->get() as $item) {
            $rows[] = [
                (string) $item->kode,
                (string) $item->nama,
                (string) $item->satuan,
                (float) $item->stok,
                (float) $item->stok_min,
                (int) $item->harga_beli,
                (int) $item->harga_jual,
                $item->isStokMenipis() ? 'Menipis' : 'Aman',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function karyawanRows(): array
    {
        $rows = [
            ['Nama', 'Jabatan', 'Telepon', 'Tanggal Masuk', 'Gaji Pokok (Rp)', 'Status'],
        ];

        foreach (Karyawan::query()->orderBy('nama')->get() as $item) {
            $rows[] = [
                (string) $item->nama,
                (string) $item->jabatan,
                (string) ($item->telepon ?? ''),
                $item->tgl_masuk?->format('Y-m-d') ?? '',
                (int) $item->gaji_pokok,
                $item->status?->label() ?? (string) $item->status,
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function penggajianRows(): array
    {
        $rows = [
            ['Periode', 'Karyawan', 'Gaji Pokok (Rp)', 'Tunjangan (Rp)', 'Potongan (Rp)', 'Total (Rp)', 'Status', 'No. Bukti Kas'],
        ];

        $records = Gaji::query()
            ->with(['karyawan:id,nama', 'transaksi:id,no_bukti'])
            ->orderByDesc('periode')
            ->orderBy('id')
            ->get();

        foreach ($records as $item) {
            $rows[] = [
                (string) $item->periode,
                $item->karyawan?->nama ?? '',
                (int) $item->pokok,
                (int) $item->tunjangan,
                (int) $item->potongan,
                (int) $item->total,
                $item->status?->label() ?? (string) $item->status,
                $item->transaksi?->no_bukti ?? '',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function piutangRows(): array
    {
        $rows = [
            ['Tanggal', 'Nama Pembeli', 'Keterangan', 'Piutang Baru (Rp)', 'Cicilan (Rp)', 'No. Bukti'],
        ];

        foreach (Piutang::query()->orderBy('tanggal')->orderBy('id')->get() as $item) {
            $rows[] = [
                $item->tanggal?->format('Y-m-d') ?? '',
                (string) $item->nama_pembeli,
                (string) ($item->keterangan ?? ''),
                (int) $item->piutang_baru,
                (int) $item->cicilan,
                (string) ($item->no_bukti ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function utangRows(): array
    {
        $rows = [
            ['Tanggal', 'Nama Pemasok', 'Keterangan', 'Utang Baru (Rp)', 'Pembayaran (Rp)', 'No. Bukti'],
        ];

        foreach (Utang::query()->orderBy('tanggal')->orderBy('id')->get() as $item) {
            $rows[] = [
                $item->tanggal?->format('Y-m-d') ?? '',
                (string) $item->nama_pemasok,
                (string) ($item->keterangan ?? ''),
                (int) $item->utang_baru,
                (int) $item->pembayaran,
                (string) ($item->no_bukti ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float>>
     */
    private function mediaSosialRows(): array
    {
        $rows = [
            ['Tanggal', 'Platform', 'Judul', 'Status', 'Jangkauan', 'Tautan'],
        ];

        foreach (KontenMedsos::query()->orderBy('tanggal')->orderBy('id')->get() as $item) {
            $rows[] = [
                $item->tanggal?->format('Y-m-d') ?? '',
                (string) $item->platform,
                (string) $item->judul,
                $item->status?->label() ?? (string) $item->status,
                (int) $item->jangkauan,
                (string) ($item->link ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Muat dan validasi JSON kredensial service account dari path berkas atau JSON langsung di .env.
     *
     * @return array{client_email: string, private_key: string, token_uri?: string}|null
     */
    private function loadCredentials(): ?array
    {
        $raw = trim((string) config('services.google_sheets.credentials', ''));
        if ($raw === '') {
            return null;
        }

        $jsonContent = null;
        if (str_starts_with($raw, '{')) {
            $jsonContent = $raw;
        } else {
            foreach ([$raw, base_path($raw)] as $candidate) {
                if (is_file($candidate) && is_readable($candidate)) {
                    $jsonContent = (string) file_get_contents($candidate);
                    break;
                }
            }
        }

        if ($jsonContent === null || trim($jsonContent) === '') {
            return null;
        }

        $decoded = json_decode($jsonContent, true);
        if (! is_array($decoded)) {
            return null;
        }

        $email = trim((string) ($decoded['client_email'] ?? ''));
        $privateKey = str_replace('\\n', "\n", (string) ($decoded['private_key'] ?? ''));

        if ($email === '' || trim($privateKey) === '') {
            return null;
        }

        return [
            'client_email' => $email,
            'private_key' => $privateKey,
            'token_uri' => ! empty($decoded['token_uri']) ? (string) $decoded['token_uri'] : self::TOKEN_URL,
        ];
    }

    /**
     * Tukar JWT bertanda tangan RS256 dengan OAuth2 access token Google.
     *
     * @param  array{client_email: string, private_key: string, token_uri?: string}  $credentials
     */
    private function fetchAccessToken(array $credentials): string
    {
        $now = time();
        $tokenUri = $credentials['token_uri'] ?? self::TOKEN_URL;

        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SHEETS_SCOPE,
            'aud' => $tokenUri,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = "{$header}.{$claims}";
        $signature = '';
        $signed = openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

        if (! $signed) {
            throw new RuntimeException('Gagal menandatangani token kredensial service account Google Sheets.');
        }

        $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(15)
            ->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal memperoleh token akses Google OAuth2 (HTTP {$response->status()}).");
        }

        $token = (string) $response->json('access_token', '');
        if ($token === '') {
            throw new RuntimeException('Respons token akses Google OAuth2 tidak valid.');
        }

        return $token;
    }

    /**
     * Pastikan seluruh tab fitur sudah tersedia pada spreadsheet target.
     *
     * @param  array<int, string>  $requiredTabs
     */
    private function ensureTabsExist(PendingRequest $http, string $spreadsheetId, array $requiredTabs): void
    {
        $metaResponse = $http->get(self::SHEETS_API_BASE."/{$spreadsheetId}?fields=sheets.properties.title");

        if (! $metaResponse->successful()) {
            throw new RuntimeException("Gagal membaca metadata Google Spreadsheet (HTTP {$metaResponse->status()}).");
        }

        $existingTitles = collect($metaResponse->json('sheets', []))
            ->pluck('properties.title')
            ->filter()
            ->all();

        $requests = [];
        foreach ($requiredTabs as $title) {
            if (! in_array($title, $existingTitles, true)) {
                $requests[] = [
                    'addSheet' => [
                        'properties' => [
                            'title' => $title,
                        ],
                    ],
                ];
            }
        }

        if ($requests === []) {
            return;
        }

        $batchResponse = $http->post(self::SHEETS_API_BASE."/{$spreadsheetId}:batchUpdate", [
            'requests' => $requests,
        ]);

        if (! $batchResponse->successful()) {
            throw new RuntimeException("Gagal membuat tab baru di Google Sheets (HTTP {$batchResponse->status()}).");
        }
    }

    private function sheetsClient(string $accessToken): PendingRequest
    {
        return Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(20);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
