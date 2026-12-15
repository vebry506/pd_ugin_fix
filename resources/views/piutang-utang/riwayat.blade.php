@use('App\Support\Rupiah')

@php
    $isPiutang = $tipe === 'piutang';
    $labelPihak = $isPiutang ? 'Pembeli' : 'Pemasok';
    $labelJudul = $isPiutang ? 'Riwayat Piutang' : 'Riwayat Utang';
    $labelBaru = $isPiutang ? 'Piutang Baru' : 'Utang Baru';
    $labelBayar = $isPiutang ? 'Cicilan Diterima' : 'Pembayaran';
    $storeRoute = $isPiutang ? route('piutang-utang.piutang.store') : route('piutang-utang.utang.store');
    $nameField = $isPiutang ? 'nama_pembeli' : 'nama_pemasok';
    $mode = old('_form_mode');
    $showBaruModal = $errors->any() && $mode === 'riwayat_baru';
    $showBayarModal = $errors->any() && $mode === 'riwayat_bayar';
    $summary = $riwayat['summary'];
@endphp

<x-app-layout>
    <x-slot name="title">{{ $labelJudul }} — {{ $riwayat['nama'] }}</x-slot>

    <x-slot name="header">
        <div>
            <div style="margin-bottom: 0.35rem;">
                <a href="{{ route('piutang-utang.index') }}" class="btn-ghost-light btn-sm" style="border-radius: 7px;">
                    &larr; Kembali ke Piutang &amp; Utang
                </a>
            </div>
            <h1 class="page-title">{{ $riwayat['nama'] }}</h1>
            <p class="page-subtitle">{{ $labelJudul }} per {{ strtolower($labelPihak) }} &bull; PD. Ugin Sugianto</p>
        </div>

        <div class="table-actions">
            <button type="button" class="btn btn-secondary" data-modal-open="riwayat-baru">
                + {{ $labelBaru }}
            </button>
            @if ($summary['total_sisa'] > 0)
                <button type="button" class="btn btn-wood" data-modal-open="riwayat-bayar">
                    + Catat {{ $isPiutang ? 'Cicilan' : 'Pembayaran' }}
                </button>
            @endif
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
            :label="'Total ' . ($isPiutang ? 'Piutang' : 'Utang')"
            :value="Rupiah::format($summary['total_pokok'])"
            trend="Akumulasi catatan pokok"
            tone="navy"
        />
        <x-stat
            :label="'Total ' . $labelBayar"
            :value="Rupiah::format($summary['total_bayar'])"
            :trend="$isPiutang ? 'Sudah masuk ke kas' : 'Sudah dibayar dari kas'"
            :tone="$isPiutang ? 'green' : 'blue'"
        />
        <x-stat
            :label="'Sisa ' . ($isPiutang ? 'Piutang' : 'Utang')"
            :value="Rupiah::format($summary['total_sisa'])"
            :trend="$summary['total_sisa'] <= 0 ? 'Status: Lunas' : 'Status: Belum Lunas'"
            :tone="$summary['total_sisa'] <= 0 ? 'green' : 'red'"
        />
    </div>

    <x-card :title="'Catatan ' . $labelJudul" subtitle="Diurutkan dari transaksi terbaru ke terlama" :padding="false">
        <x-slot name="actions">
            @if ($summary['total_sisa'] <= 0)
                <x-badge variant="success">Lunas</x-badge>
            @else
                <x-badge variant="warning">Belum Lunas</x-badge>
            @endif
            <x-badge variant="navy">{{ $riwayat['entries']->count() }} catatan</x-badge>
        </x-slot>

        <x-table :striped="true" empty="Belum ada catatan riwayat untuk pihak ini.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Tanggal</th>
                    <th scope="col">No. Bukti</th>
                    <th scope="col">Keterangan</th>
                    <th scope="col" class="text-right">{{ $labelBaru }}</th>
                    <th scope="col" class="text-right">{{ $labelBayar }}</th>
                    <th scope="col" class="text-right">Sisa Berjalan</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($riwayat['entries'] as $entry)
                @php
                    $pokok = $isPiutang ? (int) $entry->piutang_baru : (int) $entry->utang_baru;
                    $bayar = $isPiutang ? (int) $entry->cicilan : (int) $entry->pembayaran;
                    $trxRef = $entry->transaksi->first();
                    $deleteUrl = $isPiutang
                        ? route('piutang-utang.piutang.destroy', $entry)
                        : route('piutang-utang.utang.destroy', $entry);
                @endphp
                <tr>
                    <td class="tabular-nums">{{ $entry->tanggal->format('d/m/Y') }}</td>
                    <td>
                        @if ($trxRef)
                            <a href="{{ route('transaksi.index', ['q' => $trxRef->no_bukti]) }}" class="mono-code link-subtle">
                                {{ $trxRef->no_bukti }}
                            </a>
                        @else
                            <span class="mono-code">{{ $entry->no_bukti ?? '—' }}</span>
                        @endif
                    </td>
                    <td>{{ $entry->keterangan ?: '—' }}</td>
                    <td class="text-right tabular-nums">
                        {{ $pokok > 0 ? Rupiah::format($pokok) : '—' }}
                    </td>
                    <td class="text-right tabular-nums {{ $bayar > 0 ? ($isPiutang ? 'amount-masuk' : 'amount-keluar') : '' }}">
                        {{ $bayar > 0 ? Rupiah::format($bayar) : '—' }}
                    </td>
                    <td class="text-right tabular-nums" style="font-weight: 700;">
                        {{ Rupiah::format((int) $entry->getAttribute('saldo_berjalan')) }}
                    </td>
                    <td class="text-right">
                        <button
                            type="button"
                            class="btn btn-danger btn-xs"
                            data-delete-entri
                            data-delete-url="{{ $deleteUrl }}"
                            data-label="{{ $entry->no_bukti ?? $entry->tanggal->format('d/m/Y') }}"
                        >
                            Hapus
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    {{-- Modal Tambah Pokok --}}
    <x-modal name="riwayat-baru" :title="'Tambah ' . $labelBaru" maxWidth="md" :show="$showBaruModal">
        <form method="POST" action="{{ $storeRoute }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="riwayat_baru">
            <input type="hidden" name="_redirect_to" value="riwayat">
            <input type="hidden" name="jenis_entri" value="baru">
            <input type="hidden" name="{{ $nameField }}" value="{{ $riwayat['nama'] }}">

            <div class="alert alert-info" style="margin-bottom: 0;">
                {{ $labelPihak }}: <strong>{{ $riwayat['nama'] }}</strong>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="rb_tanggal" value="Tanggal *" />
                    <x-text-input id="rb_tanggal" type="date" name="tanggal" :value="$showBaruModal ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showBaruModal) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="rb_jumlah" value="Jumlah (Rp) *" />
                    <x-text-input id="rb_jumlah" type="number" name="jumlah" min="1" step="1" :value="$showBaruModal ? old('jumlah') : ''" required />
                    @if ($showBaruModal) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            <div class="form-group">
                <x-input-label for="rb_keterangan" value="Keterangan (Opsional)" />
                <x-text-input id="rb_keterangan" type="text" name="keterangan" maxlength="255" :value="$showBaruModal ? old('keterangan') : ''" />
                @if ($showBaruModal) <x-input-error :messages="$errors->get('keterangan')" /> @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Catat Cicilan / Pembayaran --}}
    <x-modal name="riwayat-bayar" :title="'Catat ' . $labelBayar" maxWidth="md" :show="$showBayarModal">
        <form method="POST" action="{{ $storeRoute }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="riwayat_bayar">
            <input type="hidden" name="_redirect_to" value="riwayat">
            <input type="hidden" name="jenis_entri" value="{{ $isPiutang ? 'cicilan' : 'bayar' }}">
            <input type="hidden" name="{{ $nameField }}" value="{{ $riwayat['nama'] }}">

            <div class="alert alert-info" style="margin-bottom: 0;">
                {{ $labelPihak }}: <strong>{{ $riwayat['nama'] }}</strong> &bull; Sisa saat ini: <strong>{{ Rupiah::format($summary['total_sisa']) }}</strong>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="ry_tanggal" value="Tanggal *" />
                    <x-text-input id="ry_tanggal" type="date" name="tanggal" :value="$showBayarModal ? old('tanggal') : now()->format('Y-m-d')" required />
                    @if ($showBayarModal) <x-input-error :messages="$errors->get('tanggal')" /> @endif
                </div>
                <div class="form-group">
                    <x-input-label for="ry_jumlah" value="Nominal (Rp) *" />
                    <x-text-input id="ry_jumlah" type="number" name="jumlah" min="1" step="1" :value="$showBayarModal ? old('jumlah') : ''" required />
                    @if ($showBayarModal) <x-input-error :messages="$errors->get('jumlah')" /> @endif
                </div>
            </div>

            @if (! $isPiutang)
                <div class="form-group">
                    <x-input-label for="ry_kategori" value="Kategori Kas Keluar" />
                    <select id="ry_kategori" name="kategori" class="form-control">
                        @foreach (['Pembelian stok', 'Operasional', 'Lainnya'] as $kat)
                            <option value="{{ $kat }}" @selected($showBayarModal ? old('kategori') === $kat : $kat === 'Pembelian stok')>
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="form-group">
                <x-input-label for="ry_keterangan" value="Keterangan (Opsional)" />
                <x-text-input id="ry_keterangan" type="text" name="keterangan" maxlength="255" :value="$showBayarModal ? old('keterangan') : ''" />
                @if ($showBayarModal) <x-input-error :messages="$errors->get('keterangan')" /> @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus --}}
    <x-modal name="hapus-entri" title="Hapus Catatan" maxWidth="sm">
        <form id="form-hapus-entri" method="POST" action="#" class="form-stack">
            @csrf
            @method('DELETE')

            <p style="margin: 0;">
                Apakah Anda yakin ingin menghapus catatan <strong id="hapus_entri_label">-</strong>?
            </p>
            <p class="text-muted" style="margin: 0;">
                Jika catatan ini merupakan cicilan atau pembayaran, transaksi kas terkait juga akan dibatalkan.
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
                const deleteBtn = event.target.closest('[data-delete-entri]');
                if (deleteBtn) {
                    const form = document.getElementById('form-hapus-entri');
                    form.setAttribute('action', deleteBtn.getAttribute('data-delete-url'));
                    document.getElementById('hapus_entri_label').textContent = deleteBtn.getAttribute('data-label');
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'hapus-entri' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
