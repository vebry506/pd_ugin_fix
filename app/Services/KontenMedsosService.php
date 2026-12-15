<?php

namespace App\Services;

use App\Enums\StatusKonten;
use App\Models\KontenMedsos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KontenMedsosService
{
    /**
     * Daftar platform resmi media sosial & marketplace PD. Ugin Sugianto.
     *
     * @var array<int, string>
     */
    public const array PLATFORMS = [
        'Instagram',
        'Facebook',
        'TikTok',
        'WhatsApp',
        'Tokopedia',
        'Shopee',
    ];

    /**
     * Normalisasi parameter bulan (Y-m), default ke bulan berjalan.
     */
    public function resolveBulan(?string $bulan): string
    {
        if ($bulan !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1) {
            return $bulan;
        }

        return now()->format('Y-m');
    }

    /**
     * Format "2026-12" menjadi label Bahasa Indonesia "Desember 2026".
     */
    public static function formatBulan(string $bulan): string
    {
        try {
            return CarbonImmutable::createFromFormat('Y-m', $bulan)
                ->locale('id')
                ->translatedFormat('F Y');
        } catch (\Throwable) {
            return $bulan;
        }
    }

    /**
     * Bangun query konten terfilter berdasarkan bulan, platform, status, dan pencarian judul.
     *
     * @param  array{
     *     bulan: string,
     *     platform?: string|null,
     *     status?: string|null,
     *     q?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $filters['bulan'])->startOfMonth();
        $end = $start->endOfMonth();

        $query = KontenMedsos::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]);

        if (! empty($filters['platform'])) {
            $query->where('platform', $filters['platform']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->where('judul', 'like', $keyword);
        }

        return $query->orderBy('tanggal')->orderBy('id');
    }

    /**
     * Ringkasan jumlah konten per status dan total jangkauan pada bulan terpilih.
     *
     * @return array{ide: int, dijadwalkan: int, terbit: int, total_jangkauan: int}
     */
    public function summarize(string $bulan): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = $start->endOfMonth();

        $row = KontenMedsos::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as ide', [StatusKonten::Rencana->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as dijadwalkan', [StatusKonten::Terjadwal->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as terbit', [StatusKonten::Terbit->value])
            ->selectRaw('COALESCE(SUM(jangkauan), 0) as total_jangkauan')
            ->first();

        return [
            'ide' => (int) ($row->ide ?? 0),
            'dijadwalkan' => (int) ($row->dijadwalkan ?? 0),
            'terbit' => (int) ($row->terbit ?? 0),
            'total_jangkauan' => (int) ($row->total_jangkauan ?? 0),
        ];
    }

    /**
     * Susun sel kalender bulanan (Senin-Minggu) dengan konten terkelompok per tanggal.
     *
     * @param  Collection<int, KontenMedsos>  $items
     * @return array<int, array{day: int|null, date: string|null, isToday: bool, items: Collection<int, KontenMedsos>}>
     */
    public function buildCalendarCells(string $bulan, Collection $items): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m', $bulan)->startOfMonth();
        $daysInMonth = $start->daysInMonth;
        $leadingEmpty = $start->dayOfWeekIso - 1;
        $todayStr = now()->toDateString();

        $grouped = $items->groupBy(fn (KontenMedsos $item): string => $item->tanggal->format('Y-m-d'));

        $cells = [];

        for ($i = 0; $i < $leadingEmpty; $i++) {
            $cells[] = [
                'day' => null,
                'date' => null,
                'isToday' => false,
                'items' => collect(),
            ];
        }

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateStr = $start->day($day)->toDateString();
            $cells[] = [
                'day' => $day,
                'date' => $dateStr,
                'isToday' => $dateStr === $todayStr,
                'items' => $grouped->get($dateStr, collect()),
            ];
        }

        while (count($cells) % 7 !== 0) {
            $cells[] = [
                'day' => null,
                'date' => null,
                'isToday' => false,
                'items' => collect(),
            ];
        }

        return $cells;
    }

    /**
     * Simpan konten media sosial baru.
     *
     * @param  array{
     *     tanggal: string,
     *     platform: string,
     *     judul: string,
     *     status: StatusKonten|string,
     *     jangkauan?: int|string|null,
     *     link?: string|null,
     * }  $data
     */
    public function simpan(array $data): KontenMedsos
    {
        return DB::transaction(function () use ($data): KontenMedsos {
            return KontenMedsos::query()->create([
                'tanggal' => $data['tanggal'],
                'platform' => $data['platform'],
                'judul' => trim((string) $data['judul']),
                'status' => $data['status'],
                'jangkauan' => isset($data['jangkauan']) && $data['jangkauan'] !== '' ? (int) $data['jangkauan'] : 0,
                'link' => isset($data['link']) && trim((string) $data['link']) !== '' ? trim((string) $data['link']) : null,
            ]);
        });
    }

    /**
     * Perbarui data konten media sosial.
     *
     * @param  array{
     *     tanggal: string,
     *     platform: string,
     *     judul: string,
     *     status: StatusKonten|string,
     *     jangkauan?: int|string|null,
     *     link?: string|null,
     * }  $data
     */
    public function ubah(KontenMedsos $konten, array $data): KontenMedsos
    {
        return DB::transaction(function () use ($konten, $data): KontenMedsos {
            $konten->update([
                'tanggal' => $data['tanggal'],
                'platform' => $data['platform'],
                'judul' => trim((string) $data['judul']),
                'status' => $data['status'],
                'jangkauan' => isset($data['jangkauan']) && $data['jangkauan'] !== '' ? (int) $data['jangkauan'] : 0,
                'link' => isset($data['link']) && trim((string) $data['link']) !== '' ? trim((string) $data['link']) : null,
            ]);

            return $konten->refresh();
        });
    }

    /**
     * Hapus konten media sosial.
     */
    public function hapus(KontenMedsos $konten): void
    {
        DB::transaction(function () use ($konten): void {
            $konten->delete();
        });
    }
}
