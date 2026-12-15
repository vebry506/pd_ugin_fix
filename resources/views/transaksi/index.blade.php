@use('App\Enums\JenisTransaksi')
@use('App\Services\StokService')
@use('App\Support\Rupiah')

@php
    $showCreateModal = $errors->any() && old('_form_mode') === 'create';
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
    $hasActiveFilters = collect($filters)->filter()->isNotEmpty();
@endphp

<x-app-layout>
    <x-slot name="title">Transaksi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Transaksi Masuk &amp; Keluar</h1>
            <p class="page-subtitle">Catatan kas operasional PD. Ugin Sugianto</p>
        </div>

        <button type="button" class="btn btn-wood" data-modal-open="tambah-transaksi">
            + Tambah Transaksi
        </button>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->has('stok'))
        <div class="alert alert-danger" role="alert">
            {{ $errors->first('stok') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Total Kas Masuk"
            :value="Rupiah::format($ringkasan['total_masuk'])"
            trend="Sesuai filter aktif"
            tone="green"
            icon="M12 4v16m8-8H4"
        />
        <x-stat
            label="Total Kas Keluar"
            :value="Rupiah::format($ringkasan['total_keluar'])"
            trend="Sesuai filter aktif"
            tone="red"
            icon="M20 12H4"
        />
        <x-stat
            label="Saldo Kas"
            :value="Rupiah::format($ringkasan['saldo'])"
            :trend="$ringkasan['saldo'] >= 0 ? 'Surplus bersih' : 'Defisit bersih'"
            :tone="$ringkasan['saldo'] >= 0 ? 'navy' : 'red'"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <x-card title="Filter & Pencarian" subtitle="Saring riwayat kas berdasarkan tanggal, jenis, kategori, atau kata kunci">
        <form method="GET" action="{{ route('transaksi.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_tanggal_dari" value="Dari Tanggal" />
                <x-text-input id="filter_tanggal_dari" type="date" name="tanggal_dari" :value="$filters['tanggal_dari']" />
            </div>

            <div class="form-group">
                <x-input-label for="filter_tanggal_sampai" value="Sampai Tanggal" />
                <x-text-input id="filter_tanggal_sampai" type="date" name="tanggal_sampai" :value="$filters['tanggal_sampai']" />
            </div>

            <div class="form-group">
                <x-input-label for="filter_jenis" value="Jenis" />
                <select id="filter_jenis" name="jenis" class="form-control">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisList as $jenisItem)
                        <option value="{{ $jenisItem->value }}" @selected($filters['jenis'] === $jenisItem->value)>
                            {{ $jenisItem->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <x-input-label for="filter_kategori" value="Kategori" />
                <select id="filter_kategori" name="kategori" class="form-control">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected($filters['kategori'] === $kat)>
                            {{ $kat }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="No. bukti / keterangan..." />
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('transaksi.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Transaksi" subtitle="Menampilkan maksimal 15 transaksi per halaman" :padding="false">
        <x-slot name="actions">
            <x-badge variant="navy">{{ $transaksi->total() }} transaksi</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Tidak ada transaksi yang sesuai dengan filter.">
            <x-slot name="head">
                <tr>
                    <th scope="col">No. Bukti</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Keterangan</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Jenis</th>
                    <th scope="col" class="text-right">Jumlah</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($transaksi as $item)
                <tr>
                    <td>
                        <span class="mono-code">{{ $item->no_bukti }}</span>
                    </td>
                    <td class="tabular-nums">{{ $item->tanggal->format('d/m/Y') }}</td>
                    <td>
                        <span>{{ $item->keterangan }}</span>
                        @if ($item->barang || $item->karyawan)
                            <span class="table-sub">
                                @if ($item->barang)
                                    Barang: {{ $item->barang->nama }}@if ($item->jumlah_barang) ({{ StokService::formatJumlah($item->jumlah_barang) }} {{ $item->barang->satuan }})@endif
                                @endif
                                @if ($item->barang && $item->karyawan)
                                    &bull;
                                @endif
                                @if ($item->karyawan)
                                    Karyawan: {{ $item->karyawan->nama }}
                                @endif
                            </span>
                        @endif
                    </td>
                    <td>
                        <x-badge variant="wood">{{ $item->kategori }}</x-badge>
                    </td>
                    <td>
                        @if ($item->jenis === JenisTransaksi::Masuk)
                            <x-badge variant="success">Masuk</x-badge>
                        @else
                            <x-badge variant="danger">Keluar</x-badge>
                        @endif
                    </td>
                    <td class="text-right tabular-nums {{ $item->jenis === JenisTransaksi::Masuk ? 'amount-masuk' : 'amount-keluar' }}">
                        {{ $item->jenis === JenisTransaksi::Masuk ? '+' : '-' }} {{ Rupiah::format($item->jumlah) }}
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                data-edit-transaksi
                                data-update-url="{{ route('transaksi.update', $item) }}"
                                data-no-bukti="{{ $item->no_bukti }}"
                                data-tanggal="{{ $item->tanggal->format('Y-m-d') }}"
                                data-jenis="{{ $item->jenis->value }}"
                                data-kategori="{{ $item->kategori }}"
                                data-jumlah="{{ $item->jumlah }}"
                                data-keterangan="{{ $item->keterangan }}"
                                data-barang-id="{{ $item->barang_id ?? '' }}"
                                data-jumlah-barang="{{ $item->jumlah_barang !== null ? (float) $item->jumlah_barang : '' }}"
                                data-karyawan-id="{{ $item->karyawan_id ?? '' }}"
                            >
                                Ubah
                            </button>

                            <button
                                type="button"
                                class="btn btn-danger btn-xs"
                                data-delete-transaksi
                                data-delete-url="{{ route('transaksi.destroy', $item) }}"
                                data-no-bukti="{{ $item->no_bukti }}"
                                data-keterangan="{{ $item->keterangan }}"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($transaksi->hasPages())
                <x-slot name="pagination">
                    {{ $transaksi->links('components.pagination') }}
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Tambah Transaksi --}}
    <x-modal name="tambah-transaksi" title="Tambah Transaksi Baru" maxWidth="lg" :show="$showCreateModal">
        <form method="POST" action="{{ route('transaksi.store') }}" class="form-stack">
            @csrf

            @include('transaksi._form-fields', [
                'mode' => 'create',
                'prefix' => 'create',
                'jenisList' => $jenisList,
                'kategoriList' => $kategoriList,
                'daftarBarang' => $daftarBarang,
                'daftarKaryawan' => $daftarKaryawan,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Transaksi</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Transaksi --}}
    <x-modal name="edit-transaksi" title="Ubah Transaksi" maxWidth="lg" :show="$showEditModal">
        <form id="form-edit-transaksi" method="POST" action="{{ old('_edit_action', '#') }}" class="form-stack">
            @csrf
            @method('PATCH')

            <input type="hidden" id="edit_action_input" name="_edit_action" value="{{ old('_edit_action', '') }}">
            <input type="hidden" id="edit_no_bukti_hidden" name="_edit_no_bukti" value="{{ old('_edit_no_bukti', '') }}">

            <div class="alert alert-info" style="margin-bottom: 0;">
                No. Bukti: <strong id="edit_no_bukti_label">{{ old('_edit_no_bukti', '-') }}</strong>
            </div>

            @include('transaksi._form-fields', [
                'mode' => 'edit',
                'prefix' => 'edit',
                'jenisList' => $jenisList,
                'kategoriList' => $kategoriList,
                'daftarBarang' => $daftarBarang,
                'daftarKaryawan' => $daftarKaryawan,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus Transaksi --}}
    <x-modal name="hapus-transaksi" title="Hapus Transaksi" maxWidth="sm">
        <form id="form-hapus-transaksi" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <p style="margin: 0;">
                Apakah Anda yakin ingin menghapus transaksi <strong id="hapus_no_bukti_label">-</strong>?
            </p>
            <p id="hapus_keterangan_label" class="text-muted" style="margin: 0;"></p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-danger-button>Ya, Hapus</x-danger-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            const KATEGORI_STOK = @json(StokService::KATEGORI_MUTASI);

            function syncStokFields(prefix, clearWhenHidden = false) {
                const kategoriEl = document.getElementById(`${prefix}_kategori`);
                const wrapper = document.getElementById(`${prefix}_stok_fields`);
                const barangEl = document.getElementById(`${prefix}_barang_id`);
                const jumlahBarangEl = document.getElementById(`${prefix}_jumlah_barang`);
                const hintEl = document.getElementById(`${prefix}_satuan_hint`);

                if (!kategoriEl || !wrapper) {
                    return;
                }

                const isStokKategori = KATEGORI_STOK.includes(kategoriEl.value);
                wrapper.hidden = !isStokKategori;

                if (!isStokKategori && clearWhenHidden) {
                    if (barangEl) barangEl.value = '';
                    if (jumlahBarangEl) jumlahBarangEl.value = '';
                }

                if (barangEl && hintEl) {
                    const selected = barangEl.options[barangEl.selectedIndex];
                    const satuan = selected ? selected.getAttribute('data-satuan') : '';
                    hintEl.textContent = satuan
                        ? `Satuan: ${satuan} • Otomatis memperbarui stok barang saat disimpan.`
                        : 'Otomatis memperbarui stok barang saat disimpan.';
                }
            }

            ['create', 'edit'].forEach((prefix) => {
                syncStokFields(prefix, false);
                document.getElementById(`${prefix}_kategori`)?.addEventListener('change', () => syncStokFields(prefix, true));
                document.getElementById(`${prefix}_barang_id`)?.addEventListener('change', () => syncStokFields(prefix, false));
            });

            document.addEventListener('click', (event) => {
                const openCreateBtn = event.target.closest('[data-modal-open="tambah-transaksi"]');
                if (openCreateBtn) {
                    syncStokFields('create', false);
                    return;
                }

                const editBtn = event.target.closest('[data-edit-transaksi]');
                if (editBtn) {
                    const form = document.getElementById('form-edit-transaksi');
                    const updateUrl = editBtn.getAttribute('data-update-url');
                    const noBukti = editBtn.getAttribute('data-no-bukti');

                    form.setAttribute('action', updateUrl);
                    document.getElementById('edit_action_input').value = updateUrl;
                    document.getElementById('edit_no_bukti_hidden').value = noBukti;
                    document.getElementById('edit_no_bukti_label').textContent = noBukti;

                    document.getElementById('edit_tanggal').value = editBtn.getAttribute('data-tanggal') || '';
                    document.getElementById('edit_jenis').value = editBtn.getAttribute('data-jenis') || 'masuk';
                    document.getElementById('edit_kategori').value = editBtn.getAttribute('data-kategori') || '';
                    document.getElementById('edit_jumlah').value = editBtn.getAttribute('data-jumlah') || '';
                    document.getElementById('edit_keterangan').value = editBtn.getAttribute('data-keterangan') || '';
                    document.getElementById('edit_barang_id').value = editBtn.getAttribute('data-barang-id') || '';
                    document.getElementById('edit_jumlah_barang').value = editBtn.getAttribute('data-jumlah-barang') || '';
                    document.getElementById('edit_karyawan_id').value = editBtn.getAttribute('data-karyawan-id') || '';
                    syncStokFields('edit', false);

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-transaksi' }));
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-transaksi]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-transaksi');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_no_bukti_label').textContent = deleteBtn.getAttribute('data-no-bukti');
                    document.getElementById('hapus_keterangan_label').textContent = deleteBtn.getAttribute('data-keterangan');

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-transaksi' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
