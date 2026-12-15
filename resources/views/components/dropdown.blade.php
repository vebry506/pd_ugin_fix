@props(['align' => 'right'])

<div class="dropdown">
    <div data-dropdown-toggle>
        {{ $trigger }}
    </div>

    <div class="dropdown-menu">
        {{ $content }}
    </div>
</div>
