@use('App\Enums\JenisTransaksi')
@use('App\Services\StokService')
@use('App\Support\Rupiah')

@php
    $chartItems = $grafik_bulanan['items'];
    $rawMax = (int) $grafik_bulanan['max_nilai'];
    $niceMax = $rawMax > 0 ? (int) (ceil($rawMax / 1000000) * 1000000) : 1000000;
    if ($niceMax < $rawMax) {
        $niceMax = $rawMax;
    }

    $svgWidth = 760;
    $svgHeight = 250;
    $padLeft = 74;
    $padRight = 20;
    $padTop = 20;
    $padBottom = 42;
    $plotWidth = $svgWidth - $padLeft - $padRight;
    $plotHeight = $svgHeight - $padTop - $padBottom;
    $groupWidth = $plotWidth / max(1, count($chartItems));
    $barWidth = 22;
    $barGap = 6;

    $formatShortRp = static function (int $value): string {
        if ($value === 0) {
            return 'Rp 0';
        }
        if ($value >= 1000000) {
            $jt = $value / 1000000;
            $str = fmod($jt, 1.0) === 0.0 ? number_format($jt, 0, ',', '.') : number_format($jt, 1, ',', '.');
            return 'Rp ' . $str . ' jt';
        }
        if ($value >= 1000) {
            return 'Rp ' . number_format($value / 1000, 0, ',', '.') . ' rb';
        }
        return 'Rp ' . number_format($value, 0, ',', '.');
    };
@endphp

