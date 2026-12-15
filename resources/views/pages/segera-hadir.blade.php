<x-app-layout>
    <x-slot name="title">{{ $moduleTitle }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">{{ $moduleTitle }}</h1>
            <p class="page-subtitle">Sistem Manajemen PT UGIN • PD. Ugin Sugianto</p>
        </div>

        <x-badge variant="wood" size="md">Segera Hadir</x-badge>
    </x-slot>

    <x-card :title="$moduleTitle" subtitle="Modul dalam tahap pengembangan">
        <div class="empty-state">
            <div class="empty-state-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="empty-state-title">Segera Hadir</h2>
            <p class="empty-state-desc">
                Halaman <strong>{{ $moduleTitle }}</strong> akan segera tersedia pada tahap pengembangan berikutnya.
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">
                Kembali ke Dashboard
            </a>
        </div>
    </x-card>
</x-app-layout>
