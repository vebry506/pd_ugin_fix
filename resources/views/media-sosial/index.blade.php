@use('App\Enums\StatusKonten')

@php
    $showCreateModal = $errors->any() && old('_form_mode') === 'create';
    $showEditModal = $errors->any() && old('_form_mode') === 'edit';
    $hasActiveFilters = ! empty($filters['platform']) || ! empty($filters['status']) || ! empty($filters['q']) || $bulan !== now()->format('Y-m');
@endphp

<x-app-layout>
    <x-slot name="title">Media Sosial</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Konten Media Sosial</h1>
            <p class="page-subtitle">Perencanaan &amp; kalender konten periode {{ $bulanLabel }} &bull; PD. Ugin Sugianto</p>
        </div>

        <button type="button" class="btn btn-wood" data-modal-open="tambah-konten">
            + Tambah Konten
        </button>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Ide"
            :value="number_format($ringkasan['ide'], 0, ',', '.') . ' konten'"
            :trend="'Bulan ' . $bulanLabel"
            tone="navy"
            icon="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"
        />
        <x-stat
            label="Dijadwalkan"
            :value="number_format($ringkasan['dijadwalkan'], 0, ',', '.') . ' konten'"
            :trend="'Bulan ' . $bulanLabel"
            tone="wood"
            icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
        />
        <x-stat
            label="Terbit"
            :value="number_format($ringkasan['terbit'], 0, ',', '.') . ' konten'"
            :trend="'Bulan ' . $bulanLabel"
            tone="green"
            icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Total Jangkauan Bulan Ini"
            :value="number_format($ringkasan['total_jangkauan'], 0, ',', '.')"
            :trend="'Akumulasi jangkauan ' . $bulanLabel"
            tone="blue"
            icon="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
        />
    </div>

    <x-card title="Filter Konten" subtitle="Saring berdasarkan bulan, platform, status, atau judul konten">
        <form method="GET" action="{{ route('media-sosial.index') }}" class="filter-form">
            <input type="hidden" name="tampilan" id="filter_tampilan_input" value="{{ $tampilan }}">

            <div class="form-group">
                <x-input-label for="filter_bulan" value="Bulan" />
                <x-text-input id="filter_bulan" type="month" name="bulan" :value="$bulan" />
            </div>

            <div class="form-group">
                <x-input-label for="filter_platform" value="Platform" />
                <select id="filter_platform" name="platform" class="form-control">
                    <option value="">Semua Platform</option>
                    @foreach ($platforms as $plat)
                        <option value="{{ $plat }}" @selected($filters['platform'] === $plat)>
                            {{ $plat }}
                        </option>
                    @endforeach
                </select>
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

            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian Judul" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Cari judul konten..." />
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('media-sosial.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Jadwal & Daftar Konten — {{ $bulanLabel }}" subtitle="Beralih antara tampilan tabel dan kalender bulanan" :padding="false">
        <x-slot name="actions">
            <div class="view-tabs" role="tablist" aria-label="Pilih Tampilan Konten">
                <button
                    type="button"
                    role="tab"
                    class="view-tab {{ $tampilan === 'tabel' ? 'is-active' : '' }}"
                    data-switch-view="tabel"
                    aria-selected="{{ $tampilan === 'tabel' ? 'true' : 'false' }}"
                >
                    Tabel
                </button>
                <button
                    type="button"
                    role="tab"
                    class="view-tab {{ $tampilan === 'kalender' ? 'is-active' : '' }}"
                    data-switch-view="kalender"
                    aria-selected="{{ $tampilan === 'kalender' ? 'true' : 'false' }}"
                >
                    Kalender
                </button>
            </div>

            <x-badge variant="navy">{{ $konten->count() }} konten</x-badge>
        </x-slot>

        {{-- Tampilan Tabel --}}
        <div id="panel-tabel" @if ($tampilan !== 'tabel') hidden @endif>
            <x-table :striped="true" :colspan="7" empty="Belum ada konten media sosial pada bulan dan filter ini.">
                <x-slot name="head">
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Platform</th>
                        <th scope="col">Judul Konten</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Jangkauan</th>
                        <th scope="col">Tautan</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </x-slot>

                @foreach ($konten as $item)
                    @php
                        $statusVariant = match ($item->status) {
                            StatusKonten::Rencana => 'neutral',
                            StatusKonten::Terjadwal => 'warning',
                            StatusKonten::Terbit => 'success',
                        };
                    @endphp
                    <tr>
                        <td class="tabular-nums">{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td>
                            <x-badge variant="blue">{{ $item->platform }}</x-badge>
                        </td>
                        <td style="font-weight: 600;">{{ $item->judul }}</td>
                        <td>
                            <x-badge :variant="$statusVariant">{{ $item->status->label() }}</x-badge>
                        </td>
                        <td class="text-right tabular-nums">{{ number_format($item->jangkauan, 0, ',', '.') }}</td>
                        <td>
                            @if ($item->link)
                                <a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer" class="link-subtle">
                                    Buka Link
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-xs"
                                    data-edit-konten
                                    data-update-url="{{ route('media-sosial.update', $item) }}"
                                    data-tanggal="{{ $item->tanggal->format('Y-m-d') }}"
                                    data-platform="{{ $item->platform }}"
                                    data-judul="{{ $item->judul }}"
                                    data-status="{{ $item->status->value }}"
                                    data-jangkauan="{{ $item->jangkauan }}"
                                    data-link="{{ $item->link ?? '' }}"
                                >
                                    Ubah
                                </button>

                                <button
                                    type="button"
                                    class="btn btn-danger btn-xs"
                                    data-delete-konten
                                    data-delete-url="{{ route('media-sosial.destroy', $item) }}"
                                    data-judul="{{ $item->judul }}"
                                    data-platform="{{ $item->platform }}"
                                >
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        {{-- Tampilan Kalender Bulanan Sederhana (CSS Grid) --}}
        <div id="panel-kalender" class="calendar-wrap" @if ($tampilan !== 'kalender') hidden @endif>
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; gap: 0.5rem; flex-wrap: wrap;">
                <a
                    href="{{ route('media-sosial.index', array_merge($filters, ['bulan' => $prevBulan, 'tampilan' => 'kalender'])) }}"
                    class="btn btn-secondary btn-sm"
                >
                    &larr; Bulan Sebelumnya
                </a>
                <strong style="font-size: 1rem;">{{ $bulanLabel }}</strong>
                <a
                    href="{{ route('media-sosial.index', array_merge($filters, ['bulan' => $nextBulan, 'tampilan' => 'kalender'])) }}"
                    class="btn btn-secondary btn-sm"
                >
                    Bulan Berikutnya &rarr;
                </a>
            </div>

            <div class="calendar-grid">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                    <div class="calendar-weekday">{{ $hari }}</div>
                @endforeach

                @foreach ($kalenderCells as $cell)
                    @if ($cell['day'] === null)
                        <div class="calendar-cell is-empty" aria-hidden="true"></div>
                    @else
                        <div class="calendar-cell {{ $cell['isToday'] ? 'is-today' : '' }}" data-date="{{ $cell['date'] }}">
                            <div class="calendar-day-num">
                                <span>{{ $cell['day'] }}</span>
                                @if ($cell['isToday'])
                                    <x-badge variant="blue">Hari ini</x-badge>
                                @endif
                            </div>

                            <div class="calendar-events">
                                @foreach ($cell['items'] as $event)
                                    <button
                                        type="button"
                                        class="calendar-event status-{{ $event->status->value }}"
                                        title="{{ $event->platform }} — {{ $event->judul }} ({{ $event->status->label() }})"
                                        data-edit-konten
                                        data-update-url="{{ route('media-sosial.update', $event) }}"
                                        data-tanggal="{{ $event->tanggal->format('Y-m-d') }}"
                                        data-platform="{{ $event->platform }}"
                                        data-judul="{{ $event->judul }}"
                                        data-status="{{ $event->status->value }}"
                                        data-jangkauan="{{ $event->jangkauan }}"
                                        data-link="{{ $event->link ?? '' }}"
                                    >
                                        <span class="calendar-event-platform">{{ $event->platform }} &bull; {{ $event->status->label() }}</span>
                                        <span class="calendar-event-title">{{ $event->judul }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </x-card>

    {{-- Modal Tambah Konten --}}
    <x-modal name="tambah-konten" title="Tambah Konten Media Sosial" maxWidth="lg" :show="$showCreateModal">
        <form method="POST" action="{{ route('media-sosial.store') }}" class="form-stack">
            @csrf

            @include('media-sosial._form-fields', [
                'mode' => 'create',
                'prefix' => 'create',
                'platforms' => $platforms,
                'statusList' => $statusList,
                'tampilan' => $tampilan,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Konten</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Konten --}}
    <x-modal name="edit-konten" title="Ubah Konten Media Sosial" maxWidth="lg" :show="$showEditModal">
        <form id="form-edit-konten" method="POST" action="{{ old('_edit_action', '#') }}" class="form-stack">
            @csrf
            @method('PATCH')

            <input type="hidden" id="edit_action_input" name="_edit_action" value="{{ old('_edit_action', '') }}">

            @include('media-sosial._form-fields', [
                'mode' => 'edit',
                'prefix' => 'edit',
                'platforms' => $platforms,
                'statusList' => $statusList,
                'tampilan' => $tampilan,
            ])

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Perubahan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus Konten --}}
    <x-modal name="hapus-konten" title="Hapus Konten" maxWidth="sm">
        <form id="form-hapus-konten" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <input type="hidden" name="_tampilan" class="tampilan-hidden-input" value="{{ $tampilan }}">

            <p style="margin: 0;">
                Apakah Anda yakin ingin menghapus konten <strong id="hapus_konten_judul_label">-</strong> (<span id="hapus_konten_platform_label">-</span>)?
            </p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-danger-button>Ya, Hapus</x-danger-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            function setActiveView(view) {
                const tabelPanel = document.getElementById('panel-tabel');
                const kalenderPanel = document.getElementById('panel-kalender');
                const filterInput = document.getElementById('filter_tampilan_input');

                if (!tabelPanel || !kalenderPanel) {
                    return;
                }

                const isKalender = view === 'kalender';
                tabelPanel.hidden = isKalender;
                kalenderPanel.hidden = !isKalender;

                if (filterInput) {
                    filterInput.value = view;
                }

                document.querySelectorAll('.tampilan-hidden-input').forEach((input) => {
                    input.value = view;
                });

                document.querySelectorAll('[data-switch-view]').forEach((btn) => {
                    const active = btn.getAttribute('data-switch-view') === view;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.set('tampilan', view);
                window.history.replaceState(null, '', currentUrl.toString());
            }

            document.addEventListener('click', (event) => {
                const tabBtn = event.target.closest('[data-switch-view]');
                if (tabBtn) {
                    setActiveView(tabBtn.getAttribute('data-switch-view'));
                    return;
                }

                const editBtn = event.target.closest('[data-edit-konten]');
                if (editBtn) {
                    const form = document.getElementById('form-edit-konten');
                    const updateUrl = editBtn.getAttribute('data-update-url');

                    form.setAttribute('action', updateUrl);
                    document.getElementById('edit_action_input').value = updateUrl;
                    document.getElementById('edit_tanggal').value = editBtn.getAttribute('data-tanggal') || '';
                    document.getElementById('edit_platform').value = editBtn.getAttribute('data-platform') || '';
                    document.getElementById('edit_judul').value = editBtn.getAttribute('data-judul') || '';
                    document.getElementById('edit_status').value = editBtn.getAttribute('data-status') || 'rencana';
                    document.getElementById('edit_jangkauan').value = editBtn.getAttribute('data-jangkauan') || '0';
                    document.getElementById('edit_link').value = editBtn.getAttribute('data-link') || '';

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-konten' }));
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-konten]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-konten');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_konten_judul_label').textContent = deleteBtn.getAttribute('data-judul');
                    document.getElementById('hapus_konten_platform_label').textContent = deleteBtn.getAttribute('data-platform');

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-konten' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
