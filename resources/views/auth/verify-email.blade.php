<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <h1 class="auth-heading">Verifikasi Alamat Email</h1>
    <p class="auth-description">
        Sebelum memulai, silakan verifikasi alamat email Anda dengan mengeklik tautan yang baru saja kami kirimkan. Jika belum menerima email, Anda dapat meminta pengiriman ulang.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success">
            Tautan verifikasi baru telah dikirimkan ke alamat email Anda.
        </div>
    @endif

    <div class="form-actions">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Kirim Ulang Email Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link-subtle" style="background:none;border:none;cursor:pointer;">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
