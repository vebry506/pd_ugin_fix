<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonten;
use App\Http\Requests\KontenMedsos\StoreKontenMedsosRequest;
use App\Http\Requests\KontenMedsos\UpdateKontenMedsosRequest;
use App\Models\KontenMedsos;
use App\Services\KontenMedsosService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KontenMedsosController extends Controller
{
    public function __construct(private readonly KontenMedsosService $service) {}

    /**
     * Tampilkan daftar konten media sosial dalam tampilan tabel dan kalender bulanan.
     */
    public function index(Request $request): View
    {
        $bulan = $this->service->resolveBulan($request->string('bulan')->toString() ?: null);
        $tampilan = $request->string('tampilan')->toString() === 'kalender' ? 'kalender' : 'tabel';

        $filters = [
            'bulan' => $bulan,
            'platform' => $request->string('platform')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'q' => $request->string('q')->toString() ?: null,
        ];

        $semuaKontenBulan = $this->service->queryFiltered($filters)->get();
        $kalenderCells = $this->service->buildCalendarCells($bulan, $semuaKontenBulan);

        $bulanDate = CarbonImmutable::createFromFormat('Y-m', $bulan);

        return view('media-sosial.index', [
            'konten' => $semuaKontenBulan,
            'kalenderCells' => $kalenderCells,
            'ringkasan' => $this->service->summarize($bulan),
            'filters' => $filters,
            'bulan' => $bulan,
            'bulanLabel' => KontenMedsosService::formatBulan($bulan),
            'prevBulan' => $bulanDate->subMonth()->format('Y-m'),
            'nextBulan' => $bulanDate->addMonth()->format('Y-m'),
            'tampilan' => $tampilan,
            'platforms' => KontenMedsosService::PLATFORMS,
            'statusList' => StatusKonten::cases(),
        ]);
    }

    /**
     * Simpan konten media sosial baru.
     */
    public function store(StoreKontenMedsosRequest $request): RedirectResponse
    {
        $konten = $this->service->simpan($request->validated());

        return redirect()
            ->route('media-sosial.index', [
                'bulan' => $konten->tanggal->format('Y-m'),
                'tampilan' => $request->input('_tampilan', 'tabel'),
            ])
            ->with('status', "Konten \"{$konten->judul}\" berhasil ditambahkan.");
    }

    /**
     * Perbarui data konten media sosial.
     */
    public function update(UpdateKontenMedsosRequest $request, KontenMedsos $konten): RedirectResponse
    {
        $this->service->ubah($konten, $request->validated());

        return redirect()
            ->route('media-sosial.index', [
                'bulan' => $konten->tanggal->format('Y-m'),
                'tampilan' => $request->input('_tampilan', 'tabel'),
            ])
            ->with('status', "Konten \"{$konten->judul}\" berhasil diperbarui.");
    }

    /**
     * Hapus konten media sosial.
     */
    public function destroy(Request $request, KontenMedsos $konten): RedirectResponse
    {
        $bulan = $konten->tanggal->format('Y-m');
        $judul = $konten->judul;
        $this->service->hapus($konten);

        return redirect()
            ->route('media-sosial.index', [
                'bulan' => $bulan,
                'tampilan' => $request->input('_tampilan', 'tabel'),
            ])
            ->with('status', "Konten \"{$judul}\" berhasil dihapus.");
    }
}
