<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KontenMedsosController;
use App\Http\Controllers\PembukuanController;
use App\Http\Controllers\PenggajianController;
use App\Http\Controllers\PiutangUtangController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user instanceof User && $user->isStaf()) {
        return redirect()->route('transaksi.index');
    }

    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::middleware(['role:owner,admin', 'can:access-dashboard'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    Route::middleware(['role:owner,admin,staf', 'can:access-transaksi'])->group(function (): void {
        Route::resource('transaksi', TransaksiController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware(['role:owner,admin,staf', 'can:access-stok'])->group(function (): void {
        Route::resource('stok', BarangController::class)
            ->parameters(['stok' => 'barang'])
            ->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::post('/stok/{barang}/penyesuaian', [BarangController::class, 'penyesuaian'])
            ->name('stok.penyesuaian');
    });

    Route::middleware(['role:owner,admin', 'can:access-karyawan'])->group(function (): void {
        Route::resource('karyawan', KaryawanController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware(['role:owner,admin', 'can:access-penggajian'])->group(function (): void {
        Route::get('/penggajian', [PenggajianController::class, 'index'])->name('penggajian.index');
        Route::post('/penggajian/generate', [PenggajianController::class, 'generate'])->name('penggajian.generate');
        Route::patch('/penggajian/{gaji}', [PenggajianController::class, 'update'])->name('penggajian.update');
        Route::patch('/penggajian/{gaji}/status', [PenggajianController::class, 'ubahStatus'])->name('penggajian.status');
        Route::delete('/penggajian/{gaji}', [PenggajianController::class, 'destroy'])->name('penggajian.destroy');
        Route::get('/penggajian/{gaji}/slip', [PenggajianController::class, 'slip'])->name('penggajian.slip');
    });

    Route::middleware(['role:owner,admin', 'can:access-piutang-utang'])->group(function (): void {
        Route::get('/piutang-utang', [PiutangUtangController::class, 'index'])->name('piutang-utang.index');
        Route::get('/piutang-utang/piutang', [PiutangUtangController::class, 'showPiutang'])->name('piutang-utang.piutang.show');
        Route::post('/piutang-utang/piutang', [PiutangUtangController::class, 'storePiutang'])->name('piutang-utang.piutang.store');
        Route::delete('/piutang-utang/piutang/{piutang}', [PiutangUtangController::class, 'destroyPiutang'])->name('piutang-utang.piutang.destroy');
        Route::get('/piutang-utang/utang', [PiutangUtangController::class, 'showUtang'])->name('piutang-utang.utang.show');
        Route::post('/piutang-utang/utang', [PiutangUtangController::class, 'storeUtang'])->name('piutang-utang.utang.store');
        Route::delete('/piutang-utang/utang/{utang}', [PiutangUtangController::class, 'destroyUtang'])->name('piutang-utang.utang.destroy');
    });

    Route::middleware(['role:owner,admin', 'can:access-media-sosial'])->group(function (): void {
        Route::resource('media-sosial', KontenMedsosController::class)
            ->parameters(['media-sosial' => 'konten'])
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware(['role:owner,admin', 'can:access-pembukuan'])->group(function (): void {
        Route::get('/pembukuan', [PembukuanController::class, 'index'])->name('pembukuan.index');
        Route::get('/pembukuan/ekspor-excel', [PembukuanController::class, 'exportExcel'])->name('pembukuan.ekspor-excel');
        Route::get('/pembukuan/ekspor-pdf', [PembukuanController::class, 'exportPdf'])->name('pembukuan.ekspor-pdf');
    });

    Route::middleware(['role:owner', 'can:manage-users'])->group(function (): void {
        Route::post('/pembukuan/sinkronkan', [PembukuanController::class, 'syncSheets'])->name('pembukuan.sinkronkan');

        Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
        Route::patch('/pengguna/{pengguna}/peran', [UserController::class, 'updateRole'])->name('pengguna.update-role');
        Route::patch('/pengguna/{pengguna}/status', [UserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
        Route::patch('/pengguna/{pengguna}/reset-password', [UserController::class, 'resetPassword'])->name('pengguna.reset-password');
    });
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
