<x-guest-layout>
    <x-slot name="title">Konfirmasi Kata Sandi</x-slot>

    <h1 class="auth-heading">Konfirmasi Kata Sandi</h1>
    <p class="auth-description">
        Ini adalah area aman aplikasi. Harap konfirmasi kata sandi Anda sebelum melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="form-stack">
        @csrf

        <div class="form-group">
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-actions-end">
            <x-primary-button>
                Konfirmasi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
