<?php

namespace App\Http\Controllers;

use App\Enums\StatusGaji;
use App\Http\Requests\Penggajian\GenerateGajiRequest;
use App\Http\Requests\Penggajian\UpdateGajiRequest;
use App\Models\Gaji;
use App\Services\PenggajianService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggajianController extends Controller
{
    public function __construct(private readonly PenggajianService $penggajianService) {}

    /**
     * Tampilkan daftar penggajian per periode (filter bulan).
     */
    public function index(Request $request): View
    {
        $periode = $this->penggajianService->resolvePeriode($request->string('periode')->toString() ?: null);

        $filters = [
            'periode' => $periode,
            'status' => $request->string('status')->toString() ?: null,
            'q' => $request->string('q')->toString() ?: null,
        ];

        $daftarGaji = $this->penggajianService->queryFiltered($filters)
            ->paginate(15)
            ->withQueryString();

        return view('penggajian.index', [
            'daftarGaji' => $daftarGaji,
            'ringkasan' => $this->penggajianService->summarize($periode),
            'filters' => $filters,
            'periode' => $periode,
            'periodeLabel' => PenggajianService::formatPeriode($periode),
            'statusList' => StatusGaji::cases(),
        ]);
    }

    /**
     * Generate baris gaji untuk seluruh karyawan aktif pada periode terpilih.
     */
    public function generate(GenerateGajiRequest $request): RedirectResponse
    {
        $periode = $request->validated('periode');
        $created = $this->penggajianService->generateUntukPeriode($periode);
        $periodeLabel = PenggajianService::formatPeriode($periode);

        $message = $created > 0
            ? "Berhasil membuat {$created} data gaji karyawan aktif untuk periode {$periodeLabel}."
            : "Semua karyawan aktif sudah memiliki data gaji pada periode {$periodeLabel}.";

        return redirect()
            ->route('penggajian.index', ['periode' => $periode])
            ->with('status', $message);
    }

    /**
     * Perbarui tunjangan dan potongan gaji (total dihitung otomatis).
     */
    public function update(UpdateGajiRequest $request, Gaji $gaji): RedirectResponse
    {
        $this->penggajianService->ubahKomponen($gaji, $request->validated());

        return redirect()
            ->route('penggajian.index', ['periode' => $gaji->periode])
            ->with('status', "Komponen gaji {$gaji->karyawan->nama} berhasil diperbarui.");
    }

    /**
     * Ubah status pembayaran gaji (Dibayar <-> Belum Dibayar).
     */
    public function ubahStatus(Request $request, Gaji $gaji): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusGaji::class)],
        ]);

        $targetStatus = StatusGaji::from($validated['status']);
        $updated = $this->penggajianService->ubahStatus($gaji, $targetStatus);

        $message = $targetStatus === StatusGaji::Dibayar
            ? "Gaji {$updated->karyawan->nama} ditandai Dibayar dan transaksi kas gaji dicatat."
            : "Status gaji {$updated->karyawan->nama} dikembalikan ke Belum Dibayar dan transaksi kas dibatalkan.";

        return redirect()
            ->route('penggajian.index', ['periode' => $updated->periode])
            ->with('status', $message);
    }

    /**
     * Hapus baris gaji (dan batalkan transaksi terkait bila sudah dibayar).
     */
    public function destroy(Gaji $gaji): RedirectResponse
    {
        $periode = $gaji->periode;
        $nama = $gaji->karyawan?->nama ?? 'karyawan';
        $this->penggajianService->hapus($gaji);

        return redirect()
            ->route('penggajian.index', ['periode' => $periode])
            ->with('status', "Data gaji {$nama} berhasil dihapus.");
    }

    /**
     * Unduh slip gaji PDF per baris dengan kop PD. Ugin Sugianto.
     */
    public function slip(Gaji $gaji): Response
    {
        $gaji->loadMissing(['karyawan', 'transaksi:id,no_bukti,tanggal']);

        $pdf = Pdf::loadView('penggajian.slip-pdf', [
            'gaji' => $gaji,
            'periodeLabel' => PenggajianService::formatPeriode($gaji->periode),
        ])->setPaper('a4', 'portrait');

        $slugNama = Str::slug($gaji->karyawan?->nama ?? 'karyawan');

        return $pdf->download("slip-gaji-{$slugNama}-{$gaji->periode}.pdf");
    }
}
