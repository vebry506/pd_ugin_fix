@use('App\Services\StokService')

@php
    $useOld = old('_form_mode') === $mode;
    $selectedKategori = $useOld ? old('kategori') : '';
    $showStokFields = in_array($selectedKategori, StokService::KATEGORI_MUTASI, true);
@endphp

<input type="hidden" name="_form_mode" value="{{ $mode }}">

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_tanggal'" value="Tanggal *" />
        <x-text-input
            :id="$prefix . '_tanggal'"
            type="date"
            name="tanggal"
            :value="$useOld ? old('tanggal') : ($mode === 'create' ? now()->format('Y-m-d') : '')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('tanggal')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_jenis'" value="Jenis Transaksi *" />
        <select id="{{ $prefix }}_jenis" name="jenis" class="form-control" required>
            @foreach ($jenisList as $jenisItem)
                <option value="{{ $jenisItem->value }}" @selected($useOld && old('jenis') === $jenisItem->value)>
                    {{ $jenisItem->label() }}
                </option>
            @endforeach
        </select>
        @if ($useOld)
            <x-input-error :messages="$errors->get('jenis')" />
        @endif
    </div>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_kategori'" value="Kategori *" />
        <select id="{{ $prefix }}_kategori" name="kategori" class="form-control" data-kategori-select="{{ $prefix }}" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat }}" @selected($useOld && old('kategori') === $kat)>
                    {{ $kat }}
                </option>
            @endforeach
        </select>
        @if ($useOld)
            <x-input-error :messages="$errors->get('kategori')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_jumlah'" value="Jumlah (Rp) *" />
        <x-text-input
            :id="$prefix . '_jumlah'"
            type="number"
            name="jumlah"
            min="1"
            step="1"
            placeholder="Contoh: 250000"
            :value="$useOld ? old('jumlah') : ''"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('jumlah')" />
        @endif
    </div>
</div>

<div id="{{ $prefix }}_stok_fields" class="form-grid-2" @if (! $showStokFields) hidden @endif>
    <div class="form-group">
        <x-input-label :for="$prefix . '_barang_id'" value="Barang Terkait (Opsional)" />
        <select id="{{ $prefix }}_barang_id" name="barang_id" class="form-control" data-barang-select="{{ $prefix }}">
            <option value="">— Tidak dikaitkan ke stok —</option>
            @foreach ($daftarBarang as $barang)
                <option
                    value="{{ $barang->id }}"
                    data-satuan="{{ $barang->satuan }}"
                    @selected($useOld && (string) old('barang_id') === (string) $barang->id)
                >
                    {{ $barang->kode }} — {{ $barang->nama }} (Stok: {{ StokService::formatJumlah($barang->stok) }} {{ $barang->satuan }})
                </option>
            @endforeach
        </select>
        @if ($useOld)
            <x-input-error :messages="$errors->get('barang_id')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_jumlah_barang'" value="Jumlah Barang (Opsional)" />
        <x-text-input
            :id="$prefix . '_jumlah_barang'"
            type="number"
            name="jumlah_barang"
            min="0.01"
            step="0.01"
            placeholder="Contoh: 5"
            :value="$useOld ? old('jumlah_barang') : ''"
        />
        <span id="{{ $prefix }}_satuan_hint" class="table-sub">Otomatis memperbarui stok barang saat disimpan.</span>
        @if ($useOld)
            <x-input-error :messages="$errors->get('jumlah_barang')" />
        @endif
    </div>
</div>

<div class="form-group">
    <x-input-label :for="$prefix . '_keterangan'" value="Keterangan *" />
    <x-text-input
        :id="$prefix . '_keterangan'"
        type="text"
        name="keterangan"
        maxlength="255"
        placeholder="Uraian singkat transaksi..."
        :value="$useOld ? old('keterangan') : ''"
        required
    />
    @if ($useOld)
        <x-input-error :messages="$errors->get('keterangan')" />
    @endif
</div>

<div class="form-group">
    <x-input-label :for="$prefix . '_karyawan_id'" value="Karyawan Terkait (Opsional)" />
    <select id="{{ $prefix }}_karyawan_id" name="karyawan_id" class="form-control">
        <option value="">— Tidak ada —</option>
        @foreach ($daftarKaryawan as $karyawan)
            <option value="{{ $karyawan->id }}" @selected($useOld && (string) old('karyawan_id') === (string) $karyawan->id)>
                {{ $karyawan->nama }}
            </option>
        @endforeach
    </select>
    @if ($useOld)
        <x-input-error :messages="$errors->get('karyawan_id')" />
    @endif
</div>
