<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_only_sees_transaksi_and_stok_in_sidebar_and_gets_403_on_forbidden_urls(): void
    {
        $staf = User::factory()->create();

        $transaksiPage = $this->actingAs($staf)->get(route('transaksi.index'));
        $transaksiPage->assertOk();
        $transaksiPage->assertSee('Transaksi');
        $transaksiPage->assertSee('Stok');
        $transaksiPage->assertDontSee(route('dashboard'), false);
        $transaksiPage->assertDontSee(route('penggajian.index'), false);
        $transaksiPage->assertDontSee(route('pembukuan.index'), false);
        $transaksiPage->assertDontSee(route('karyawan.index'), false);
        $transaksiPage->assertDontSee(route('piutang-utang.index'), false);
        $transaksiPage->assertDontSee(route('media-sosial.index'), false);
        $transaksiPage->assertDontSee(route('pengguna.index'), false);

        $this->actingAs($staf)->get(route('stok.index'))->assertOk();

        $forbiddenRoutes = [
            route('dashboard'),
            route('karyawan.index'),
            route('penggajian.index'),
            route('piutang-utang.index'),
            route('media-sosial.index'),
            route('pembukuan.index'),
            route('pembukuan.ekspor-excel'),
            route('pembukuan.ekspor-pdf'),
            route('pengguna.index'),
        ];

        foreach ($forbiddenRoutes as $url) {
            $this->actingAs($staf)->get($url)->assertForbidden();
        }

        $this->actingAs($staf)->post(route('pengguna.store'), [])->assertForbidden();
    }

    public function test_admin_can_access_all_operational_modules_except_kelola_pengguna(): void
    {
        $admin = User::factory()->admin()->create();

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Pembukuan');
        $dashboard->assertDontSee(route('pengguna.index'), false);

        $this->actingAs($admin)->get(route('transaksi.index'))->assertOk();
        $this->actingAs($admin)->get(route('stok.index'))->assertOk();
        $this->actingAs($admin)->get(route('karyawan.index'))->assertOk();
        $this->actingAs($admin)->get(route('penggajian.index'))->assertOk();
        $this->actingAs($admin)->get(route('piutang-utang.index'))->assertOk();
        $this->actingAs($admin)->get(route('media-sosial.index'))->assertOk();
        $this->actingAs($admin)->get(route('pembukuan.index'))->assertOk();

        $this->actingAs($admin)->get(route('pengguna.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('pengguna.store'), [])->assertForbidden();
    }

    public function test_owner_can_manage_users_create_change_role_deactivate_and_reset_password(): void
    {
        $owner = User::factory()->owner()->create();

        $index = $this->actingAs($owner)->get(route('pengguna.index'));
        $index->assertOk();
        $index->assertSee('Kelola Pengguna');

        // Tambah pengguna baru sebagai Staf
        $this->actingAs($owner)->post(route('pengguna.store'), [
            'name' => 'Rina Staf',
            'email' => 'rina@pdugin.id',
            'role' => UserRole::Staf->value,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pengguna.index'));

        $rina = User::query()->where('email', 'rina@pdugin.id')->firstOrFail();
        $this->assertSame(UserRole::Staf, $rina->role);
        $this->assertTrue($rina->is_active);
        $this->assertNotNull($rina->email_verified_at);

        // Ubah peran menjadi Admin
        $this->actingAs($owner)->patch(route('pengguna.update-role', $rina), [
            'role' => UserRole::Admin->value,
        ])->assertRedirect(route('pengguna.index'));

        $rina->refresh();
        $this->assertSame(UserRole::Admin, $rina->role);

        // Reset password
        $this->actingAs($owner)->patch(route('pengguna.reset-password', $rina), [
            'password' => 'barusekali99',
            'password_confirmation' => 'barusekali99',
        ])->assertRedirect(route('pengguna.index'));

        $rina->refresh();
        $this->assertTrue(Hash::check('barusekali99', $rina->password));

        // Nonaktifkan akun
        $this->actingAs($owner)->patch(route('pengguna.toggle-status', $rina))
            ->assertRedirect(route('pengguna.index'));

        $rina->refresh();
        $this->assertFalse($rina->is_active);

        // Akun nonaktif tidak dapat masuk dan sesi aktif langsung ditolak
        $this->actingAs($owner)->post('/logout');
        $this->post('/login', [
            'email' => 'rina@pdugin.id',
            'password' => 'barusekali99',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($rina)->get(route('dashboard'))->assertRedirect(route('login'));

        // Pemilik tidak dapat mengubah peran atau menonaktifkan akun sendiri
        $this->actingAs($owner)->patch(route('pengguna.update-role', $owner), [
            'role' => UserRole::Staf->value,
        ])->assertForbidden();
        $this->actingAs($owner)->patch(route('pengguna.toggle-status', $owner))
            ->assertForbidden();
    }

    public function test_login_is_rate_limited_to_five_attempts_per_minute(): void
    {
        Event::fake([Lockout::class]);

        $user = User::factory()->create([
            'email' => 'staf.limit@pdugin.id',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('email');
        }

        Event::assertNotDispatched(Lockout::class);

        $sixth = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'salah-terus',
        ]);

        $sixth->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', (string) session('errors')->first('email'));
        Event::assertDispatched(Lockout::class);
    }
}
