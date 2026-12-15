@use('App\Enums\JenisTransaksi')
@use('App\Support\Rupiah')

@php
    $hasCustomPeriode = $periode !== now()->format('Y-m');
@endphp

<x-app-layout>
    <x-slot name="title">Pembukuan</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Pembukuan</h1>
            <p class="page-subtitle">Buku kas &amp; laporan laba rugi periode {{ $periode_label }} &bull; PD. Ugin Sugianto</p>
        </div>

        <div class="header-actions">
            @can('manage-users')
                @if ($sheetsConfigured)
                    <form method="POST" action="{{ route('pembukuan.sinkronkan') }}" class="inline-form">
                        @csrf
                        <input type="hidden" name="periode" value="{{ $periode }}">
                        <button type="submit" class="btn btn-primary">
                            Sinkronkan
                        </button>
                    </form>
                @else
                    <button
                        type="button"
                        class="btn btn-secondary"
                        disabled
                        title="Sinkronisasi Google Sheets belum aktif. Isi GOOGLE_SHEETS_SPREADSHEET_ID dan GOOGLE_SHEETS_CREDENTIALS di .env."
                    >
                        Sinkronkan
                    </button>
                @endif
            @endcan

            <a href="{{ route('pembukuan.ekspor-excel', ['periode' => $periode]) }}" class="btn btn-secondary">
                Ekspor Excel
            </a>
            <a href="{{ route('pembukuan.ekspor-pdf', ['periode' => $periode]) }}" class="btn btn-wood">
                Ekspor PDF
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <x-card title="Filter Periode Pembukuan" subtitle="Pilih bulan untuk menampilkan Buku Kas dan Laporan Laba Rugi">
        <form method="GET" action="{{ route('pembukuan.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_periode" value="Periode (Bulan)" />
                <x-text-input id="filter_periode" type="month" name="periode" :value="$periode" required />
                <x-input-error :messages="$errors->get('periode')" />
            </div>

            <div class="filter-actions">
                <x-primary-button>Tampilkan</x-primary-button>
                @if ($hasCustomPeriode)
                    <a href="{{ route('pembukuan.index') }}" class="btn btn-secondary">Bulan Ini</a>
                @endif
            </div>
        </form>
    </x-card>

    <div class="stat-grid stat-grid-4">
        <x-stat
            label="Saldo Awal"
            :value="Rupiah::format($buku_kas['saldo_awal'])"
            :trend="'Sebelum ' . $periode_label"
            tone="blue"
            icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
        />
        <x-stat
            label="Kas Masuk"
            :value="Rupiah::format($buku_kas['total_masuk'])"
            :trend="'Periode ' . $periode_label"
            tone="green"
            icon="M7 11l5-5m0 0l5 5m-5-5v12"
        />
        <x-stat
            label="Kas Keluar"
            :value="Rupiah::format($buku_kas['total_keluar'])"
            :trend="'Periode ' . $periode_label"
            tone="red"
            icon="M17 13l-5 5m0 0l-5-5m5 5V6"
        />
        <x-stat
            label="Saldo Akhir Kas"
            :value="Rupiah::format($buku_kas['saldo_akhir'])"
            :trend="'Laba bersih: ' . Rupiah::format($laba_rugi['laba_bersih'])"
            :tone="$buku_kas['saldo_akhir'] >= 0 ? 'navy' : 'red'"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <div class="dashboard-grid">
        <div class="col-span-12">
            <x-card title="Laporan Laba Rugi — {{ $periode_label }}" subtitle="Ringkasan penjualan, pembelian stok, dan beban per kategori" :padding="false">
                <x-slot name="actions">
                    <x-badge :variant="$laba_rugi['laba_bersih'] >= 0 ? 'success' : 'danger'">
                        {{ $laba_rugi['laba_bersih'] >= 0 ? 'Laba' : 'Rugi' }}
                    </x-badge>
                </x-slot>

                <x-table :striped="false" :colspan="2">
                    <x-slot name="head">
                        <tr>
                            <th scope="col">Uraian</th>
                            <th scope="col" class="text-right">Nominal</th>
                        </tr>
                    </x-slot>

                    <tr>
                        <td style="font-weight: 600;">Penjualan</td>
                        <td class="text-right tabular-nums" style="font-weight: 600; color: var(--color-green);">
                            {{ Rupiah::format($laba_rugi['penjualan']) }}
                        </td>
                    </tr>

                    @if ($laba_rugi['pendapatan_lainnya'] > 0)
                        <tr>
                            <td>Pendapatan Lainnya</td>
                            <td class="text-right tabular-nums" style="color: var(--color-green);">
                                {{ Rupiah::format($laba_rugi['pendapatan_lainnya']) }}
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td>Pembelian Stok</td>
                        <td class="text-right tabular-nums" style="color: var(--color-red);">
                            - {{ Rupiah::format($laba_rugi['pembelian_stok']) }}
                        </td>
                    </tr>

                    <tr class="row-subtotal">
                        <td>Laba Kotor</td>
                        <td class="text-right tabular-nums">
                            {{ Rupiah::format($laba_rugi['laba_kotor']) }}
                        </td>
                    </tr>

                    <tr>
                        <td colspan="2" class="row-section-label">Beban per Kategori</td>
                    </tr>

                    @foreach ($laba_rugi['beban_per_kategori'] as $beban)
                        <tr>
                            <td style="padding-left: 1.5rem;">Beban {{ $beban['kategori'] }}</td>
                            <td class="text-right tabular-nums">
                                {{ Rupiah::format($beban['jumlah']) }}
                            </td>
                        </tr>
                    @endforeach

                    <tr class="row-subtotal">
                        <td>Total Beban</td>
                        <td class="text-right tabular-nums" style="color: var(--color-red);">
                            - {{ Rupiah::format($laba_rugi['total_beban']) }}
                        </td>
                    </tr>

                    <tr class="row-grand-total">
                        <td>Laba Bersih</td>
                        <td class="text-right tabular-nums" style="color: {{ $laba_rugi['laba_bersih'] >= 0 ? 'var(--color-green)' : 'var(--color-red)' }};">
                            {{ Rupiah::format($laba_rugi['laba_bersih']) }}
                        </td>
                    </tr>
                </x-table>

                @if ($laba_rugi['penerimaan_piutang'] > 0)
                    <div class="card-footnote">
                        Catatan: Penerimaan cicilan piutang sebesar <strong>{{ Rupiah::format($laba_rugi['penerimaan_piutang']) }}</strong> masuk ke Buku Kas dan tidak dihitung sebagai pendapatan penjualan baru.
                    </div>
                @endif
            </x-card>
        </div>

        <div class="col-span-12">
            <x-card title="Buku Kas dengan Saldo Berjalan — {{ $periode_label }}" subtitle="Rincian arus kas masuk & keluar kronologis" :padding="false">
                <x-slot name="actions">
                    <x-badge variant="navy">{{ $buku_kas['entries']->count() }} transaksi</x-badge>
                </x-slot>

                <x-table :striped="true" :colspan="7" empty="Belum ada transaksi kas pada periode ini.">
                    <x-slot name="head">
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">No. Bukti</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="text-right">Masuk</th>
                            <th scope="col" class="text-right">Keluar</th>
                            <th scope="col" class="text-right">Saldo Berjalan</th>
                        </tr>
                    </x-slot>

                    <tr class="row-subtotal">
                        <td class="tabular-nums">—</td>
                        <td class="tabular-nums">—</td>
                        <td>Saldo Awal ({{ $periode_label }})</td>
                        <td><x-badge variant="neutral">Saldo Awal</x-badge></td>
                        <td class="text-right tabular-nums">—</td>
                        <td class="text-right tabular-nums">—</td>
                        <td class="text-right tabular-nums">{{ Rupiah::format($buku_kas['saldo_awal']) }}</td>
                    </tr>

                    @forelse ($buku_kas['entries'] as $entry)
                        @php
                            $masuk = (int) $entry->getAttribute('masuk');
                            $keluar = (int) $entry->getAttribute('keluar');
                            $saldoBerjalan = (int) $entry->getAttribute('saldo_berjalan');
                        @endphp
                        <tr>
                            <td class="tabular-nums">{{ $entry->tanggal->format('d/m/Y') }}</td>
                            <td class="tabular-nums" style="font-weight: 600;">{{ $entry->no_bukti }}</td>
                            <td>{{ $entry->keterangan }}</td>
                            <td>
                                <x-badge :variant="$entry->jenis === JenisTransaksi::Masuk ? 'success' : 'danger'">
                                    {{ $entry->kategori }}
                                </x-badge>
                            </td>
                            <td class="text-right tabular-nums" style="color: var(--color-green);">
                                {{ $masuk > 0 ? Rupiah::format($masuk) : '—' }}
                            </td>
                            <td class="text-right tabular-nums" style="color: var(--color-red);">
                                {{ $keluar > 0 ? Rupiah::format($keluar) : '—' }}
                            </td>
                            <td class="text-right tabular-nums" style="font-weight: 600;">
                                {{ Rupiah::format($saldoBerjalan) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-empty">
                                Belum ada transaksi kas pada periode {{ $periode_label }}.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="row-grand-total">
                        <td colspan="4">Total &amp; Saldo Akhir ({{ $periode_label }})</td>
                        <td class="text-right tabular-nums" style="color: var(--color-green);">
                            {{ Rupiah::format($buku_kas['total_masuk']) }}
                        </td>
                        <td class="text-right tabular-nums" style="color: var(--color-red);">
                            {{ Rupiah::format($buku_kas['total_keluar']) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ Rupiah::format($buku_kas['saldo_akhir']) }}
                        </td>
                    </tr>
                </x-table>
            </x-card>
        </div>
    </div>
</x-app-layout>
