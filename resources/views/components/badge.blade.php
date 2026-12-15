@props([
    'variant' => 'neutral',
    'size' => 'sm',
])

@php
    $allowedVariants = ['neutral', 'navy', 'blue', 'sky', 'wood', 'success', 'danger', 'warning'];
    $variantClass = in_array($variant, $allowedVariants, true) ? 'badge-' . $variant : 'badge-neutral';
    $sizeClass = $size === 'md' ? 'badge-md' : 'badge-sm';
@endphp

<span {{ $attributes->merge(['class' => "badge {$variantClass} {$sizeClass}"]) }}>
    {{ $slot }}
</span>
