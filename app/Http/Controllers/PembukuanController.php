<?php

namespace App\Http\Controllers;

use App\Exports\PembukuanExport;
use App\Http\Requests\Pembukuan\FilterPembukuanRequest;
use App\Services\GoogleSheetsSyncService;
use App\Services\PembukuanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class PembukuanController extends Controller
{
    public function __construct(
        private readonly PembukuanService $pembukuanService,
        private readonly GoogleSheetsSyncService $sheetsSyncService,
    ) {}

    /**
     * Tampilkan halaman Pembukuan: Buku Kas dengan saldo berjalan dan Laporan Laba Rugi bulanan.
     */
    public function index(FilterPembukuanRequest $request): View
    {
        $periode = $this->pembukuanService->resolvePeriode($request->validated('periode'));

        return view('pembukuan.index', [
            ...$this->pembukuanService->laporan($periode),
            'sheetsConfigured' => $this->sheetsSyncService->isConfigured(),
        ]);
    }

    /**
     * Ekspor laporan pembukuan (Buku Kas & Laba Rugi) ke file Excel (.xlsx).
     */
    public function exportExcel(FilterPembukuanRequest $request): BinaryFileResponse
    {
        $periode = $this->pembukuanService->resolvePeriode($request->validated('periode'));
        $laporan = $this->pembukuanService->laporan($periode);

        return Excel::download(
            new PembukuanExport($laporan),
            "pembukuan-pd-ugin-{$periode}.xlsx"
        );
    }

    /**
     * Ekspor laporan pembukuan (Buku Kas & Laba Rugi) ke file PDF.
     */
    public function exportPdf(FilterPembukuanRequest $request): Response
    {
        $periode = $this->pembukuanService->resolvePeriode($request->validated('periode'));
        $laporan = $this->pembukuanService->laporan($periode);

        $pdf = Pdf::loadView('pembukuan.pdf', $laporan)
            ->setPaper('a4', 'portrait');

        return $pdf->download("pembukuan-pd-ugin-{$periode}.pdf");
    }

    /**
     * Sinkronkan seluruh data fitur dari database ke Google Sheets (khusus pemilik).
     */
    public function syncSheets(FilterPembukuanRequest $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $periode = $this->pembukuanService->resolvePeriode($request->validated('periode'));

        if (! $this->sheetsSyncService->isConfigured()) {
            return redirect()
                ->route('pembukuan.index', ['periode' => $periode])
                ->with('error', 'Sinkronisasi Google Sheets belum aktif. Isi GOOGLE_SHEETS_SPREADSHEET_ID dan GOOGLE_SHEETS_CREDENTIALS di berkas .env.');
        }

        try {
            $result = $this->sheetsSyncService->sync();
        } catch (Throwable $exception) {
            return redirect()
                ->route('pembukuan.index', ['periode' => $periode])
                ->with('error', 'Sinkronisasi Google Sheets gagal: '.$exception->getMessage());
        }

        $jumlahTab = count($result['tabs']);

        return redirect()
            ->route('pembukuan.index', ['periode' => $periode])
            ->with('status', "Sinkronisasi ke Google Sheets berhasil: {$result['total_rows']} baris disinkronkan ke {$jumlahTab} tab.");
    }
}