<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Ringkasan operasional &amp; keuangan {{ Auth::user()->name }} &mdash; PD. Ugin Sugianto</p>
        </div>

        <div class="header-actions">
            <x-badge variant="wood" size="md">Periode {{ $periode_label }}</x-badge>
            <a href="{{ route('pembukuan.index') }}" class="btn btn-secondary btn-sm">Buka Pembukuan</a>
        </div>
    </x-slot>

    <div class="stat-grid stat-grid-4">
        <x-stat
            label="Total Uang Masuk"
            :value="Rupiah::format($total_masuk)"
            :trend="'Bulan ini: ' . Rupiah::format($masuk_bulan_ini)"
            tone="green"
            icon="M7 11l5-5m0 0l5 5m-5-5v12"
        />
        <x-stat
            label="Uang Keluar"
            :value="Rupiah::format($total_keluar)"
            :trend="'Bulan ini: ' . Rupiah::format($keluar_bulan_ini)"
            tone="red"
            icon="M17 13l-5 5m0 0l-5-5m5 5V6"
        />
        <x-stat
            label="Saldo Kas"
            :value="Rupiah::format($saldo_kas)"
            :trend="number_format($total_transaksi, 0, ',', '.') . ' transaksi tercatat'"
            tone="navy"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Nilai Stok"
            :value="Rupiah::format($nilai_stok)"
            :trend="number_format($total_barang, 0, ',', '.') . ' jenis barang (harga beli)'"
            tone="wood"
            icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
        />
        <x-stat
            label="Karyawan Aktif"
            :value="number_format($karyawan_aktif, 0, ',', '.') . ' orang'"
            :trend="'Dari ' . number_format($total_karyawan, 0, ',', '.') . ' total karyawan'"
            tone="blue"
            icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
        />
        <x-stat
            label="Gaji Bulan Ini"
            :value="Rupiah::format($gaji_bulan_ini)"
            :trend="$gaji_dibayar_count . ' dibayar • ' . $gaji_belum_count . ' belum'"
            tone="sky"
            icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
        />
        <x-stat
            label="Total Piutang"
            :value="Rupiah::format($total_piutang)"
            trend="Sisa tagihan pembeli"
            tone="wood"
            icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Total Utang"
            :value="Rupiah::format($total_utang)"
            trend="Sisa kewajiban pemasok"
            tone="red"
            icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <div class="dashboard-grid">
        <div class="col-span-12">
            <x-card title="Uang Masuk vs Uang Keluar (6 Bulan Terakhir)" subtitle="Perbandingan arus kas bulanan PD. Ugin Sugianto">
                <x-slot name="actions">
                    <div class="chart-legend" aria-label="Legenda Grafik">
                        <span class="chart-legend-item">
                            <span class="chart-dot chart-dot-in"></span>
                            Uang Masuk
                        </span>
                        <span class="chart-legend-item">
                            <span class="chart-dot chart-dot-out"></span>
                            Uang Keluar
                        </span>
                    </div>
                </x-slot>

                <div class="chart-wrap">
                    <svg
                        viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
                        class="kas-bar-chart"
                        role="img"
                        aria-label="Grafik batang uang masuk dan uang keluar 6 bulan terakhir"
                    >
                        @for ($step = 0; $step <= 4; $step++)
                            @php
                                $ratio = $step / 4;
                                $y = $padTop + $plotHeight - ($plotHeight * $ratio);
                                $tickValue = (int) round($niceMax * $ratio);
                            @endphp
                            <line
                                x1="{{ $padLeft }}"
                                y1="{{ number_format($y, 2, '.', '') }}"
                                x2="{{ $svgWidth - $padRight }}"
                                y2="{{ number_format($y, 2, '.', '') }}"
                                stroke="rgba(14, 42, 71, 0.12)"
                                stroke-dasharray="{{ $step === 0 ? '0' : '4 4' }}"
                            />
                            <text
                                x="{{ $padLeft - 10 }}"
                                y="{{ number_format($y + 4, 2, '.', '') }}"
                                text-anchor="end"
                                font-size="11"
                                fill="#4f667d"
                            >{{ $formatShortRp($tickValue) }}</text>
                        @endfor

                        @foreach ($chartItems as $idx => $item)
                            @php
                                $groupCenter = $padLeft + ($groupWidth * $idx) + ($groupWidth / 2);
                                $xMasuk = $groupCenter - $barWidth - ($barGap / 2);
                                $xKeluar = $groupCenter + ($barGap / 2);

                                $hMasuk = $niceMax > 0 ? ($item['masuk'] / $niceMax) * $plotHeight : 0;
                                $hKeluar = $niceMax > 0 ? ($item['keluar'] / $niceMax) * $plotHeight : 0;

                                if ($item['masuk'] > 0 && $hMasuk < 4) {
                                    $hMasuk = 4;
                                }
                                if ($item['keluar'] > 0 && $hKeluar < 4) {
                                    $hKeluar = 4;
                                }

                                $yMasuk = $padTop + $plotHeight - $hMasuk;
                                $yKeluar = $padTop + $plotHeight - $hKeluar;
                            @endphp

                            <g>
                                <rect
                                    x="{{ number_format($xMasuk, 2, '.', '') }}"
                                    y="{{ number_format($yMasuk, 2, '.', '') }}"
                                    width="{{ $barWidth }}"
                                    height="{{ number_format($hMasuk, 2, '.', '') }}"
                                    rx="4"
                                    fill="#2e9e6b"
                                >
                                    <title>{{ $item['label'] }} — Uang Masuk: {{ Rupiah::format($item['masuk']) }}</title>
                                </rect>
                                <rect
                                    x="{{ number_format($xKeluar, 2, '.', '') }}"
                                    y="{{ number_format($yKeluar, 2, '.', '') }}"
                                    width="{{ $barWidth }}"
                                    height="{{ number_format($hKeluar, 2, '.', '') }}"
                                    rx="4"
                                    fill="#d65151"
                                >
                                    <title>{{ $item['label'] }} — Uang Keluar: {{ Rupiah::format($item['keluar']) }}</title>
                                </rect>
                                <text
                                    x="{{ number_format($groupCenter, 2, '.', '') }}"
                                    y="{{ $svgHeight - 16 }}"
                                    text-anchor="middle"
                                    font-size="11.5"
                                    font-weight="600"
                                    fill="#0e2a47"
                                >{{ $item['label'] }}</text>
                            </g>
                        @endforeach
                    </svg>
                </div>

                <div class="chart-summary-strip">
                    @foreach ($chartItems as $item)
                        <div class="chart-summary-cell">
                            <span class="chart-summary-month">{{ $item['label'] }}</span>
                            <span class="chart-summary-in">+ {{ Rupiah::format($item['masuk']) }}</span>
                            <span class="chart-summary-out">- {{ Rupiah::format($item['keluar']) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <div class="col-span-7">
            <x-card title="5 Transaksi Terakhir" subtitle="Catatan kas terbaru PD. Ugin Sugianto" :padding="false">
                <x-slot name="actions">
                    <a href="{{ route('transaksi.index') }}" class="btn btn-secondary btn-xs">Lihat Semua</a>
                </x-slot>

                <x-table :striped="true" :colspan="5" empty="Belum ada transaksi tercatat.">
                    <x-slot name="head">
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">No. Bukti</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="text-right">Jumlah</th>
                        </tr>
                    </x-slot>

                    @foreach ($transaksi_terakhir as $trx)
                        <tr>
                            <td class="tabular-nums">{{ $trx->tanggal->format('d/m/Y') }}</td>
                            <td class="tabular-nums" style="font-weight: 600;">{{ $trx->no_bukti }}</td>
                            <td>{{ $trx->keterangan }}</td>
                            <td>
                                <x-badge :variant="$trx->jenis === JenisTransaksi::Masuk ? 'success' : 'danger'">
                                    {{ $trx->kategori }}
                                </x-badge>
                            </td>
                            <td class="text-right tabular-nums" style="font-weight: 600; color: {{ $trx->jenis === JenisTransaksi::Masuk ? 'var(--color-green)' : 'var(--color-red)' }};">
                                {{ $trx->jenis === JenisTransaksi::Masuk ? '+' : '-' }} {{ Rupiah::format($trx->jumlah) }}
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        </div>

        <div class="col-span-5">
            <x-card title="Daftar Stok Menipis" subtitle="Barang dengan stok di bawah atau sama dengan batas minimum" :padding="false">
                <x-slot name="actions">
                    @if ($jumlah_stok_menipis > 0)
                        <x-badge variant="danger">{{ $jumlah_stok_menipis }} item</x-badge>
                    @else
                        <x-badge variant="success">Aman</x-badge>
                    @endif
                    <a href="{{ route('stok.index', ['status_stok' => 'menipis']) }}" class="btn btn-secondary btn-xs">Kelola Stok</a>
                </x-slot>

                @if ($daftar_stok_menipis->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h3 class="empty-state-title">Semua Stok Aman</h3>
                        <p class="empty-state-desc">
                            Seluruh barang berada di atas batas minimum stok.
                        </p>
                    </div>
                @else
                    <x-table :striped="true" :colspan="3">
                        <x-slot name="head">
                            <tr>
                                <th scope="col">Barang</th>
                                <th scope="col" class="text-right">Stok</th>
                                <th scope="col" class="text-right">Min.</th>
                            </tr>
                        </x-slot>

                        @foreach ($daftar_stok_menipis as $barang)
                            <tr>
                                <td>
                                    <div style="font-weight: 600;">{{ $barang->nama }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">{{ $barang->kode }}</div>
                                </td>
                                <td class="text-right tabular-nums">
                                    <x-badge variant="danger">
                                        {{ StokService::formatJumlah($barang->stok) }} {{ $barang->satuan }}
                                    </x-badge>
                                </td>
                                <td class="text-right tabular-nums">
                                    {{ StokService::formatJumlah($barang->stok_min) }} {{ $barang->satuan }}
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>
</x-app-layout>
