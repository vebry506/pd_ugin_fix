<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_dashboard_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_dashboard_and_all_sidebar_modules(): void
    {
        $user = User::factory()->owner()->create();

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Dashboard');
        $dashboard->assertSee('Transaksi');
        $dashboard->assertSee('Stok');
        $dashboard->assertSee('Karyawan');
        $dashboard->assertSee('Penggajian');
        $dashboard->assertSee('Piutang & Utang');
        $dashboard->assertSee('Media Sosial');
        $dashboard->assertSee('Pembukuan');

        $transaksi = $this->actingAs($user)->get(route('transaksi.index'));
        $transaksi->assertOk();
        $transaksi->assertSee('Transaksi Masuk');

        $stok = $this->actingAs($user)->get(route('stok.index'));
        $stok->assertOk();
        $stok->assertSee('Stok Barang');

        $karyawan = $this->actingAs($user)->get(route('karyawan.index'));
        $karyawan->assertOk();
        $karyawan->assertSee('Data Karyawan');

        $penggajian = $this->actingAs($user)->get(route('penggajian.index'));
        $penggajian->assertOk();
        $penggajian->assertSee('Penggajian Karyawan');

        $piutangUtang = $this->actingAs($user)->get(route('piutang-utang.index'));
        $piutangUtang->assertOk();
        $piutangUtang->assertSee('Ringkasan Piutang per Pembeli');

        $mediaSosial = $this->actingAs($user)->get(route('media-sosial.index'));
        $mediaSosial->assertOk();
        $mediaSosial->assertSee('Konten Media Sosial');

        $pembukuan = $this->actingAs($user)->get(route('pembukuan.index'));
        $pembukuan->assertOk();
        $pembukuan->assertSee('Pembukuan');
        $pembukuan->assertSee('Laporan Laba Rugi');
        $pembukuan->assertSee('Buku Kas dengan Saldo Berjalan');
    }

    public function test_login_page_is_in_indonesian_and_hides_registration_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('Alamat Email');
        $response->assertSee('Kata Sandi');
        $response->assertDontSee('route(\'register\')');
        $response->assertDontSee('/register');
    }
}
