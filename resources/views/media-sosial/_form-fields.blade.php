@php
    $useOld = old('_form_mode') === $mode;
@endphp

<input type="hidden" name="_form_mode" value="{{ $mode }}">
<input type="hidden" name="_tampilan" class="tampilan-hidden-input" value="{{ $tampilan }}">

<div class="form-grid-2">
    <div class="form-group">
        <x-input-label :for="$prefix . '_tanggal'" value="Tanggal Tayang *" />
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
        <x-input-label :for="$prefix . '_platform'" value="Platform *" />
        <select id="{{ $prefix }}_platform" name="platform" class="form-control" required>
            <option value="">-- Pilih Platform --</option>
            @foreach ($platforms as $plat)
                <option value="{{ $plat }}" @selected($useOld && old('platform') === $plat)>
                    {{ $plat }}
                </option>
            @endforeach
        </select>
        @if ($useOld)
            <x-input-error :messages="$errors->get('platform')" />
        @endif
    </div>
</div>

<div class="form-group">
    <x-input-label :for="$prefix . '_judul'" value="Judul / Topik Konten *" />
    <x-text-input
        :id="$prefix . '_judul'"
        type="text"
        name="judul"
        maxlength="180"
        placeholder="Contoh: Promo Meja Makan Jati Minimalis"
        :value="$useOld ? old('judul') : ''"
        required
    />
    @if ($useOld)
        <x-input-error :messages="$errors->get('judul')" />
    @endif
</div>

<div class="form-grid-2">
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

    <div class="form-group">
        <x-input-label :for="$prefix . '_jangkauan'" value="Jangkauan / Views" />
        <x-text-input
            :id="$prefix . '_jangkauan'"
            type="number"
            name="jangkauan"
            min="0"
            step="1"
            placeholder="0"
            :value="$useOld ? old('jangkauan', 0) : '0'"
        />
        @if ($useOld)
            <x-input-error :messages="$errors->get('jangkauan')" />
        @endif
    </div>
</div>

<div class="form-group">
    <x-input-label :for="$prefix . '_link'" value="Tautan / Link Konten (Opsional)" />
    <x-text-input
        :id="$prefix . '_link'"
        type="url"
        name="link"
        maxlength="500"
        placeholder="https://instagram.com/p/..."
        :value="$useOld ? old('link') : ''"
    />
    @if ($useOld)
        <x-input-error :messages="$errors->get('link')" />
    @endif
</div>
