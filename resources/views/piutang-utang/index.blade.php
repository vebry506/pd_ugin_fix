@use('App\Support\Rupiah')

@php
    $mode = old('_form_mode');
    $showPiutangBaru = $errors->any() && $mode === 'piutang_baru';
    $showPiutangCicilan = $errors->any() && $mode === 'piutang_cicilan';
    $showUtangBaru = $errors->any() && $mode === 'utang_baru';
    $showUtangBayar = $errors->any() && $mode === 'utang_bayar';
    $hasActiveFilters = collect($filters)->filter()->isNotEmpty();
    $selisih = $piutang['totals']['total_sisa'] - $utang['totals']['total_sisa'];
@endphp

<x-app-layout>
    <x-slot name="title">Piutang &amp; Utang</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Piutang &amp; Utang</h1>
            <p class="page-subtitle">Ringkasan tagihan pembeli dan kewajiban pemasok PD. Ugin Sugianto</p>
        </div>

        <div class="table-actions">
            <button type="button" class="btn btn-wood" data-modal-open="piutang-baru">
                + Piutang Baru
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="utang-baru">
                + Utang Baru
            </button>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->has('hapus'))
        <div class="alert alert-danger" role="alert">
            {{ $errors->first('hapus') }}
        </div>
    @endif

    <div class="stat-grid">
        <x-stat
            label="Total Sisa Piutang"
            :value="Rupiah::format($piutang['totals']['total_sisa'])"
            :trend="$pembeliAktif->count() . ' pembeli belum lunas'"
            tone="blue"
            icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Total Sisa Utang"
            :value="Rupiah::format($utang['totals']['total_sisa'])"
            :trend="$pemasokAktif->count() . ' pemasok belum lunas'"
            tone="red"
            icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
        />
        <x-stat
            label="Posisi Bersih (Piutang - Utang)"
            :value="Rupiah::format($selisih)"
            :trend="$selisih >= 0 ? 'Tagihan lebih besar dari utang' : 'Utang lebih besar dari tagihan'"
            :tone="$selisih >= 0 ? 'green' : 'wood'"
            icon="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"
        />
    </div>

    <x-card title="Filter & Pencarian" subtitle="Cari nama pembeli atau pemasok, atau saring berdasarkan status pelunasan">
        <form method="GET" action="{{ route('piutang-utang.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_q" value="Nama Pembeli / Pemasok" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Cari nama..." />
            </div>

            <div class="form-group">
                <x-input-label for="filter_status" value="Status Pelunasan" />
                <select id="filter_status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="belum_lunas" @selected($filters['status'] === 'belum_lunas')>Belum Lunas</option>
                    <option value="lunas" @selected($filters['status'] === 'lunas')>Lunas</option>
                </select>
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('piutang-utang.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Ringkasan Piutang per Pembeli --}}
    <x-card title="Ringkasan Piutang per Pembeli" subtitle="Klik nama pembeli untuk melihat riwayat piutang dan cicilan diterima" :padding="false">
        <x-slot name="actions">
            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="piutang-baru">+ Piutang Baru</button>
            <button type="button" class="btn btn-wood btn-sm" data-modal-open="cicilan-piutang" @if ($pembeliAktif->isEmpty()) disabled @endif>
                + Catat Cicilan
            </button>
        </x-slot>

        <x-table :striped="true" empty="Belum ada data piutang pembeli.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Pembeli</th>
                    <th scope="col" class="text-right">Total Piutang</th>
                    <th scope="col" class="text-right">Total Cicilan</th>
                    <th scope="col" class="text-right">Sisa Piutang</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($piutang['items'] as $row)
                <tr>
                    <td>
                        <a href="{{ route('piutang-utang.piutang.show', ['nama' => $row->nama]) }}" class="link-subtle" style="font-weight: 600; text-decoration: none;">
                            {{ $row->nama }}
                        </a>
                        <span class="table-sub">Terakhir: {{ \Carbon\CarbonImmutable::parse($row->terakhir_tanggal)->format('d/m/Y') }}</span>
                    </td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($row->total_pokok) }}</td>
                    <td class="text-right tabular-nums amount-masuk">{{ Rupiah::format($row->total_bayar) }}</td>
                    <td class="text-right tabular-nums" style="font-weight: 700;">{{ Rupiah::format($row->total_sisa) }}</td>
                    <td>
                        @if ($row->total_sisa <= 0)
                            <x-badge variant="success">Lunas</x-badge>
                        @else
                            <x-badge variant="warning">Belum Lunas</x-badge>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            <a href="{{ route('piutang-utang.piutang.show', ['nama' => $row->nama]) }}" class="btn btn-secondary btn-xs">
                                Riwayat
                            </a>
                            @if ($row->total_sisa > 0)
                                <button
                                    type="button"
                                    class="btn btn-wood btn-xs"
                                    data-open-cicilan
                                    data-nama="{{ $row->nama }}"
                                    data-sisa="{{ $row->total_sisa }}"
                                >
                                    Cicil
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($piutang['items']->isNotEmpty())
                <tr style="background: rgba(14, 42, 71, 0.08); font-weight: 700;">
                    <td>Total Keseluruhan Piutang</td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($piutang['totals']['total_pokok']) }}</td>
                    <td class="text-right tabular-nums amount-masuk">{{ Rupiah::format($piutang['totals']['total_bayar']) }}</td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($piutang['totals']['total_sisa']) }}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </x-table>
    </x-card>

    {{-- Ringkasan Utang per Pemasok --}}
    <x-card title="Ringkasan Utang per Pemasok" subtitle="Klik nama pemasok untuk melihat riwayat utang dan pembayaran" :padding="false">
        <x-slot name="actions">
            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="utang-baru">+ Utang Baru</button>
            <button type="button" class="btn btn-primary btn-sm" data-modal-open="bayar-utang" @if ($pemasokAktif->isEmpty()) disabled @endif>
                + Catat Pembayaran
            </button>
        </x-slot>

        <x-table :striped="true" empty="Belum ada data utang pemasok.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Pemasok</th>
                    <th scope="col" class="text-right">Total Utang</th>
                    <th scope="col" class="text-right">Total Pembayaran</th>
                    <th scope="col" class="text-right">Sisa Utang</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($utang['items'] as $row)
                <tr>
                    <td>
                        <a href="{{ route('piutang-utang.utang.show', ['nama' => $row->nama]) }}" class="link-subtle" style="font-weight: 600; text-decoration: none;">
                            {{ $row->nama }}
                        </a>
                        <span class="table-sub">Terakhir: {{ \Carbon\CarbonImmutable::parse($row->terakhir_tanggal)->format('d/m/Y') }}</span>
                    </td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($row->total_pokok) }}</td>
                    <td class="text-right tabular-nums amount-keluar">{{ Rupiah::format($row->total_bayar) }}</td>
                    <td class="text-right tabular-nums" style="font-weight: 700;">{{ Rupiah::format($row->total_sisa) }}</td>
                    <td>
                        @if ($row->total_sisa <= 0)
                            <x-badge variant="success">Lunas</x-badge>
                        @else
                            <x-badge variant="danger">Belum Lunas</x-badge>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            <a href="{{ route('piutang-utang.utang.show', ['nama' => $row->nama]) }}" class="btn btn-secondary btn-xs">
                                Riwayat
                            </a>
                            @if ($row->total_sisa > 0)
                                <button
                                    type="button"
                                    class="btn btn-primary btn-xs"
                                    data-open-bayar-utang
                                    data-nama="{{ $row->nama }}"
                                    data-sisa="{{ $row->total_sisa }}"
                                >
                                    Bayar
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($utang['items']->isNotEmpty())
                <tr style="background: rgba(14, 42, 71, 0.08); font-weight: 700;">
                    <td>Total Keseluruhan Utang</td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($utang['totals']['total_pokok']) }}</td>
                    <td class="text-right tabular-nums amount-keluar">{{ Rupiah::format($utang['totals']['total_bayar']) }}</td>
                    <td class="text-right tabular-nums">{{ Rupiah::format($utang['totals']['total_sisa']) }}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Piutang Baru --}}
    <x-modal name="piutang-baru" title="Catat Piutang Baru" maxWidth="md" :show="$showPiutangBaru">
        <form method="POST" action="{{ route('piutang-utang.piutang.store') }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="piutang_baru">
            <input type="hidden" name="jenis_entri" value="baru">

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="pb_tanggal" value="Tanggal *" />
                    <x-text-input id="pb_tanggal" type="date" name="tanggal" :value="$showPiutangBaru ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showPiutangBaru) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="pb_jumlah" value="Jumlah Piutang (Rp) *" />
                    <x-text-input id="pb_jumlah" type="number" name="jumlah" min="1" step="1" placeholder="Contoh: 3000000" :value="$showPiutangBaru ? old('jumlah') : ''" required />
                    @if ($showPiutangBaru) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            <div class="form-group">
                <x-input-label for="pb_nama" value="Nama Pembeli *" />
                <x-text-input id="pb_nama" type="text" name="nama_pembeli" list="daftar-pembeli-list" maxlength="150" placeholder="Nama pelanggan / proyek..." :value="$showPiutangBaru ? old('nama_pembeli') : ''" required />
                <datalist id="daftar-pembeli-list">
                    @foreach ($semuaPembeli as $namaPembeli)
                        <option value="{{ $namaPembeli }}"></option>
                    @endforeach
                </datalist>
                @if ($showPiutangBaru) <x-input-error :messages="$errors->get('nama_pembeli')" /> @endif
            </div>

            <div class="form-group">
                <x-input-label for="pb_keterangan" value="Keterangan (Opsional)" />
                <x-text-input id="pb_keterangan" type="text" name="keterangan" maxlength="255" placeholder="Contoh: Penjualan kredit kayu meranti" :value="$showPiutangBaru ? old('keterangan') : ''" />
                @if ($showPiutangBaru) <x-input-error :messages="$errors->get('keterangan')" /> @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Piutang</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Catat Cicilan Piutang --}}
    <x-modal name="cicilan-piutang" title="Catat Cicilan Piutang Diterima" maxWidth="md" :show="$showPiutangCicilan">
        <form method="POST" action="{{ route('piutang-utang.piutang.store') }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="piutang_cicilan">
            <input type="hidden" name="jenis_entri" value="cicilan">

            <div class="alert alert-info" style="margin-bottom: 0;">
                Cicilan yang dicatat akan otomatis menambah <strong>Kas Masuk (kategori Piutang)</strong>.
            </div>

            <div class="form-group">
                <x-input-label for="cp_nama" value="Pilih Pembeli *" />
                <select id="cp_nama" name="nama_pembeli" class="form-control" required>
                    <option value="">-- Pilih Pembeli --</option>
                    @foreach ($pembeliAktif as $pembeli)
                        <option value="{{ $pembeli->nama }}" data-sisa="{{ $pembeli->total_sisa }}" @selected($showPiutangCicilan && old('nama_pembeli') === $pembeli->nama)>
                            {{ $pembeli->nama }} (Sisa: {{ Rupiah::format($pembeli->total_sisa) }})
                        </option>
                    @endforeach
                </select>
                @if ($showPiutangCicilan) <x-input-error :messages="$errors->get('nama_pembeli')" /> @endif
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="cp_tanggal" value="Tanggal Terima *" />
                    <x-text-input id="cp_tanggal" type="date" name="tanggal" :value="$showPiutangCicilan ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showPiutangCicilan) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="cp_jumlah" value="Nominal Cicilan (Rp) *" />
                    <x-text-input id="cp_jumlah" type="number" name="jumlah" min="1" step="1" placeholder="Contoh: 2000000" :value="$showPiutangCicilan ? old('jumlah') : ''" required />
                    @if ($showPiutangCicilan) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            <div class="form-group">
                <x-input-label for="cp_keterangan" value="Keterangan (Opsional)" />
                <x-text-input id="cp_keterangan" type="text" name="keterangan" maxlength="255" placeholder="Contoh: Cicilan tahap 1 via transfer" :value="$showPiutangCicilan ? old('keterangan') : ''" />
                @if ($showPiutangCicilan) <x-input-error :messages="$errors->get('keterangan')" /> @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Cicilan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Utang Baru --}}
    <x-modal name="utang-baru" title="Catat Utang Baru" maxWidth="md" :show="$showUtangBaru">
        <form method="POST" action="{{ route('piutang-utang.utang.store') }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="utang_baru">
            <input type="hidden" name="jenis_entri" value="baru">

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="ub_tanggal" value="Tanggal *" />
                    <x-text-input id="ub_tanggal" type="date" name="tanggal" :value="$showUtangBaru ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showUtangBaru) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="ub_jumlah" value="Jumlah Utang (Rp) *" />
                    <x-text-input id="ub_jumlah" type="number" name="jumlah" min="1" step="1" placeholder="Contoh: 5000000" :value="$showUtangBaru ? old('jumlah') : ''" required />
                    @if ($showUtangBaru) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            <div class="form-group">
                <x-input-label for="ub_nama" value="Nama Pemasok *" />
                <x-text-input id="ub_nama" type="text" name="nama_pemasok" list="daftar-pemasok-list" maxlength="150" placeholder="Nama pemasok / toko..." :value="$showUtangBaru ? old('nama_pemasok') : ''" required />
                <datalist id="daftar-pemasok-list">
                    @foreach ($semuaPemasok as $namaPemasok)
                        <option value="{{ $namaPemasok }}"></option>
                    @endforeach
                </datalist>
                @if ($showUtangBaru) <x-input-error :messages="$errors->get('nama_pemasok')" /> @endif
            </div>

            <div class="form-group">
                <x-input-label for="ub_keterangan" value="Keterangan (Opsional)" />
                <x-text-input id="ub_keterangan" type="text" name="keterangan" maxlength="255" placeholder="Contoh: Pembelian kayu jati tempo 30 hari" :value="$showUtangBaru ? old('keterangan') : ''" />
                @if ($showUtangBaru) <x-input-error :messages="$errors->get('keterangan')" /> @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Utang</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Catat Pembayaran Utang --}}
    <x-modal name="bayar-utang" title="Catat Pembayaran Utang ke Pemasok" maxWidth="md" :show="$showUtangBayar">
        <form method="POST" action="{{ route('piutang-utang.utang.store') }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="utang_bayar">
            <input type="hidden" name="jenis_entri" value="bayar">

            <div class="alert alert-info" style="margin-bottom: 0;">
                Pembayaran yang dicatat akan otomatis mengurangi kas sebagai <strong>Kas Keluar</strong>.
            </div>

            <div class="form-group">
                <x-input-label for="bu_nama" value="Pilih Pemasok *" />
                <select id="bu_nama" name="nama_pemasok" class="form-control" required>
                    <option value="">-- Pilih Pemasok --</option>
                    @foreach ($pemasokAktif as $pemasok)
                        <option value="{{ $pemasok->nama }}" data-sisa="{{ $pemasok->total_sisa }}" @selected($showUtangBayar && old('nama_pemasok') === $pemasok->nama)>
                            {{ $pemasok->nama }} (Sisa: {{ Rupiah::format($pemasok->total_sisa) }})
                        </option>
                    @endforeach
                </select>
                @if ($showUtangBayar) <x-input-error :messages="$errors->get('nama_pemasok')" /> @endif
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="bu_tanggal" value="Tanggal Bayar *" />
                    <x-text-input id="bu_tanggal" type="date" name="tanggal" :value="$showUtangBayar ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showUtangBayar) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="bu_jumlah" value="Nominal Bayar (Rp) *" />
                    <x-text-input id="bu_jumlah" type="number" name="jumlah" min="1" step="1" placeholder="Contoh: 1500000" :value="$showUtangBayar ? old('jumlah') : ''" required />
                    @if ($showUtangBayar) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="bu_kategori" value="Kategori Kas Keluar" />
                    <select id="bu_kategori" name="kategori" class="form-control">
                        @foreach (['Pembelian stok', 'Operasional', 'Lainnya'] as $kat)
                            <option value="{{ $kat }}" @selected($showUtangBayar ? old('kategori') === $kat : $kat === 'Pembelian stok')>
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <x-input-label for="bu_keterangan" value="Keterangan (Opsional)" />
                    <x-text-input id="bu_keterangan" type="text" name="keterangan" maxlength="255" placeholder="Contoh: Pelunasan faktur" :value="$showUtangBayar ? old('keterangan') : ''" />
                    @if ($showUtangBayar) <x-input-error :messages="$errors->get('keterangan')" /> @endif
                </div>
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Pembayaran</x-primary-button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const cicilBtn = event.target.closest('[data-open-cicilan]');
                if (cicilBtn) {
                    const select = document.getElementById('cp_nama');
                    if (select) {
                        select.value = cicilBtn.getAttribute('data-nama') || '';
                    }
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'cicilan-piutang' }));
                    return;
                }

                const bayarBtn = event.target.closest('[data-open-bayar-utang]');
                if (bayarBtn) {
                    const select = document.getElementById('bu_nama');
                    if (select) {
                        select.value = bayarBtn.getAttribute('data-nama') || '';
                    }
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'bayar-utang' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
