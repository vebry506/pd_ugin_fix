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
    <body class="guest-body">
        <div class="bg-stage" aria-hidden="true">
            <div class="bg-photo"></div>
            <div class="bg-overlay"></div>
        </div>

        <div class="guest-shell">
            <div class="guest-brand">
                <a href="{{ url('/') }}" class="guest-brand-link">
                    <x-application-logo class="brand-logo" />
                    <div class="guest-brand-text">
                        <span class="guest-brand-title">PD UGIN</span>
                        <span class="guest-brand-subtitle">PD. Ugin Sugianto</span>
                    </div>
                </a>
            </div>

            <div class="guest-card">
                {{ $slot }}
            </div>

            <p class="guest-footer">
                &copy; {{ date('Y') }} PD. Ugin Sugianto — Sistem Manajemen Internal
            </p>
        </div>
    </body>
</html>
