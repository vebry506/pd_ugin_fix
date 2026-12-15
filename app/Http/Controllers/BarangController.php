<?php

namespace App\Http\Controllers;

use App\Http\Requests\Barang\PenyesuaianStokRequest;
use App\Http\Requests\Barang\StoreBarangRequest;
use App\Http\Requests\Barang\UpdateBarangRequest;
use App\Models\Barang;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(private readonly StokService $stokService) {}

    /**
     * Tampilkan daftar stok barang dengan ringkasan, pencarian, dan filter stok menipis.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'status_stok' => $request->string('status_stok')->toString() ?: null,
        ];

        $barang = $this->stokService->queryFiltered($filters)
            ->paginate(15)
            ->withQueryString();

        return view('stok.index', [
            'barang' => $barang,
            'ringkasan' => $this->stokService->summarize(),
            'filters' => $filters,
        ]);
    }

    /**
     * Simpan barang baru melalui StokService.
     */
    public function store(StoreBarangRequest $request): RedirectResponse
    {
        $barang = $this->stokService->simpanBarang($request->validated());

        return redirect()
            ->route('stok.index')
            ->with('status', "Barang {$barang->nama} ({$barang->kode}) berhasil ditambahkan.");
    }

    /**
     * Tampilkan detail barang beserta riwayat mutasi stoknya.
     */
    public function show(Barang $barang): View
    {
        $mutasiStok = $barang->mutasiStok()
            ->with('transaksi:id,no_bukti,kategori')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('stok.show', [
            'barang' => $barang,
            'mutasiStok' => $mutasiStok,
        ]);
    }

    /**
     * Perbarui data master barang.
     */
    public function update(UpdateBarangRequest $request, Barang $barang): RedirectResponse
    {
        $this->stokService->ubahBarang($barang, $request->validated());

        $targetRoute = $request->input('_redirect_to') === 'show'
            ? route('stok.show', $barang)
            : route('stok.index');

        return redirect($targetRoute)
            ->with('status', "Data barang {$barang->nama} berhasil diperbarui.");
    }

    /**
     * Hapus data barang beserta riwayat mutasinya.
     */
    public function destroy(Barang $barang): RedirectResponse
    {
        $nama = $barang->nama;
        $this->stokService->hapusBarang($barang);

        return redirect()
            ->route('stok.index')
            ->with('status', "Barang {$nama} berhasil dihapus.");
    }

    /**
     * Proses penyesuaian stok manual (tambah atau kurang dengan keterangan).
     */
    public function penyesuaian(PenyesuaianStokRequest $request, Barang $barang): RedirectResponse
    {
        $mutasi = $this->stokService->sesuaikanStok($barang, $request->validated());
        $barang->refresh();

        $targetRoute = $request->input('_redirect_to') === 'show'
            ? route('stok.show', $barang)
            : route('stok.index');

        $arahLabel = (float) $mutasi->jumlah >= 0 ? 'penambahan' : 'pengurangan';

        return redirect($targetRoute)
            ->with('status', "Penyesuaian {$arahLabel} stok {$barang->nama} berhasil dicatat (stok kini: ".StokService::formatJumlah($barang->stok)." {$barang->satuan}).");
    }
}
