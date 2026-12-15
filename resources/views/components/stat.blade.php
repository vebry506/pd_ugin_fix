@props([
    'label',
    'value',
    'trend' => null,
    'tone' => 'blue',
    'icon' => null,
])

@php
    $allowedTones = ['navy', 'blue', 'sky', 'wood', 'green', 'red'];
    $toneClass = in_array($tone, $allowedTones, true) ? 'tone-' . $tone : 'tone-blue';
@endphp

<div {{ $attributes->merge(['class' => 'stat-card ' . $toneClass]) }}>
    <div class="stat-top">
        <span class="stat-label">{{ $label }}</span>
        @if ($icon)
            <svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="{{ $icon }}" />
            </svg>
        @endif
    </div>

    <div class="stat-value">{{ $value }}</div>

    @if ($trend)
        <div class="stat-trend">{{ $trend }}</div>
    @elseif ($slot->isNotEmpty())
        <div class="stat-trend">{{ $slot }}</div>
    @endif
</div>
