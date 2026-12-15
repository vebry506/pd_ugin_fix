@use('App\Enums\StatusKaryawan')
@use('App\Support\Rupiah')

@php
    $showCreateModal = $errors->any() && old('_form_mode') === 'create';
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
    $hasActiveFilters = collect($filters)->filter()->isNotEmpty();
@endphp

<x-app-layout>
    <x-slot name="title">Karyawan</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Data Karyawan</h1>
            <p class="page-subtitle">Daftar karyawan &amp; gaji pokok PD. Ugin Sugianto</p>
        </div>

        <button type="button" class="btn btn-wood" data-modal-open="tambah-karyawan">
            + Tambah Karyawan
        </button>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Total Karyawan"
            :value="number_format($ringkasan['total_karyawan'], 0, ',', '.') . ' orang'"
            trend="Seluruh status kepegawaian"
            tone="navy"
            icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
        />
        <x-stat
            label="Karyawan Aktif"
            :value="number_format($ringkasan['total_aktif'], 0, ',', '.') . ' orang'"
            :trend="$ringkasan['total_cuti'] > 0 ? $ringkasan['total_cuti'] . ' orang sedang cuti' : 'Siap digenerate di penggajian'"
            tone="green"
            icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Total Gaji Pokok Aktif"
            :value="Rupiah::format($ringkasan['beban_pokok_aktif'])"
            trend="Estimasi pokok per bulan"
            tone="wood"
            icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
        />
    </div>

    <x-card title="Filter & Pencarian" subtitle="Saring daftar karyawan berdasarkan status atau kata kunci">
        <form method="GET" action="{{ route('karyawan.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Nama, jabatan, atau telepon..." />
            </div>

            <div class="form-group">
                <x-input-label for="filter_status" value="Status" />
                <select id="filter_status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach ($statusList as $statusItem)
                        <option value="{{ $statusItem->value }}" @selected($filters['status'] === $statusItem->value)>
                            {{ $statusItem->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('karyawan.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Karyawan" subtitle="Menampilkan maksimal 15 karyawan per halaman" :padding="false">
        <x-slot name="actions">
            <x-badge variant="navy">{{ $karyawan->total() }} karyawan</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Tidak ada data karyawan yang sesuai dengan filter.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Jabatan</th>
                    <th scope="col">No. Telepon</th>
                    <th scope="col">Tanggal Masuk</th>
                    <th scope="col" class="text-right">Gaji Pokok</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($karyawan as $item)
                @php
                    $statusVariant = match ($item->status) {
                        StatusKaryawan::Aktif => 'success',
                        StatusKaryawan::Cuti => 'warning',
                        StatusKaryawan::Nonaktif => 'neutral',
                    };
                @endphp
                <tr>
                    <td style="font-weight: 600;">{{ $item->nama }}</td>
                    <td>{{ $item->jabatan }}</td>
                    <td class="tabular-nums">{{ $item->telepon ?: '—' }}</td>
                    <td class="tabular-nums">{{ $item->tgl_masuk->format('d/m/Y') }}</td>
                    <td class="text-right tabular-nums" style="font-weight: 600;">{{ Rupiah::format($item->gaji_pokok) }}</td>
                    <td>
                        <x-badge :variant="$statusVariant">{{ $item->status->label() }}</x-badge>
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                data-edit-karyawan
                                data-update-url="{{ route('karyawan.update', $item) }}"
                                data-nama="{{ $item->nama }}"
                                data-jabatan="{{ $item->jabatan }}"
                                data-telepon="{{ $item->telepon ?? '' }}"
                                data-tgl-masuk="{{ $item->tgl_masuk->format('Y-m-d') }}"
                                data-gaji-pokok="{{ $item->gaji_pokok }}"
                                data-status="{{ $item->status->value }}"
                            >
                                Ubah
                            </button>

                            <button
                                type="button"
                                class="btn btn-danger btn-xs"
                                data-delete-karyawan
                                data-delete-url="{{ route('karyawan.destroy', $item) }}"
                                data-nama="{{ $item->nama }}"
                                data-jabatan="{{ $item->jabatan }}"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($karyawan->hasPages())
                <x-slot name="pagination">
                    {{ $karyawan->links('components.pagination') }}
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Tambah Karyawan --}}
    <x-modal name="tambah-karyawan" title="Tambah Karyawan Baru" maxWidth="lg" :show="$showCreateModal">
        <form method="POST" action="{{ route('karyawan.store') }}" class="form-stack">
            @csrf

            @include('karyawan._form-fields', [
                'mode' => 'create',
                'prefix' => 'create',
                'statusList' => $statusList,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Karyawan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Karyawan --}}
    <x-modal name="edit-karyawan" title="Ubah Data Karyawan" maxWidth="lg" :show="$showEditModal">
        <form id="form-edit-karyawan" method="POST" action="{{ old('_edit_action', '#') }}" class="form-stack">
            @csrf
            @method('PATCH')

            <input type="hidden" id="edit_action_input" name="_edit_action" value="{{ old('_edit_action', '') }}">

            @include('karyawan._form-fields', [
                'mode' => 'edit',
                'prefix' => 'edit',
                'statusList' => $statusList,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus Karyawan --}}
    <x-modal name="hapus-karyawan" title="Hapus Karyawan" maxWidth="sm">
        <form id="form-hapus-karyawan" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <p style="margin: 0;">
                Apakah Anda yakin ingin menghapus data karyawan <strong id="hapus_karyawan_nama_label">-</strong>?
            </p>
            <p id="hapus_karyawan_jabatan_label" class="text-muted" style="margin: 0;"></p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-danger-button>Ya, Hapus</x-danger-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const editBtn = event.target.closest('[data-edit-karyawan]');
                if (editBtn) {
                    const form = document.getElementById('form-edit-karyawan');
                    const updateUrl = editBtn.getAttribute('data-update-url');

                    form.setAttribute('action', updateUrl);
                    document.getElementById('edit_action_input').value = updateUrl;
                    document.getElementById('edit_nama').value = editBtn.getAttribute('data-nama') || '';
                    document.getElementById('edit_jabatan').value = editBtn.getAttribute('data-jabatan') || '';
                    document.getElementById('edit_telepon').value = editBtn.getAttribute('data-telepon') || '';
                    document.getElementById('edit_tgl_masuk').value = editBtn.getAttribute('data-tgl-masuk') || '';
                    document.getElementById('edit_gaji_pokok').value = editBtn.getAttribute('data-gaji-pokok') || '0';
                    document.getElementById('edit_status').value = editBtn.getAttribute('data-status') || 'aktif';

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-karyawan' }));
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-karyawan]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-karyawan');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_karyawan_nama_label').textContent = deleteBtn.getAttribute('data-nama');
                    document.getElementById('hapus_karyawan_jabatan_label').textContent = deleteBtn.getAttribute('data-jabatan');

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-karyawan' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
