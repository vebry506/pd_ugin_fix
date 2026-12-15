<?php

namespace App\Console\Commands;

use App\Services\GoogleSheetsSyncService;
use Illuminate\Console\Command;
use Throwable;

class SheetsSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sheets:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan data database ke Google Sheets secara satu arah (satu tab per fitur)';

    /**
     * Execute the console command.
     */
    public function handle(GoogleSheetsSyncService $syncService): int
    {
        if (! $syncService->isConfigured()) {
            $this->warn('Sinkronisasi Google Sheets belum aktif.');
            $this->line('Isi GOOGLE_SHEETS_SPREADSHEET_ID dan GOOGLE_SHEETS_CREDENTIALS di berkas .env untuk mengaktifkan.');

            return self::SUCCESS;
        }

        try {
            $result = $syncService->sync();
        } catch (Throwable $exception) {
            $this->error('Sinkronisasi Google Sheets gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $rows = [];
        foreach ($result['tabs'] as $tab => $count) {
            $rows[] = [$tab, $count];
        }
        $rows[] = ['TOTAL', $result['total_rows']];

        $this->table(['Tab Fitur', 'Jumlah Baris Disinkronkan'], $rows);
        $this->info("Sinkronisasi ke Google Sheets selesai ({$result['total_rows']} baris pada {$result['spreadsheet_id']}).");

        return self::SUCCESS;
    }
}
