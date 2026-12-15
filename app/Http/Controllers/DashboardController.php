<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    /**
     * Tampilkan halaman utama Dashboard beserta ringkasan keuangan, stok, karyawan, dan grafik kas.
     */
    public function index(): View
    {
        return view('dashboard', $this->dashboardService->ringkasan());
    }
}
