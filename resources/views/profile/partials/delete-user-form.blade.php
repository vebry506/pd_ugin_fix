<section class="form-stack">
    <p class="text-muted" style="margin:0;">
        Setelah akun dihapus, seluruh data terkait akun tersebut akan dihapus secara permanen.
    </p>

    <div>
        <x-danger-button type="button" data-modal-open="confirm-user-deletion">
            Hapus Akun
        </x-danger-button>
    </div>

    <x-modal name="confirm-user-deletion" title="Konfirmasi Hapus Akun" :show="$errors->userDeletion->isNotEmpty()">
        <form method="post" action="{{ route('profile.destroy') }}" class="form-stack">
            @csrf
            @method('delete')

            <p class="text-muted" style="margin:0;">
                Apakah Anda yakin ingin menghapus akun ini? Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun secara permanen.
            </p>

            <div class="form-group">
                <x-input-label for="delete_account_password" value="Kata Sandi" />
                <x-text-input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    placeholder="Masukkan kata sandi"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Hapus Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
