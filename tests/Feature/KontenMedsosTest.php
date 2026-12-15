<?php

namespace Tests\Feature;

use App\Enums\StatusKonten;
use App\Models\KontenMedsos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontenMedsosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_media_sosial_routes(): void
    {
        $this->get(route('media-sosial.index'))->assertRedirect(route('login'));
        $this->post(route('media-sosial.store'), [])->assertRedirect(route('login'));
    }

    public function test_crud_konten_medsos_renders_in_table_and_correct_calendar_date_and_summarizes(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->post(route('media-sosial.store'), [
            'tanggal' => '2026-12-15',
            'platform' => 'Instagram',
            'judul' => 'Promo Kayu Jati Akhir Tahun',
            'status' => StatusKonten::Terbit->value,
            'jangkauan' => 2400,
            'link' => 'https://instagram.com/p/jati-promo',
        ])->assertRedirect(route('media-sosial.index', ['bulan' => '2026-12', 'tampilan' => 'tabel']));

        $this->actingAs($user)->post(route('media-sosial.store'), [
            'tanggal' => '2026-12-20',
            'platform' => 'Shopee',
            'judul' => 'Katalog Meja Makan Minimalis',
            'status' => StatusKonten::Terjadwal->value,
            'jangkauan' => 600,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('media-sosial.store'), [
            'tanggal' => '2026-12-22',
            'platform' => 'TikTok',
            'judul' => 'Proses Finishing Kayu',
            'status' => StatusKonten::Rencana->value,
            'jangkauan' => 0,
        ])->assertRedirect();

        $index = $this->actingAs($user)->get(route('media-sosial.index', ['bulan' => '2026-12']));
        $index->assertOk();
        $index->assertSee('Promo Kayu Jati Akhir Tahun');
        $index->assertSee('Katalog Meja Makan Minimalis');
        $index->assertSee('Proses Finishing Kayu');
        $index->assertDontSee('&amp;amp;', false);

        $ringkasan = $index->viewData('ringkasan');
        $this->assertSame(1, $ringkasan['ide']);
        $this->assertSame(1, $ringkasan['dijadwalkan']);
        $this->assertSame(1, $ringkasan['terbit']);
        $this->assertSame(3000, $ringkasan['total_jangkauan']);

        // Pastikan konten berada di tanggal kalender yang tepat (2026-12-15)
        $cells = collect($index->viewData('kalenderCells'));
        $cell15 = $cells->firstWhere('date', '2026-12-15');
        $this->assertNotNull($cell15);
        $this->assertSame(['Promo Kayu Jati Akhir Tahun'], $cell15['items']->pluck('judul')->all());

        // Filter platform=Shopee & status=terjadwal
        $filtered = $this->actingAs($user)->get(route('media-sosial.index', [
            'bulan' => '2026-12',
            'platform' => 'Shopee',
            'status' => StatusKonten::Terjadwal->value,
        ]));
        $filtered->assertOk();
        $this->assertSame(['Katalog Meja Makan Minimalis'], $filtered->viewData('konten')->pluck('judul')->all());

        // Update & delete
        $konten = KontenMedsos::query()->where('judul', 'Promo Kayu Jati Akhir Tahun')->firstOrFail();
        $this->actingAs($user)->patch(route('media-sosial.update', $konten), [
            'tanggal' => '2026-12-16',
            'platform' => 'Tokopedia',
            'judul' => 'Promo Kayu Jati Revisi',
            'status' => StatusKonten::Terbit->value,
            'jangkauan' => 3100,
            'link' => 'https://tokopedia.com/pdugin',
        ])->assertRedirect();

        $konten->refresh();
        $this->assertSame('Tokopedia', $konten->platform);
        $this->assertSame('2026-12-16', $konten->tanggal->format('Y-m-d'));
        $this->assertSame(3100, $konten->jangkauan);

        $this->actingAs($user)->delete(route('media-sosial.destroy', $konten))->assertRedirect();
        $this->assertDatabaseMissing('konten_medsos', ['id' => $konten->id]);
    }

    public function test_empty_state_and_kalender_view_param_preserved(): void
    {
        $user = User::factory()->owner()->create();

        $emptyIndex = $this->actingAs($user)->get(route('media-sosial.index', [
            'bulan' => '2026-12',
            'tampilan' => 'kalender',
        ]));
        $emptyIndex->assertOk();
        $emptyIndex->assertSee('colspan="7"', false);

        $this->actingAs($user)->post(route('media-sosial.store'), [
            'tanggal' => '2026-12-10',
            'platform' => 'WhatsApp',
            'judul' => 'Broadcast Katalog Kusen',
            'status' => StatusKonten::Terjadwal->value,
            '_tampilan' => 'kalender',
        ])->assertRedirect(route('media-sosial.index', ['bulan' => '2026-12', 'tampilan' => 'kalender']));
    }

    public function test_validates_platform_status_and_link_url(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->actingAs($user)->post(route('media-sosial.store'), [
            'tanggal' => '2026-12-08',
            'platform' => 'PlatformTidakAda',
            'judul' => 'Uji Validasi',
            'status' => 'salah',
            'jangkauan' => -5,
            'link' => 'bukan-url',
        ]);

        $response->assertSessionHasErrors(['platform', 'status', 'jangkauan', 'link']);
        $this->assertDatabaseCount('konten_medsos', 0);
    }
}
