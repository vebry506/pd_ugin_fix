<?php

namespace App\Http\Controllers;

use App\Enums\StatusKaryawan;
use App\Http\Requests\Karyawan\StoreKaryawanRequest;
use App\Http\Requests\Karyawan\UpdateKaryawanRequest;
use App\Models\Karyawan;
use App\Services\KaryawanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function __construct(private readonly KaryawanService $karyawanService) {}

    /**
     * Tampilkan daftar karyawan dengan filter status, pencarian, dan ringkasan.
     */
    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->string('status')->toString() ?: null,
            'q' => $request->string('q')->toString() ?: null,
        ];

        $karyawan = $this->karyawanService->queryFiltered($filters)
            ->paginate(15)
            ->withQueryString();

        return view('karyawan.index', [
            'karyawan' => $karyawan,
            'ringkasan' => $this->karyawanService->summarize(),
            'filters' => $filters,
            'statusList' => StatusKaryawan::cases(),
        ]);
    }

    /**
     * Simpan karyawan baru.
     */
    public function store(StoreKaryawanRequest $request): RedirectResponse
    {
        $karyawan = $this->karyawanService->simpan($request->validated());

        return redirect()
            ->route('karyawan.index')
            ->with('status', "Data karyawan {$karyawan->nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui data karyawan.
     */
    public function update(UpdateKaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $this->karyawanService->ubah($karyawan, $request->validated());

        return redirect()
            ->route('karyawan.index')
            ->with('status', "Data karyawan {$karyawan->nama} berhasil diperbarui.");
    }

    /**
     * Hapus data karyawan.
     */
    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $nama = $karyawan->nama;
        $this->karyawanService->hapus($karyawan);

        return redirect()
            ->route('karyawan.index')
            ->with('status', "Data karyawan {$nama} berhasil dihapus.");
    }
}
