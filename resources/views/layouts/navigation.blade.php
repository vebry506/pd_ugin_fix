@php
    $homeRoute = Auth::user()?->isStaf() ? route('transaksi.index') : route('dashboard');

    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard'),
            'gate' => 'access-dashboard',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        ],
        [
            'label' => 'Transaksi',
            'route' => 'transaksi.index',
            'active' => request()->routeIs('transaksi.*'),
            'gate' => 'access-transaksi',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        ],
        [
            'label' => 'Stok',
            'route' => 'stok.index',
            'active' => request()->routeIs('stok.*'),
            'gate' => 'access-stok',
            'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        ],
        [
            'label' => 'Karyawan',
            'route' => 'karyawan.index',
            'active' => request()->routeIs('karyawan.*'),
            'gate' => 'access-karyawan',
            'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        [
            'label' => 'Penggajian',
            'route' => 'penggajian.index',
            'active' => request()->routeIs('penggajian.*'),
            'gate' => 'access-penggajian',
            'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        ],
        [
            'label' => 'Piutang & Utang',
            'route' => 'piutang-utang.index',
            'active' => request()->routeIs('piutang-utang.*'),
            'gate' => 'access-piutang-utang',
            'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        ],
        [
            'label' => 'Media Sosial',
            'route' => 'media-sosial.index',
            'active' => request()->routeIs('media-sosial.*'),
            'gate' => 'access-media-sosial',
            'icon' => 'M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z',
        ],
        [
            'label' => 'Pembukuan',
            'route' => 'pembukuan.index',
            'active' => request()->routeIs('pembukuan.*'),
            'gate' => 'access-pembukuan',
            'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        ],
        [
            'label' => 'Kelola Pengguna',
            'route' => 'pengguna.index',
            'active' => request()->routeIs('pengguna.*'),
            'gate' => 'manage-users',
            'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        ],
    ];
@endphp

<aside class="sidebar" aria-label="Navigasi Utama">
    <div class="sidebar-top">
        <a href="{{ $homeRoute }}" class="sidebar-brand">
            <x-application-logo class="brand-logo brand-logo-sm" />
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-title">PD UGIN SUGIANTO</span>
            </div>
        </a>

        <div class="sidebar-mobile-user">
            <a href="{{ route('profile.edit') }}" class="btn-ghost-light btn-xs" title="Profil">
                {{ Str::limit(Auth::user()->name, 14) }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-ghost-light btn-xs">Keluar</button>
            </form>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Menu Modul">
        @foreach ($navItems as $item)
            @can($item['gate'])
                <a href="{{ route($item['route']) }}"
                   class="sidebar-link {{ $item['active'] ? 'is-active' : '' }}"
                   @if ($item['active']) aria-current="page" @endif>
                    <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $item['icon'] }}" />
                    </svg>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endcan
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar" aria-hidden="true">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="user-meta">
                <div class="user-name">{{ Auth::user()->name }}</div>
                <div class="user-email">{{ Auth::user()->role->label() }} &bull; {{ Auth::user()->email }}</div>
            </div>
        </div>

        <div class="sidebar-footer-actions">
            <a href="{{ route('profile.edit') }}" class="btn-ghost-light btn-sm">Profil</a>
            <form method="POST" action="{{ route('logout') }}" class="inline-form">
                @csrf
                <button type="submit" class="btn-ghost-danger btn-sm">Keluar</button>
            </form>
        </div>
    </div>
</aside>
