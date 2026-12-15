@props([
    'name',
    'title' => null,
    'show' => false,
    'maxWidth' => 'md',
])

@php
    $allowedSizes = ['sm', 'md', 'lg', 'xl', '2xl'];
    $sizeClass = in_array($maxWidth, $allowedSizes, true) ? 'modal-' . $maxWidth : 'modal-md';
@endphp

<div
    data-modal="{{ $name }}"
    class="modal-backdrop {{ $show ? 'is-open' : '' }}"
    role="dialog"
    aria-modal="true"
    aria-hidden="{{ $show ? 'false' : 'true' }}"
>
    <div {{ $attributes->merge(['class' => "modal-dialog {$sizeClass}"]) }}>
        @if ($title)
            <header class="modal-header">
                <h3 class="modal-title">{{ $title }}</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </header>
        @endif

        <div class="modal-body">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="modal-footer">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
