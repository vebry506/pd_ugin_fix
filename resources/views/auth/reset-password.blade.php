<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi</x-slot>

    <h1 class="auth-heading">Atur Ulang Kata Sandi</h1>
    <p class="auth-description">Masukkan kata sandi baru untuk akun Anda.</p>

    <form method="POST" action="{{ route('password.store') }}" class="form-stack">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="form-group">
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form-group">
            <x-input-label for="password" value="Kata Sandi Baru" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-group">
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="form-actions-end">
            <x-primary-button>
                Simpan Kata Sandi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
