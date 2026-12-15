<?php

namespace App\Http\Controllers;

use App\Enums\JenisTransaksi;
use App\Http\Requests\Transaksi\StoreTransaksiRequest;
use App\Http\Requests\Transaksi\UpdateTransaksiRequest;
use App\Models\Barang;
use App\Models\Karyawan;
use App\Models\Transaksi;
use App\Services\KasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function __construct(private readonly KasService $kasService) {}

    /**
     * Tampilkan daftar transaksi dengan filter, ringkasan saldo, dan pagination.
     */
    public function index(Request $request): View
    {
        $filters = [
            'tanggal_dari' => $request->string('tanggal_dari')->toString() ?: null,
            'tanggal_sampai' => $request->string('tanggal_sampai')->toString() ?: null,
            'jenis' => $request->string('jenis')->toString() ?: null,
            'kategori' => $request->string('kategori')->toString() ?: null,
            'q' => $request->string('q')->toString() ?: null,
        ];

        $transaksi = $this->kasService->queryFiltered($filters)
            ->with(['barang:id,kode,nama,satuan', 'karyawan:id,nama'])
            ->paginate(15)
            ->withQueryString();

        $ringkasan = $this->kasService->summarize($filters);

        return view('transaksi.index', [
            'transaksi' => $transaksi,
            'ringkasan' => $ringkasan,
            'filters' => $filters,
            'kategoriList' => KasService::KATEGORI,
            'jenisList' => JenisTransaksi::cases(),
            'daftarBarang' => Barang::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'satuan', 'stok']),
            'daftarKaryawan' => Karyawan::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan transaksi baru melalui KasService.
     */
    public function store(StoreTransaksiRequest $request): RedirectResponse
    {
        $transaksi = $this->kasService->catat($request->validated());

        return redirect()
            ->route('transaksi.index')
            ->with('status', "Transaksi {$transaksi->no_bukti} berhasil dicatat.");
    }

    /**
     * Perbarui data transaksi melalui KasService.
     */
    public function update(UpdateTransaksiRequest $request, Transaksi $transaksi): RedirectResponse
    {
        $this->kasService->ubah($transaksi, $request->validated());

        return redirect()
            ->route('transaksi.index')
            ->with('status', "Transaksi {$transaksi->no_bukti} berhasil diperbarui.");
    }

    /**
     * Hapus transaksi melalui KasService.
     */
    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        $noBukti = $transaksi->no_bukti;
        $this->kasService->hapus($transaksi);

        return redirect()
            ->route('transaksi.index')
            ->with('status', "Transaksi {$noBukti} berhasil dihapus.");
    }
}
