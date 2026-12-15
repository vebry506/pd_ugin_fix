@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<section {{ $attributes->merge(['class' => 'glass-card']) }}>
    @if ($title || $subtitle || isset($actions))
        <header class="glass-card-header">
            <div>
                @if ($title)
                    <h2 class="glass-card-title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="glass-card-subtitle">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="glass-card-actions">
                    {{ $actions }}
                </div>
            @endisset
        </header>
    @endif

    <div class="glass-card-body {{ $padding ? '' : 'is-flush' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="glass-card-footer">
            {{ $footer }}
        </footer>
    @endisset
</section>
