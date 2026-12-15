<?php

namespace App\Http\Controllers;

use App\Http\Requests\PiutangUtang\StorePiutangRequest;
use App\Http\Requests\PiutangUtang\StoreUtangRequest;
use App\Models\Piutang;
use App\Models\Utang;
use App\Services\PiutangUtangService;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PiutangUtangController extends Controller
{
    public function __construct(private readonly PiutangUtangService $service) {}

    /**
     * Halaman ringkasan piutang per pembeli dan utang per pemasok.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
        ];

        $piutang = $this->service->ringkasanPiutang($filters['q'], $filters['status']);
        $utang = $this->service->ringkasanUtang($filters['q'], $filters['status']);

        $allPiutangNames = $this->service->ringkasanPiutang()['items'];
        $allUtangNames = $this->service->ringkasanUtang()['items'];

        return view('piutang-utang.index', [
            'piutang' => $piutang,
            'utang' => $utang,
            'filters' => $filters,
            'pembeliAktif' => $allPiutangNames->where('total_sisa', '>', 0)->values(),
            'pemasokAktif' => $allUtangNames->where('total_sisa', '>', 0)->values(),
            'semuaPembeli' => $allPiutangNames->pluck('nama'),
            'semuaPemasok' => $allUtangNames->pluck('nama'),
        ]);
    }

    /**
     * Tampilkan riwayat piutang dan cicilan untuk satu pembeli.
     */
    public function showPiutang(Request $request): View
    {
        $nama = trim($request->string('nama')->toString());
        abort_if($nama === '', 404);

        $riwayat = $this->service->riwayatPiutang($nama);

        return view('piutang-utang.riwayat', [
            'tipe' => 'piutang',
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Tampilkan riwayat utang dan pembayaran untuk satu pemasok.
     */
    public function showUtang(Request $request): View
    {
        $nama = trim($request->string('nama')->toString());
        abort_if($nama === '', 404);

        $riwayat = $this->service->riwayatUtang($nama);

        return view('piutang-utang.riwayat', [
            'tipe' => 'utang',
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Simpan piutang baru atau cicilan piutang diterima.
     */
    public function storePiutang(StorePiutangRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['jenis_entri'] === 'cicilan') {
            $entry = $this->service->catatCicilanPiutang($data);
            $sisa = $this->service->riwayatPiutang($entry->nama_pembeli)['summary']['total_sisa'];
            $message = "Cicilan dari {$entry->nama_pembeli} sebesar ".Rupiah::format($entry->cicilan)." dicatat ke kas ({$entry->no_bukti}). Sisa piutang: ".Rupiah::format($sisa).'.';
        } else {
            $entry = $this->service->catatPiutangBaru($data);
            $message = "Piutang baru untuk {$entry->nama_pembeli} sebesar ".Rupiah::format($entry->piutang_baru)." ({$entry->no_bukti}) berhasil dicatat.";
        }

        $redirectTo = $request->input('_redirect_to') === 'riwayat'
            ? route('piutang-utang.piutang.show', ['nama' => $entry->nama_pembeli])
            : route('piutang-utang.index');

        return redirect($redirectTo)->with('status', $message);
    }

    /**
     * Simpan utang baru atau pembayaran utang ke pemasok.
     */
    public function storeUtang(StoreUtangRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['jenis_entri'] === 'bayar') {
            $entry = $this->service->catatPembayaranUtang($data);
            $sisa = $this->service->riwayatUtang($entry->nama_pemasok)['summary']['total_sisa'];
            $message = "Pembayaran utang ke {$entry->nama_pemasok} sebesar ".Rupiah::format($entry->pembayaran)." dicatat ke kas ({$entry->no_bukti}). Sisa utang: ".Rupiah::format($sisa).'.';
        } else {
            $entry = $this->service->catatUtangBaru($data);
            $message = "Utang baru ke {$entry->nama_pemasok} sebesar ".Rupiah::format($entry->utang_baru)." ({$entry->no_bukti}) berhasil dicatat.";
        }

        $redirectTo = $request->input('_redirect_to') === 'riwayat'
            ? route('piutang-utang.utang.show', ['nama' => $entry->nama_pemasok])
            : route('piutang-utang.index');

        return redirect($redirectTo)->with('status', $message);
    }

    /**
     * Hapus entri riwayat piutang (dan batalkan transaksi kas bila cicilan).
     */
    public function destroyPiutang(Piutang $piutang): RedirectResponse
    {
        $nama = $piutang->nama_pembeli;
        $this->service->hapusPiutang($piutang);

        $remainingCount = Piutang::query()->where('nama_pembeli', $nama)->count();
        $target = $remainingCount > 0
            ? route('piutang-utang.piutang.show', ['nama' => $nama])
            : route('piutang-utang.index');

        return redirect($target)->with('status', "Catatan piutang {$nama} berhasil dihapus.");
    }

    /**
     * Hapus entri riwayat utang (dan batalkan transaksi kas bila pembayaran).
     */
    public function destroyUtang(Utang $utang): RedirectResponse
    {
        $nama = $utang->nama_pemasok;
        $this->service->hapusUtang($utang);

        $remainingCount = Utang::query()->where('nama_pemasok', $nama)->count();
        $target = $remainingCount > 0
            ? route('piutang-utang.utang.show', ['nama' => $nama])
            : route('piutang-utang.index');

        return redirect($target)->with('status', "Catatan utang {$nama} berhasil dihapus.");
    }
}
