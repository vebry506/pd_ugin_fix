@use('App\Enums\UserRole')

@php
    $showCreateModal = $errors->any() && old('_form_mode') === 'create';
    $showRoleModal = $errors->any() && old('_form_mode') === 'role';
    $showPasswordModal = $errors->any() && old('_form_mode') === 'password';
    $hasActiveFilters = ! empty($filters['q']) || ! empty($filters['role']) || ! empty($filters['status']);
    $currentUserId = Auth::id();
@endphp

<x-app-layout>
    <x-slot name="title">Kelola Pengguna</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="page-title">Kelola Pengguna</h1>
            <p class="page-subtitle">Manajemen akun, peran akses, status aktif &amp; reset kata sandi &bull; Khusus Pemilik</p>
        </div>

        <button type="button" class="btn btn-wood" data-modal-open="tambah-pengguna">
            + Tambah Pengguna
        </button>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="stat-grid stat-grid-4">
        <x-stat
            label="Total Pengguna"
            :value="number_format($ringkasan['total'], 0, ',', '.') . ' akun'"
            trend="Seluruh akun terdaftar"
            tone="navy"
            icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
        />
        <x-stat
            label="Pengguna Aktif"
            :value="number_format($ringkasan['aktif'], 0, ',', '.') . ' akun'"
            trend="Dapat masuk ke sistem"
            tone="green"
            icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
        <x-stat
            label="Nonaktif"
            :value="number_format($ringkasan['nonaktif'], 0, ',', '.') . ' akun'"
            trend="Akses masuk diblokir"
            tone="red"
            icon="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"
        />
        <x-stat
            label="Admin & Staf"
            :value="number_format($ringkasan['admin_staf'], 0, ',', '.') . ' akun'"
            trend="Akun operasional toko"
            tone="blue"
            icon="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"
        />
    </div>

    <x-card title="Filter Pengguna" subtitle="Cari berdasarkan nama, email, peran, atau status aktif">
        <form method="GET" action="{{ route('pengguna.index') }}" class="filter-form">
            <div class="form-group">
                <x-input-label for="filter_q" value="Pencarian" />
                <x-text-input id="filter_q" type="text" name="q" :value="$filters['q']" placeholder="Nama atau email..." />
            </div>

            <div class="form-group">
                <x-input-label for="filter_role" value="Peran" />
                <select id="filter_role" name="role" class="form-control">
                    <option value="">Semua Peran</option>
                    @foreach ($roleList as $roleItem)
                        <option value="{{ $roleItem->value }}" @selected($filters['role'] === $roleItem->value)>
                            {{ $roleItem->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <x-input-label for="filter_status" value="Status Akun" />
                <select id="filter_status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="filter-actions">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($hasActiveFilters)
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Akun Pengguna" subtitle="Atur peran, status aktif, dan kata sandi pengguna sistem" :padding="false">
        <x-slot name="actions">
            <x-badge variant="navy">{{ $pengguna->total() }} pengguna</x-badge>
        </x-slot>

        <x-table :striped="true" :colspan="5" empty="Tidak ada akun pengguna yang sesuai dengan filter.">
            <x-slot name="head">
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </x-slot>

            @foreach ($pengguna as $userItem)
                @php
                    $isSelf = $userItem->id === $currentUserId;
                    $roleVariant = match ($userItem->role) {
                        UserRole::Owner => 'wood',
                        UserRole::Admin => 'blue',
                        UserRole::Staf => 'neutral',
                    };
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 600;">
                            {{ $userItem->name }}
                            @if ($isSelf)
                                <x-badge variant="navy">Akun Anda</x-badge>
                            @endif
                        </div>
                    </td>
                    <td>{{ $userItem->email }}</td>
                    <td>
                        <x-badge :variant="$roleVariant">{{ $userItem->role->label() }}</x-badge>
                    </td>
                    <td>
                        <x-badge :variant="$userItem->isAktif() ? 'success' : 'danger'">
                            {{ $userItem->isAktif() ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </td>
                    <td class="text-right">
                        <div class="table-actions">
                            @if (! $isSelf)
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-xs"
                                    data-open-role-modal
                                    data-action-url="{{ route('pengguna.update-role', $userItem) }}"
                                    data-name="{{ $userItem->name }}"
                                    data-role="{{ $userItem->role->value }}"
                                >
                                    Ubah Peran
                                </button>
                            @endif

                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                data-open-password-modal
                                data-action-url="{{ route('pengguna.reset-password', $userItem) }}"
                                data-name="{{ $userItem->name }}"
                            >
                                Reset Password
                            </button>

                            @if (! $isSelf)
                                <button
                                    type="button"
                                    class="btn {{ $userItem->isAktif() ? 'btn-danger' : 'btn-primary' }} btn-xs"
                                    data-open-status-modal
                                    data-action-url="{{ route('pengguna.toggle-status', $userItem) }}"
                                    data-name="{{ $userItem->name }}"
                                    data-aktif="{{ $userItem->isAktif() ? '1' : '0' }}"
                                >
                                    {{ $userItem->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($pengguna->hasPages())
                <x-slot name="pagination">
                    <x-pagination :paginator="$pengguna" />
                </x-slot>
            @endif
        </x-table>
    </x-card>

    {{-- Modal Tambah Pengguna --}}
    <x-modal name="tambah-pengguna" title="Tambah Pengguna Baru" maxWidth="md" :show="$showCreateModal">
        <form method="POST" action="{{ route('pengguna.store') }}" class="form-stack">
            @csrf
            <input type="hidden" name="_form_mode" value="create">

            <div class="form-group">
                <x-input-label for="create_name" value="Nama Lengkap *" />
                <x-text-input
                    id="create_name"
                    type="text"
                    name="name"
                    :value="old('_form_mode') === 'create' ? old('name') : ''"
                    placeholder="Contoh: Rina Marlina"
                    required
                />
                @if (old('_form_mode') === 'create')
                    <x-input-error :messages="$errors->get('name')" />
                @endif
            </div>

            <div class="form-group">
                <x-input-label for="create_email" value="Alamat Email *" />
                <x-text-input
                    id="create_email"
                    type="email"
                    name="email"
                    :value="old('_form_mode') === 'create' ? old('email') : ''"
                    placeholder="nama@pdugin.id"
                    required
                />
                @if (old('_form_mode') === 'create')
                    <x-input-error :messages="$errors->get('email')" />
                @endif
            </div>

            <div class="form-group">
                <x-input-label for="create_role" value="Peran Akses *" />
                <select id="create_role" name="role" class="form-control" required>
                    @foreach ($roleList as $roleItem)
                        <option
                            value="{{ $roleItem->value }}"
                            @selected(old('_form_mode') === 'create' ? old('role') === $roleItem->value : $roleItem === UserRole::Staf)
                        >
                            {{ $roleItem->label() }}
                        </option>
                    @endforeach
                </select>
                @if (old('_form_mode') === 'create')
                    <x-input-error :messages="$errors->get('role')" />
                @endif
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <x-input-label for="create_password" value="Kata Sandi *" />
                    <x-text-input id="create_password" type="password" name="password" minlength="8" required />
                    @if (old('_form_mode') === 'create')
                        <x-input-error :messages="$errors->get('password')" />
                    @endif
                </div>

                <div class="form-group">
                    <x-input-label for="create_password_confirmation" value="Konfirmasi Sandi *" />
                    <x-text-input id="create_password_confirmation" type="password" name="password_confirmation" minlength="8" required />
                </div>
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Pengguna</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Peran --}}
    <x-modal name="ubah-peran" title="Ubah Peran Pengguna" maxWidth="sm" :show="$showRoleModal">
        <form id="form-ubah-peran" method="POST" action="{{ old('_form_mode') === 'role' ? old('_target_action', '#') : '#' }}" class="form-stack">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_form_mode" value="role">
            <input type="hidden" id="role_target_action" name="_target_action" value="{{ old('_form_mode') === 'role' ? old('_target_action', '') : '' }}">
            <input type="hidden" id="role_target_name" name="_target_name" value="{{ old('_form_mode') === 'role' ? old('_target_name', '') : '' }}">

            <p style="margin: 0;">
                Ubah peran akses untuk <strong id="role_user_label">{{ old('_form_mode') === 'role' ? old('_target_name', '-') : '-' }}</strong>:
            </p>

            <div class="form-group">
                <x-input-label for="edit_user_role" value="Peran Baru *" />
                <select id="edit_user_role" name="role" class="form-control" required>
                    @foreach ($roleList as $roleItem)
                        <option value="{{ $roleItem->value }}" @selected(old('_form_mode') === 'role' && old('role') === $roleItem->value)>
                            {{ $roleItem->label() }}
                        </option>
                    @endforeach
                </select>
                @if (old('_form_mode') === 'role')
                    <x-input-error :messages="$errors->get('role')" />
                @endif
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Peran</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Reset Password --}}
    <x-modal name="reset-password" title="Reset Kata Sandi Pengguna" maxWidth="sm" :show="$showPasswordModal">
        <form id="form-reset-password" method="POST" action="{{ old('_form_mode') === 'password' ? old('_target_action', '#') : '#' }}" class="form-stack">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_form_mode" value="password">
            <input type="hidden" id="pwd_target_action" name="_target_action" value="{{ old('_form_mode') === 'password' ? old('_target_action', '') : '' }}">
            <input type="hidden" id="pwd_target_name" name="_target_name" value="{{ old('_form_mode') === 'password' ? old('_target_name', '') : '' }}">

            <p style="margin: 0;">
                Tetapkan kata sandi baru untuk <strong id="pwd_user_label">{{ old('_form_mode') === 'password' ? old('_target_name', '-') : '-' }}</strong>:
            </p>

            <div class="form-group">
                <x-input-label for="reset_password_input" value="Kata Sandi Baru *" />
                <x-text-input id="reset_password_input" type="password" name="password" minlength="8" required />
                @if (old('_form_mode') === 'password')
                    <x-input-error :messages="$errors->get('password')" />
                @endif
            </div>

            <div class="form-group">
                <x-input-label for="reset_password_confirmation" value="Konfirmasi Kata Sandi Baru *" />
                <x-text-input id="reset_password_confirmation" type="password" name="password_confirmation" minlength="8" required />
            </div>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <x-primary-button>Simpan Kata Sandi</x-primary-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Nonaktifkan / Aktifkan --}}
    <x-modal name="ubah-status" title="Konfirmasi Status Akun" maxWidth="sm">
        <form id="form-ubah-status" method="POST" action="#" class="form-stack">
            @csrf
            @method('PATCH')

            <p id="status_modal_message" style="margin: 0;">
                Apakah Anda yakin ingin mengubah status akun ini?
            </p>

            <div class="form-actions-end">
                <x-secondary-button data-modal-close>Batal</x-secondary-button>
                <button type="submit" id="status_submit_btn" class="btn btn-danger">Ya, Lanjutkan</button>
            </div>
        </form>
    </x-modal>

    @pushOnce('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const roleBtn = event.target.closest('[data-open-role-modal]');
                if (roleBtn) {
                    const url = roleBtn.getAttribute('data-action-url');
                    const name = roleBtn.getAttribute('data-name') || '-';
                    const role = roleBtn.getAttribute('data-role') || 'staf';

                    document.getElementById('form-ubah-peran').setAttribute('action', url);
                    document.getElementById('role_target_action').value = url;
                    document.getElementById('role_target_name').value = name;
                    document.getElementById('role_user_label').textContent = name;
                    document.getElementById('edit_user_role').value = role;

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'ubah-peran' }));
                    return;
                }

                const pwdBtn = event.target.closest('[data-open-password-modal]');
                if (pwdBtn) {
                    const url = pwdBtn.getAttribute('data-action-url');
                    const name = pwdBtn.getAttribute('data-name') || '-';

                    document.getElementById('form-reset-password').setAttribute('action', url);
                    document.getElementById('pwd_target_action').value = url;
                    document.getElementById('pwd_target_name').value = name;
                    document.getElementById('pwd_user_label').textContent = name;
                    document.getElementById('reset_password_input').value = '';
                    document.getElementById('reset_password_confirmation').value = '';

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'reset-password' }));
                    return;
                }

                const statusBtn = event.target.closest('[data-open-status-modal]');
                if (statusBtn) {
                    const url = statusBtn.getAttribute('data-action-url');
                    const name = statusBtn.getAttribute('data-name') || '-';
                    const isCurrentlyAktif = statusBtn.getAttribute('data-aktif') === '1';

                    document.getElementById('form-ubah-status').setAttribute('action', url);

                    const msg = document.getElementById('status_modal_message');
                    const submitBtn = document.getElementById('status_submit_btn');

                    if (isCurrentlyAktif) {
                        msg.textContent = `Nonaktifkan akun "${name}"? Pengguna ini tidak akan bisa masuk ke sistem sampai diaktifkan kembali.`;
                        submitBtn.className = 'btn btn-danger';
                        submitBtn.textContent = 'Ya, Nonaktifkan';
                    } else {
                        msg.textContent = `Aktifkan kembali akun "${name}" agar dapat masuk ke sistem?`;
                        submitBtn.className = 'btn btn-primary';
                        submitBtn.textContent = 'Ya, Aktifkan';
                    }

                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'ubah-status' }));
                }
            });
        </script>
    @endPushOnce
</x-app-layout>
