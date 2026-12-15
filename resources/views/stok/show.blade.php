@use('App\Enums\TipeMutasiStok')
@use('App\Services\StokService')
@use('App\Support\Rupiah')

@php
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
@endphp

<x-app-layout>
    <x-slot name="title">Detail Stok — {{ $barang->nama }}</x-slot>

    <x-slot name="header">
        <div>
            <div style="margin-bottom: 0.35rem;">
                <a href="{{ route('stok.index') }}" class="btn-ghost-light btn-sm" style="border-radius: 7px;">
                    &larr; Kembali ke Stok Barang
                </a>
            </div>
            <h1 class="page-title">{{ $barang->nama }}</h1>
            <p class="page-subtitle">
                Kode: <span class="mono-code" style="color: var(--color-cream);">{{ $barang->kode }}</span>
                &bull; Satuan: {{ $barang->satuan }}
            </p>
        </div>

        <div class="table-actions">
            <button type="button" class="btn btn-secondary" data-modal-open="edit-barang">
                Ubah Data
            </button>
            <button type="button" class="btn btn-wood" data-modal-open="penyesuaian-stok">
                Penyesuaian Stok
            </button>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Stok Saat Ini"
            :value="StokService::formatJumlah($barang->stok) . ' ' . $barang->satuan"
            :trend="$barang->isStokMenipis() ? 'Status: Menipis (<= stok minimum)' : 'Status: Aman'"
            :tone="$barang->isStokMenipis() ? 'red' : 'green'"
            icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
        />
        <x-stat
            label="Stok Minimum"
            :value="StokService::formatJumlah($barang->stok_min) . ' ' . $barang->satuan"
            trend="Batas peringatan stok menipis"
            tone="navy"
            icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
        />
        <x-stat
            label="Harga Beli"
            :value="Rupiah::format($barang->harga_beli)"
            :trend="'Per ' . $barang->satuan"
            tone="blue"
            icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
        />
        <x-stat
            label="Harga Jual"
            :value="Rupiah::format($barang->harga_jual)"
            :trend="'Per ' . $barang->satuan"
            tone="wood"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <x-card title="Riwayat Mutasi Stok" subtitle="Seluruh catatan penambahan, pengurangan, dan penyesuaian stok barang" :padding="false">
        <x-slot name="actions">
            @if ($barang->isStokMenipis())
                <x-badge variant="danger">Menipis</x-badge>
            @else
                <x-badge variant="success">Aman</x-badge>
            @endif
            <x-badge variant="navy">{{ $mutasiStok->total() }} mutasi</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Belum ada riwayat mutasi stok untuk barang ini.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Tipe</th>
                    <th scope="col" class="text-right">Perubahan</th>
                    <th scope="col">Keterangan</th>
                    <th scope="col">Ref. Transaksi</th>
                </tr>
            </x-slot>

            @foreach ($mutasiStok as $mutasi)
                @php
                    $qty = (float) $mutasi->jumlah;
                    $isPositive = match ($mutasi->tipe) {
                        TipeMutasiStok::Masuk => true,
                        TipeMutasiStok::Keluar => false,
                        TipeMutasiStok::Penyesuaian => $qty >= 0,
                    };
                    $badgeVariant = match ($mutasi->tipe) {
                        TipeMutasiStok::Masuk => 'success',
                        TipeMutasiStok::Keluar => 'danger',
                        TipeMutasiStok::Penyesuaian => 'wood',
                    };
                @endphp
                <tr>
                    <td class="tabular-nums">{{ $mutasi->tanggal->format('d/m/Y') }}</td>
                    <td>
                        <x-badge :variant="$badgeVariant">{{ $mutasi->tipe->label() }}</x-badge>
                    </td>
                    <td class="text-right tabular-nums {{ $isPositive ? 'amount-masuk' : 'amount-keluar' }}">
                        {{ $isPositive ? '+' : '-' }}{{ StokService::formatJumlah(abs($qty)) }} {{ $barang->satuan }}
                    </td>
                    <td>{{ $mutasi->keterangan ?? '-' }}</td>
                    <td>
                        @if ($mutasi->transaksi)
                            <a href="{{ route('transaksi.index', ['q' => $mutasi->transaksi->no_bukti]) }}" class="mono-code link-subtle">
                                {{ $mutasi->transaksi->no_bukti }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach

            @if ($mutasiStok->hasPages())
                <x-slot name="pagination">
                    {{ $mutasiStok->links('components.pagination') }}
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Penyesuaian Stok --}}
    @include('stok._penyesuaian-modal', [
        'barangDetail' => $barang,
        'redirectTo' => 'show',
    ])

    {{-- Modal Ubah Barang --}}
    <x-modal name="edit-barang" title="Ubah Data Barang" maxWidth="lg" :show="$showEditModal">
        <form method="POST" action="{{ route('stok.update', $barang) }}" class="form-stack">
            @csrf
            @method('PATCH')

            @include('stok._form-fields', [
                'mode' => 'edit',
                'prefix' => 'edit',
                'barangItem' => $barang,
                'redirectTo' => 'show',
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
