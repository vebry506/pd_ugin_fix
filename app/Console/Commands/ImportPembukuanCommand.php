<?php

namespace App\Console\Commands;

use App\Services\PembukuanImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportPembukuanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:pembukuan
        {path : Path ke file Excel (.xlsx) pembukuan}
        {--dry-run : Simulasi impor tanpa menyimpan data ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor data simulasi sheet Buku Kas, Piutang, dan Utang dari file Excel ke database';

    /**
     * Execute the console command.
     */
    public function handle(PembukuanImportService $importService): int
    {
        $path = (string) $this->argument('path');
        $dryRun = (bool) $this->option('dry-run');

        $this->warn('PERHATIAN: Data pada berkas pembukuan Excel merupakan data SIMULASI.');

        if ($dryRun) {
            $this->info('Mode DRY-RUN aktif: tidak ada data yang ditulis ke database.');
        }

        try {
            $result = $importService->import($path, $dryRun);
        } catch (Throwable $exception) {
            $this->error('Impor gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $importColLabel = $dryRun ? 'Akan Diimpor' : 'Berhasil Diimpor';
        $rows = [];

        foreach ($result['sheets'] as $sheet) {
            $rows[] = [
                $sheet['label'],
                $sheet['dibaca'],
                $sheet['diimpor'],
                $sheet['dilewati'],
            ];
        }

        $rows[] = [
            'TOTAL',
            $result['total_dibaca'],
            $result['total_diimpor'],
            $result['total_dilewati'],
        ];

        $this->table(['Sheet -> Tabel', 'Dibaca', $importColLabel, 'Dilewati (Duplikat)'], $rows);

        if ($dryRun) {
            $this->info('Simulasi impor selesai tanpa mengubah database.');
        } else {
            $this->info("Impor selesai: {$result['total_diimpor']} baris ditambahkan, {$result['total_dilewati']} baris duplikat dilewati.");
        }

        return self::SUCCESS;
    }
}
