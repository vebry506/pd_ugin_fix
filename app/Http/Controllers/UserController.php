<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Pengguna\ResetUserPasswordRequest;
use App\Http\Requests\Pengguna\StoreUserRequest;
use App\Http\Requests\Pengguna\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $userService) {}

    /**
     * Tampilkan halaman Kelola Pengguna (khusus pemilik).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
            'role' => $request->string('role')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
        ];

        $pengguna = $this->userService->queryFiltered($filters)
            ->paginate(15)
            ->withQueryString();

        return view('pengguna.index', [
            'pengguna' => $pengguna,
            'ringkasan' => $this->userService->summarize(),
            'filters' => $filters,
            'roleList' => UserRole::cases(),
        ]);
    }

    /**
     * Tambah akun pengguna baru.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $created = $this->userService->tambah($request->validated());

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Pengguna \"{$created->name}\" ({$created->role->label()}) berhasil ditambahkan.");
    }

    /**
     * Ubah peran akun pengguna.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('updateRole', $pengguna);

        $role = UserRole::from((string) $request->validated('role'));
        $updated = $this->userService->ubahPeran($pengguna, $role);

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Peran \"{$updated->name}\" berhasil diubah menjadi {$updated->role->label()}.");
    }

    /**
     * Nonaktifkan atau aktifkan kembali akun pengguna.
     */
    public function toggleStatus(User $pengguna): RedirectResponse
    {
        Gate::authorize('toggleStatus', $pengguna);

        $targetStatus = ! $pengguna->isAktif();
        $updated = $this->userService->ubahStatusAktif($pengguna, $targetStatus);

        $pesan = $updated->isAktif()
            ? "Akun \"{$updated->name}\" berhasil diaktifkan kembali."
            : "Akun \"{$updated->name}\" telah dinonaktifkan.";

        return redirect()
            ->route('pengguna.index')
            ->with('status', $pesan);
    }

    /**
     * Reset kata sandi akun pengguna.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('resetPassword', $pengguna);

        $updated = $this->userService->resetPassword($pengguna, (string) $request->validated('password'));

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Kata sandi untuk \"{$updated->name}\" berhasil direset.");
    }
}
