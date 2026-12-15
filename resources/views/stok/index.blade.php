@use('App\Services\StokService')
@use('App\Support\Rupiah')

@php
    $showCreateModal = $errors->any() && old('_form_mode') === 'create';
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
    $hasActiveFilters = collect($filters)->filter()->isNotEmpty();
@endphp

<x-app-layout>
    <x-slot name="title">Stok Barang</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Stok Barang</h1>
            <p class="page-subtitle">Persediaan kayu, material bangunan, dan furnitur PD. Ugin Sugianto</p>
        </div>

        <button type="button" class="btn btn-wood" data-modal-open="tambah-barang">
            + Tambah Barang
        </button>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Total Jenis Barang"
            :value="number_format($ringkasan['total_barang'], 0, ',', '.') . ' item'"
            trend="Terdaftar di katalog"
            tone="navy"
            icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
        />
        <x-stat
            label="Stok Menipis"
            :value="number_format($ringkasan['stok_menipis'], 0, ',', '.') . ' item'"
            :trend="$ringkasan['stok_menipis'] > 0 ? 'Perlu pengadaan ulang' : 'Semua stok aman'"
            :tone="$ringkasan['stok_menipis'] > 0 ? 'red' : 'green'"
            icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
        />
        <x-stat
            label="Nilai Persediaan"
            :value="Rupiah::format($ringkasan['nilai_persediaan'])"
            trend="Berdasarkan harga beli"
            tone="wood"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <x-card title="Filter & Pencarian" subtitle="Cari barang atau saring stok yang sudah menipis">
        <form method="GET" action="{{ route('stok.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Kode, nama barang, atau satuan..." />
            </div>

            <div class="form-group">
                <x-input-label for="filter_status_stok" value="Status Stok" />
                <select id="filter_status_stok" name="status_stok" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="menipis" @selected($filters['status_stok'] === 'menipis')>Stok Menipis</option>
                </select>
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('stok.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Barang" subtitle="Klik nama barang atau tombol Detail untuk melihat riwayat mutasi stok" :padding="false">
        <x-slot name="actions">
            <x-badge variant="navy">{{ $barang->total() }} barang</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Tidak ada barang yang sesuai dengan filter.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Kode</th>
                    <th scope="col">Nama Barang</th>
                    <th scope="col" class="text-right">Stok</th>
                    <th scope="col" class="text-right">Stok Min</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Harga Beli</th>
                    <th scope="col" class="text-right">Harga Jual</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($barang as $item)
                <tr>
                    <td>
                        <span class="mono-code">{{ $item->kode }}</span>
                    </td>
                    <td>
                        <a href="{{ route('stok.show', $item) }}" class="link-subtle" style="font-weight: 600; text-decoration: none;">
                            {{ $item->nama }}
                        </a>
                        <span class="table-sub">Satuan: {{ $item->satuan }}</span>
                    </td>
                    <td class="text-right tabular-nums" style="font-weight: 700;">
                        {{ StokService::formatJumlah($item->stok) }} {{ $item->satuan }}
                    </td>
                    <td class="text-right tabular-nums">
                        {{ StokService::formatJumlah($item->stok_min) }} {{ $item->satuan }}
                    </td>
                    <td>
                        @if ($item->isStokMenipis())
                            <x-badge variant="danger">Menipis</x-badge>
                        @else
                            <x-badge variant="success">Aman</x-badge>
                        @endif
                    </td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($item->harga_beli) }}</td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($item->harga_jual) }}</td>
                    <td class="text-right">
                        <div class="table-actions">
                            <a href="{{ route('stok.show', $item) }}" class="btn btn-secondary btn-xs">
                                Detail
                            </a>

                            <button
                                type="button"
                                class="btn btn-wood btn-xs"
                                data-penyesuaian-stok
                                data-penyesuaian-url="{{ route('stok.penyesuaian', $item) }}"
                                data-nama="{{ $item->nama }}"
                                data-stok-label="{{ StokService::formatJumlah($item->stok) }} {{ $item->satuan }}"
                            >
                                Penyesuaian
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                data-edit-barang
                                data-update-url="{{ route('stok.update', $item) }}"
                                data-kode="{{ $item->kode }}"
                                data-nama="{{ $item->nama }}"
                                data-satuan="{{ $item->satuan }}"
                                data-stok-label="{{ StokService::formatJumlah($item->stok) }} {{ $item->satuan }}"
                                data-stok-min="{{ (float) $item->stok_min }}"
                                data-harga-beli="{{ $item->harga_beli }}"
                                data-harga-jual="{{ $item->harga_jual }}"
                            >
                                Ubah
                            </button>

                            <button
                                type="button"
                                class="btn btn-danger btn-xs"
                                data-delete-barang
                                data-delete-url="{{ route('stok.destroy', $item) }}"
                                data-kode="{{ $item->kode }}"
                                data-nama="{{ $item->nama }}"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($barang->hasPages())
                <x-slot name="pagination">
                    {{ $barang->links('components.pagination') }}
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Tambah Barang --}}
    <x-modal name="tambah-barang" title="Tambah Barang Baru" maxWidth="lg" :show="$showCreateModal">
        <form method="POST" action="{{ route('stok.store') }}" class="form-stack">
            @csrf

            @include('stok._form-fields', [
                'mode' => 'create',
                'prefix' => 'create',
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Barang</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Barang --}}
    <x-modal name="edit-barang" title="Ubah Data Barang" maxWidth="lg" :show="$showEditModal">
        <form id="form-edit-barang" method="POST" action="{{ old('_edit_action', '#') }}" class="form-stack">
            @csrf
            @method('PATCH')

            <input type="hidden" id="edit_action_input" name="_edit_action" value="{{ old('_edit_action', '') }}">

            @include('stok._form-fields', [
                'mode' => 'edit',
                'prefix' => 'edit',
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Penyesuaian Stok --}}
    @include('stok._penyesuaian-modal', ['redirectTo' => 'index'])

    {{-- Modal Konfirmasi Hapus Barang --}}
    <x-modal name="hapus-barang" title="Hapus Barang" maxWidth="sm">
        <form id="form-hapus-barang" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <p style="margin: 0;">
                Apakah Anda yakin ingin menghapus barang <strong id="hapus_barang_nama_label">-</strong> (<span id="hapus_barang_kode_label" class="mono-code">-</span>)?
            </p>
            <p class="text-muted" style="margin: 0;">
                Seluruh riwayat mutasi stok untuk barang ini akan ikut terhapus.
            </p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-danger-button>Ya, Hapus</x-danger-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const editBtn = event.target.closest('[data-edit-barang]');
                if (editBtn) {
                    const form = document.getElementById('form-edit-barang');
                    const updateUrl = editBtn.getAttribute('data-update-url');

                    form.setAttribute('action', updateUrl);
                    document.getElementById('edit_action_input').value = updateUrl;
                    document.getElementById('edit_kode').value = editBtn.getAttribute('data-kode') || '';
                    document.getElementById('edit_nama').value = editBtn.getAttribute('data-nama') || '';
                    document.getElementById('edit_satuan').value = editBtn.getAttribute('data-satuan') || '';
                    document.getElementById('edit_stok_readonly').textContent = editBtn.getAttribute('data-stok-label') || '-';
                    document.getElementById('edit_stok_min').value = editBtn.getAttribute('data-stok-min') || '0';
                    document.getElementById('edit_harga_beli').value = editBtn.getAttribute('data-harga-beli') || '0';
                    document.getElementById('edit_harga_jual').value = editBtn.getAttribute('data-harga-jual') || '0';

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-barang' }));
                    return;
                }

                const adjBtn = event.target.closest('[data-penyesuaian-stok]');
                if (adjBtn) {
                    const form = document.getElementById('form-penyesuaian-stok');
                    const url = adjBtn.getAttribute('data-penyesuaian-url');
                    const nama = adjBtn.getAttribute('data-nama') || '-';
                    const stokLabel = adjBtn.getAttribute('data-stok-label') || '-';

                    form.setAttribute('action', url);
                    document.getElementById('penyesuaian_action_input').value = url;
                    document.getElementById('penyesuaian_barang_label').textContent = nama;
                    document.getElementById('penyesuaian_barang_label_hidden').value = nama;
                    document.getElementById('penyesuaian_stok_saat_ini_label').textContent = stokLabel;
                    document.getElementById('penyesuaian_stok_saat_ini_hidden').value = stokLabel;
                    document.getElementById('penyesuaian_jumlah').value = '';
                    document.getElementById('penyesuaian_keterangan').value = '';

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'penyesuaian-stok' }));
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-barang]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-barang');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_barang_nama_label').textContent = deleteBtn.getAttribute('data-nama');
                    document.getElementById('hapus_barang_kode_label').textContent = deleteBtn.getAttribute('data-kode');

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-barang' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
