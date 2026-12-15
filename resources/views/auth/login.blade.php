<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <h1 class="auth-heading">Masuk ke Sistem</h1>
    <p class="auth-description">Silakan masuk menggunakan akun yang telah didaftarkan oleh pemilik.</p>

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="form-stack">
        @csrf

        <div class="form-group">
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@pdugin.id" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form-group">
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <label for="remember_me" class="form-check">
                <input id="remember_me" type="checkbox" name="remember">
                <span>Ingat saya</span>
            </label>
        </div>

        <div class="form-actions">
            @if (Route::has('password.request'))
                <a class="link-subtle" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @else
                <span></span>
            @endif

            <x-primary-button>
                Masuk
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
