<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>

    <h1 class="auth-heading">Lupa Kata Sandi</h1>
    <p class="auth-description">
        Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
    </p>

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="form-stack">
        @csrf

        <div class="form-group">
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form-actions">
            <a class="link-subtle" href="{{ route('login') }}">
                Kembali ke halaman masuk
            </a>

            <x-primary-button>
                Kirim Tautan Reset
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
