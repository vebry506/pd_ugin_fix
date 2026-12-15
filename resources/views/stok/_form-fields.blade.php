@php
    $useOld = old('_form_mode') === $mode;
    $item = $barangItem ?? null;
@endphp

<input type="hidden" name="_form_mode" value="{{ $mode }}">
@if (! empty($redirectTo))
    <input type="hidden" name="_redirect_to" value="{{ $redirectTo }}">
@endif

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_kode'" value="Kode Barang *" />
        <x-text-input
            :id="$prefix . '_kode'"
            type="text"
            name="kode"
            maxlength="50"
            placeholder="Contoh: KY-MRN-01"
            :value="$useOld ? old('kode') : ($item?->kode ?? '')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('kode')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_satuan'" value="Satuan *" />
        <x-text-input
            :id="$prefix . '_satuan'"
            type="text"
            name="satuan"
            maxlength="30"
            placeholder="Contoh: batang, lembar, sak, set"
            :value="$useOld ? old('satuan') : ($item?->satuan ?? '')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('satuan')" />
        @endif
    </div>
</div>

<div class="form-group">
    <x-input-label :for="$prefix . '_nama'" value="Nama Barang *" />
    <x-text-input
        :id="$prefix . '_nama'"
        type="text"
        name="nama"
        maxlength="150"
        placeholder="Nama lengkap kayu, material, atau furnitur..."
        :value="$useOld ? old('nama') : ($item?->nama ?? '')"
        required
    />
    @if ($useOld)
        <x-input-error :messages="$errors->get('nama')" />
    @endif
</div>

<div class="form-grid-2">
    @if ($mode === 'create')
        <div class="form-group">
            <x-input-label :for="$prefix . '_stok'" value="Stok Awal *" />
            <x-text-input
                :id="$prefix . '_stok'"
                type="number"
                name="stok"
                min="0"
                step="0.01"
                placeholder="0"
                :value="$useOld ? old('stok') : '0'"
                required
            />
            @if ($useOld)
                <x-input-error :messages="$errors->get('stok')" />
            @endif
        </div>
    @else
        <div class="form-group">
            <x-input-label value="Stok Saat Ini" />
            <div class="form-control" style="background: rgba(14, 42, 71, 0.06); font-weight: 600;">
                <span id="{{ $prefix }}_stok_readonly">{{ $item ? \App\Services\StokService::formatJumlah($item->stok).' '.$item->satuan : '-' }}</span>
            </div>
            <span class="table-sub">Ubah jumlah stok melalui tombol Penyesuaian Stok atau Transaksi.</span>
        </div>
    @endif

    <div class="form-group">
        <x-input-label :for="$prefix . '_stok_min'" value="Stok Minimum (Batas Menipis) *" />
        <x-text-input
            :id="$prefix . '_stok_min'"
            type="number"
            name="stok_min"
            min="0"
            step="0.01"
            placeholder="0"
            :value="$useOld ? old('stok_min') : ($item ? (float) $item->stok_min : '0')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('stok_min')" />
        @endif
    </div>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_harga_beli'" value="Harga Beli (Rp) *" />
        <x-text-input
            :id="$prefix . '_harga_beli'"
            type="number"
            name="harga_beli"
            min="0"
            step="1"
            placeholder="0"
            :value="$useOld ? old('harga_beli') : ($item?->harga_beli ?? '0')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('harga_beli')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_harga_jual'" value="Harga Jual (Rp) *" />
        <x-text-input
            :id="$prefix . '_harga_jual'"
            type="number"
            name="harga_jual"
            min="0"
            step="1"
            placeholder="0"
            :value="$useOld ? old('harga_jual') : ($item?->harga_jual ?? '0')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('harga_jual')" />
        @endif
    </div>
</div>
