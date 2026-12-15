@php
    $showPenyesuaianModal = $errors->any() && old('_form_mode') === 'penyesuaian';
    $useOldPenyesuaian = old('_form_mode') === 'penyesuaian';
    $defaultAction = isset($barangDetail)
        ? route('stok.penyesuaian', $barangDetail)
        : old('_penyesuaian_action', '#');
@endphp

<x-modal name="penyesuaian-stok" title="Penyesuaian Stok" maxWidth="md" :show="$showPenyesuaianModal">
    <form id="form-penyesuaian-stok" method="POST" action="{{ $defaultAction }}" class="form-stack">
        @csrf

        <input type="hidden" name="_form_mode" value="penyesuaian">
        @if (! empty($redirectTo))
            <input type="hidden" name="_redirect_to" value="{{ $redirectTo }}">
        @endif
        <input type="hidden" id="penyesuaian_action_input" name="_penyesuaian_action" value="{{ old('_penyesuaian_action', $defaultAction) }}">
        <input type="hidden" id="penyesuaian_barang_label_hidden" name="_penyesuaian_barang_label" value="{{ old('_penyesuaian_barang_label', isset($barangDetail) ? $barangDetail->nama : '-') }}">
        <input type="hidden" id="penyesuaian_stok_saat_ini_hidden" name="_penyesuaian_stok_label" value="{{ old('_penyesuaian_stok_label', isset($barangDetail) ? \App\Services\StokService::formatJumlah($barangDetail->stok).' '.$barangDetail->satuan : '-') }}">

        <div class="alert alert-info" style="margin-bottom: 0;">
            Barang: <strong id="penyesuaian_barang_label">{{ old('_penyesuaian_barang_label', isset($barangDetail) ? $barangDetail->nama : '-') }}</strong>
            &bull; Stok saat ini: <strong id="penyesuaian_stok_saat_ini_label">{{ old('_penyesuaian_stok_label', isset($barangDetail) ? \App\Services\StokService::formatJumlah($barangDetail->stok).' '.$barangDetail->satuan : '-') }}</strong>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <x-input-label for="penyesuaian_tanggal" value="Tanggal *" />
                <x-text-input
                    id="penyesuaian_tanggal"
                    type="date"
                    name="tanggal"
                    :value="$useOldPenyesuaian ? old('tanggal') : now()->format('Y-m-d')"
                    required
                />
                @if ($useOldPenyesuaian)
                    <x-input-error :messages="$errors->get('tanggal')" />
                @endif
            </div>

            <div class="form-group">
                <x-input-label for="penyesuaian_arah" value="Jenis Penyesuaian *" />
                <select id="penyesuaian_arah" name="arah" class="form-control" required>
                    <option value="tambah" @selected($useOldPenyesuaian && old('arah') === 'tambah')>Tambah (+)</option>
                    <option value="kurang" @selected($useOldPenyesuaian && old('arah') === 'kurang')>Kurang (-)</option>
                </select>
                @if ($useOldPenyesuaian)
                    <x-input-error :messages="$errors->get('arah')" />
                @endif
            </div>
        </div>

        <div class="form-group">
            <x-input-label for="penyesuaian_jumlah" value="Jumlah Penyesuaian *" />
            <x-text-input
                id="penyesuaian_jumlah"
                type="number"
                name="jumlah"
                min="0.01"
                step="0.01"
                placeholder="Contoh: 5"
                :value="$useOldPenyesuaian ? old('jumlah') : ''"
                required
            />
            @if ($useOldPenyesuaian)
                <x-input-error :messages="$errors->get('jumlah')" />
            @endif
        </div>

        <div class="form-group">
            <x-input-label for="penyesuaian_keterangan" value="Keterangan *" />
            <x-text-input
                id="penyesuaian_keterangan"
                type="text"
                name="keterangan"
                maxlength="255"
                placeholder="Contoh: Stok opname gudang, barang rusak, bonus pemasok..."
                :value="$useOldPenyesuaian ? old('keterangan') : ''"
                required
            />
            @if ($useOldPenyesuaian)
                <x-input-error :messages="$errors->get('keterangan')" />
            @endif
        </div>

        <div class="form-actions-end">
            <x-secondary-button data-modal-close>Batal</x-secondary-button>
            <x-primary-button>Simpan Penyesuaian</x-primary-button>
        </div>
    </form>
</x-modal>
