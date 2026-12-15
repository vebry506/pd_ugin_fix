@php
    $user = Auth::user();
    $homeUrl = $user
        ? ($user->isStaf() ? route('transaksi.index') : route('dashboard'))
        : route('login');
    $homeLabel = $user
        ? ($user->isStaf() ? 'Kembali ke Transaksi' : 'Kembali ke Dashboard')
        : 'Halaman Masuk';
@endphp

<x-guest-layout>
    <div style="text-align: center;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 999px; background: rgba(214, 81, 81, 0.14); color: var(--color-red); font-weight: 700; font-size: 1.15rem; margin-bottom: 0.75rem;">
            403
        </div>
        <h1 class="auth-heading" style="margin-bottom: 0.4rem;">Akses Ditolak</h1>
        <p class="auth-description" style="margin-bottom: 1.25rem;">
            Anda tidak memiliki hak akses untuk membuka halaman ini. Silakan kembali ke halaman yang tersedia untuk peran Anda.
        </p>

        <a href="{{ $homeUrl }}" class="btn btn-primary">
            {{ $homeLabel }}
        </a>
    </div>
</x-guest-layout>
