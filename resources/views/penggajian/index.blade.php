@use('App\Enums\StatusGaji')
@use('App\Support\Rupiah')

@php
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
    $hasActiveFilters = ! empty($filters['status']) || ! empty($filters['q']) || $periode !== now()->format('Y-m');
@endphp

<x-app-layout>
    <x-slot name="title">Penggajian</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Penggajian Karyawan</h1>
            <p class="page-subtitle">Periode {{ $periodeLabel }} &bull; PD. Ugin Sugianto</p>
        </div>

        <form method="POST" action="{{ route('penggajian.generate') }}">
            @csrf
            <input type="hidden" name="periode" value="{{ $periode }}">
            <button type="submit" class="btn btn-wood">
                Generate Gaji Bulan Ini
            </button>
        </form>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->has('gaji'))
        <div class="alert alert-danger" role="alert">
            {{ $errors->first('gaji') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Total Gaji ({{ $periodeLabel }})"
            :value="Rupiah::format($ringkasan['total_nominal'])"
            :trend="($ringkasan['jumlah_dibayar'] + $ringkasan['jumlah_belum']) . ' karyawan terdaftar'"
            tone="navy"
            icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
        />
        <x-stat
            label="Sudah Dibayar"
            :value="Rupiah::format($ringkasan['sudah_dibayar'])"
            :trend="$ringkasan['jumlah_dibayar'] . ' karyawan dibayar'"
            tone="green"
            icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Belum Dibayar"
            :value="Rupiah::format($ringkasan['belum_dibayar'])"
            :trend="$ringkasan['jumlah_belum'] . ' karyawan menunggu'"
            tone="wood"
            icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
        />
    </div>

    <x-card title="Filter Periode & Pencarian" subtitle="Pilih bulan penggajian atau saring berdasarkan status pembayaran">
        <form method="GET" action="{{ route('penggajian.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_periode" value="Periode Bulan" />
                <x-text-input id="filter_periode" type="month" name="periode" :value="$periode" />
            </div>

            <div class="form-group">
                <x-input-label for="filter_status" value="Status Pembayaran" />
                <select id="filter_status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach ($statusList as $statusItem)
                        <option value="{{ $statusItem->value }}" @selected($filters['status'] === $statusItem->value)>
                            {{ $statusItem->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian Karyawan" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Nama atau jabatan..." />
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('penggajian.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Penggajian — {{ $periodeLabel }}" subtitle="Gunakan tombol Edit untuk mengatur tunjangan dan potongan, lalu Tandai Dibayar untuk mencatat transaksi kas" :padding="false">
        <x-slot name="actions">
            <x-badge variant="navy">{{ $daftarGaji->total() }} data</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Belum ada data gaji pada periode ini. Klik 'Generate Gaji Bulan Ini' untuk membuat daftar gaji karyawan aktif.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Karyawan</th>
                    <th scope="col" class="text-right">Gaji Pokok</th>
                    <th scope="col" class="text-right">Tunjangan</th>
                    <th scope="col" class="text-right">Potongan</th>
                    <th scope="col" class="text-right">Total Diterima</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($daftarGaji as $item)
                @php
                    $isDibayar = $item->status === StatusGaji::Dibayar;
                @endphp
                <tr>
                    <td>
                        <span style="font-weight: 600;">{{ $item->karyawan?->nama ?? '-' }}</span>
                        @if ($item->karyawan)
                            <span class="table-sub">{{ $item->karyawan->jabatan }}</span>
                        @endif
                    </td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($item->pokok) }}</td>
                    <td class="text-right tabular-nums amount-masuk">+ {{ Rupiah::format($item->tunjangan) }}</td>
                    <td class="text-right tabular-nums amount-keluar">- {{ Rupiah::format($item->potongan) }}</td>
                    <td class="text-right tabular-nums" style="font-weight: 700;">{{ Rupiah::format($item->total) }}</td>
                    <td>
                        @if ($isDibayar)
                            <x-badge variant="success">Dibayar</x-badge>
                            @if ($item->transaksi)
                                <span class="table-sub">
                                    Kas:
                                    <a href="{{ route('transaksi.index', ['q' => $item->transaksi->no_bukti]) }}" class="mono-code link-subtle">
                                        {{ $item->transaksi->no_bukti }}
                                    </a>
                                </span>
                            @endif
                        @else
                            <x-badge variant="warning">Belum Dibayar</x-badge>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                data-edit-gaji
                                data-update-url="{{ route('penggajian.update', $item) }}"
                                data-nama="{{ $item->karyawan?->nama ?? '-' }}"
                                data-jabatan="{{ $item->karyawan?->jabatan ?? '-' }}"
                                data-periode="{{ $periodeLabel }}"
                                data-pokok="{{ $item->pokok }}"
                                data-tunjangan="{{ $item->tunjangan }}"
                                data-potongan="{{ $item->potongan }}"
                            >
                                Edit
                            </button>

                            <form method="POST" action="{{ route('penggajian.status', $item) }}" class="inline-form">
                                @csrf
                                @method('PATCH')
                                @if ($isDibayar)
                                    <input type="hidden" name="status" value="{{ StatusGaji::Draft->value }}">
                                    <button type="submit" class="btn btn-secondary btn-xs">
                                        Kembalikan Belum
                                    </button>
                                @else
                                    <input type="hidden" name="status" value="{{ StatusGaji::Dibayar->value }}">
                                    <button type="submit" class="btn btn-primary btn-xs">
                                        Tandai Dibayar
                                    </button>
                                @endif
                            </form>

                            <a href="{{ route('penggajian.slip', $item) }}" class="btn btn-wood btn-xs">
                                Slip PDF
                            </a>

                            <button
                                type="button"
                                class="btn btn-danger btn-xs"
                                data-delete-gaji
                                data-delete-url="{{ route('penggajian.destroy', $item) }}"
                                data-nama="{{ $item->karyawan?->nama ?? '-' }}"
                                data-periode="{{ $periodeLabel }}"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($daftarGaji->hasPages())
                <x-slot name="pagination">
                    {{ $daftarGaji->links('components.pagination') }}
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Edit Tunjangan & Potongan --}}
    <x-modal name="edit-gaji" title="Edit Komponen Gaji" maxWidth="md" :show="$showEditModal">
        <form id="form-edit-gaji" method="POST" action="{{ old('_edit_action', '#') }}" class="form-stack">
            @csrf
            @method('PATCH')

            <input type="hidden" name="_form_mode" value="edit">
            <input type="hidden" id="edit_gaji_action_input" name="_edit_action" value="{{ old('_edit_action', '') }}">
            <input type="hidden" id="edit_gaji_nama_hidden" name="_edit_nama" value="{{ old('_edit_nama', '-') }}">
            <input type="hidden" id="edit_gaji_pokok_hidden" name="_edit_pokok" value="{{ old('_edit_pokok', '0') }}">

            <div class="alert alert-info" style="margin-bottom: 0;">
                Karyawan: <strong id="edit_gaji_nama_label">{{ old('_edit_nama', '-') }}</strong>
                &bull; Gaji Pokok: <strong id="edit_gaji_pokok_label">{{ Rupiah::format((int) old('_edit_pokok', 0)) }}</strong>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="edit_tunjangan" value="Tunjangan (Rp) *" />
                    <x-text-input
                        id="edit_tunjangan"
                        type="number"
                        name="tunjangan"
                        min="0"
                        step="1"
                        :value="$showEditModal ? old('tunjangan', 0) : 0"
                        required
                    />
                    @if ($showEditModal)
                        <x-input-error :messages="$errors->get('tunjangan')" />
                    @endif
                </div>

                <div class="form-group">
                    <x-input-label for="edit_potongan" value="Potongan (Rp) *" />
                    <x-text-input
                        id="edit_potongan"
                        type="number"
                        name="potongan"
                        min="0"
                        step="1"
                        :value="$showEditModal ? old('potongan', 0) : 0"
                        required
                    />
                    @if ($showEditModal)
                        <x-input-error :messages="$errors->get('potongan')" />
                    @endif
                </div>
            </div>

            <div class="alert alert-success" style="margin-bottom: 0;">
                Perkiraan Total Diterima: <strong id="edit_gaji_total_preview">{{ Rupiah::format((int) old('_edit_pokok', 0) + (int) old('tunjangan', 0) - (int) old('potongan', 0)) }}</strong>
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus Gaji --}}
    <x-modal name="hapus-gaji" title="Hapus Data Gaji" maxWidth="sm">
        <form id="form-hapus-gaji" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <p style="margin: 0;">
                Hapus data gaji <strong id="hapus_gaji_nama_label">-</strong> untuk periode <strong id="hapus_gaji_periode_label">-</strong>?
            </p>
            <p class="text-muted" style="margin: 0;">
                Jika gaji sudah berstatus Dibayar, transaksi kas terkait juga akan dibatalkan.
            </p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-danger-button>Ya, Hapus</x-danger-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            function formatRupiahJs(amount) {
                const prefix = amount < 0 ? '-Rp ' : 'Rp ';
                return prefix + Math.abs(Math.trunc(amount)).toLocaleString('id-ID');
            }

            function updateGajiTotalPreview() {
                const pokok = parseInt(document.getElementById('edit_gaji_pokok_hidden')?.value || '0', 10) || 0;
                const tunjangan = parseInt(document.getElementById('edit_tunjangan')?.value || '0', 10) || 0;
                const potongan = parseInt(document.getElementById('edit_potongan')?.value || '0', 10) || 0;
                const previewEl = document.getElementById('edit_gaji_total_preview');
                if (previewEl) {
                    previewEl.textContent = formatRupiahJs(pokok + tunjangan - potongan);
                }
            }

            document.getElementById('edit_tunjangan')?.addEventListener('input', updateGajiTotalPreview);
            document.getElementById('edit_potongan')?.addEventListener('input', updateGajiTotalPreview);

            document.addEventListener('click', (event) => {
                const editBtn = event.target.closest('[data-edit-gaji]');
                if (editBtn) {
                    const form = document.getElementById('form-edit-gaji');
                    const updateUrl = editBtn.getAttribute('data-update-url');
                    const nama = editBtn.getAttribute('data-nama') || '-';
                    const pokok = parseInt(editBtn.getAttribute('data-pokok') || '0', 10) || 0;

                    form.setAttribute('action', updateUrl);
                    document.getElementById('edit_gaji_action_input').value = updateUrl;
                    document.getElementById('edit_gaji_nama_hidden').value = nama;
                    document.getElementById('edit_gaji_nama_label').textContent = nama;
                    document.getElementById('edit_gaji_pokok_hidden').value = String(pokok);
                    document.getElementById('edit_gaji_pokok_label').textContent = formatRupiahJs(pokok);

                    document.getElementById('edit_tunjangan').value = editBtn.getAttribute('data-tunjangan') || '0';
                    document.getElementById('edit_potongan').value = editBtn.getAttribute('data-potongan') || '0';
                    updateGajiTotalPreview();

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-gaji' }));
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-gaji]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-gaji');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_gaji_nama_label').textContent = deleteBtn.getAttribute('data-nama');
                    document.getElementById('hapus_gaji_periode_label').textContent = deleteBtn.getAttribute('data-periode');

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-gaji' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
