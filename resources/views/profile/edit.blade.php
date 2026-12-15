<x-app-layout>
    <x-slot name="title">Profil Akun</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Profil Akun</h1>
            <p class="page-subtitle">Kelola informasi akun dan kata sandi Anda</p>
        </div>
    </x-slot>

    <div class="profile-stack">
        <x-card title="Informasi Profil" subtitle="Perbarui nama dan alamat email akun Anda.">
            @include('profile.partials.update-profile-information-form')
        </x-card>

        <x-card title="Perbarui Kata Sandi" subtitle="Gunakan kata sandi yang kuat dan unik demi keamanan akun.">
            @include('profile.partials.update-password-form')
        </x-card>

        <x-card title="Hapus Akun" subtitle="Tindakan ini bersifat permanen dan tidak dapat dibatalkan.">
            @include('profile.partials.delete-user-form')
        </x-card>
    </div>
</x-app-layout>
