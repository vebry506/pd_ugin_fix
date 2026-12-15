@php
    $useOld = old('_form_mode') === $mode;
@endphp

<input type="hidden" name="_form_mode" value="{{ $mode }}">

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_nama'" value="Nama Lengkap *" />
        <x-text-input
            :id="$prefix . '_nama'"
            type="text"
            name="nama"
            maxlength="120"
            placeholder="Contoh: Asep Sunandar"
            :value="$useOld ? old('nama') : ''"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('nama')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_jabatan'" value="Jabatan *" />
        <x-text-input
            :id="$prefix . '_jabatan'"
            type="text"
            name="jabatan"
            maxlength="80"
            placeholder="Contoh: Tukang Kayu, Sopir, Admin"
            :value="$useOld ? old('jabatan') : ''"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('jabatan')" />
        @endif
    </div>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_telepon'" value="No. Telepon (Opsional)" />
        <x-text-input
            :id="$prefix . '_telepon'"
            type="text"
            name="telepon"
            maxlength="30"
            placeholder="Contoh: 0812-2100-1101"
            :value="$useOld ? old('telepon') : ''"
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('telepon')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_tgl_masuk'" value="Tanggal Masuk *" />
        <x-text-input
            :id="$prefix . '_tgl_masuk'"
            type="date"
            name="tgl_masuk"
            :value="$useOld ? old('tgl_masuk') : ($mode === 'create' ? now()->format('Y-m-d') : '')"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('tgl_masuk')" />
        @endif
    </div>
</div>

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_gaji_pokok'" value="Gaji Pokok (Rp) *" />
        <x-text-input
            :id="$prefix . '_gaji_pokok'"
            type="number"
            name="gaji_pokok"
            min="0"
            step="1"
            placeholder="Contoh: 3500000"
            :value="$useOld ? old('gaji_pokok') : ''"
            required
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('gaji_pokok')" />
        @endif
    </div>

    <div class="form-group">
        <x-input-label :for="$prefix . '_status'" value="Status *" />
        <select id="{{ $prefix }}_status" name="status" class="form-control" required>
            @foreach ($statusList as $statusItem)
                <option value="{{ $statusItem->value }}" @selected($useOld && old('status') === $statusItem->value)>
                    {{ $statusItem->label() }}
                </option>
            @endforeach
        </select>
        @if ($useOld)
            <x-input-error :messages="$errors->get('status')" />
        @endif
    </div>
</div>
