<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' : '' }}{{ config('app.name', 'Sistem Manajemen PT UGIN') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="app-body">
        <div class="bg-stage" aria-hidden="true">
            <div class="bg-photo"></div>
            <div class="bg-overlay"></div>
        </div>

        <div class="app-shell">
            @include('layouts.navigation')

            <div class="app-main">
                @isset($header)
                    <header class="page-header">
                        <div class="page-header-inner">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="page-content">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
