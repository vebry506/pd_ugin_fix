@props([
    'headers' => [],
    'empty' => 'Belum ada data.',
    'striped' => false,
    'colspan' => null,
])

@php
    $emptyColspan = $colspan ?? (count($headers) > 0 ? count($headers) : 100);
@endphp

<div {{ $attributes->merge(['class' => 'table-wrap']) }}>
    <table class="data-table {{ $striped ? 'is-striped' : '' }}">
        @if (isset($head) || count($headers) > 0)
            <thead>
                @isset($head)
                    {{ $head }}
                @else
                    <tr>
                        @foreach ($headers as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr>
                @endisset
            </thead>
        @endif

        <tbody>
            @if (trim($slot) !== '')
                {{ $slot }}
            @else
                <tr>
                    <td colspan="{{ $emptyColspan }}" class="table-empty">
                        {{ $empty }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    @isset($pagination)
        <div class="table-pagination">
            {{ $pagination }}
        </div>
    @endisset
</div>
