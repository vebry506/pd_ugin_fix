<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserManagementService
{
    /**
     * Bangun query daftar pengguna terfilter berdasarkan pencarian, peran, dan status aktif.
     *
     * @param  array{
     *     q?: string|null,
     *     role?: string|null,
     *     status?: string|null,
     * }  $filters
     */
    public function queryFiltered(array $filters): Builder
    {
        $query = User::query()
            ->select(['id', 'name', 'email', 'role', 'is_active', 'created_at']);

        if (! empty($filters['q'])) {
            $keyword = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $sub) use ($keyword): void {
                $sub->where('name', 'like', $keyword)
                    ->orWhere('email', 'like', $keyword);
            });
        }

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (($filters['status'] ?? null) === 'aktif') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? null) === 'nonaktif') {
            $query->where('is_active', false);
        }

        return $query->orderByDesc('is_active')->orderBy('name');
    }

    /**
     * Ringkasan jumlah pengguna per status dan peran.
     *
     * @return array{total: int, aktif: int, nonaktif: int, admin_staf: int}
     */
    public function summarize(): array
    {
        $row = User::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as aktif')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) as nonaktif')
            ->selectRaw('COALESCE(SUM(CASE WHEN role IN (?, ?) THEN 1 ELSE 0 END), 0) as admin_staf', [UserRole::Admin->value, UserRole::Staf->value])
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'aktif' => (int) ($row->aktif ?? 0),
            'nonaktif' => (int) ($row->nonaktif ?? 0),
            'admin_staf' => (int) ($row->admin_staf ?? 0),
        ];
    }

    /**
     * Tambah akun pengguna baru oleh pemilik.
     *
     * @param  array{
     *     name: string,
     *     email: string,
     *     role: UserRole|string,
     *     password: string,
     * }  $data
     */
    public function tambah(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            return User::query()->create([
                'name' => trim((string) $data['name']),
                'email' => Str::lower(trim((string) $data['email'])),
                'role' => $data['role'],
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => (string) $data['password'],
            ]);
        });
    }

    /**
     * Ubah peran akun pengguna.
     */
    public function ubahPeran(User $user, UserRole $role): User
    {
        return DB::transaction(function () use ($user, $role): User {
            $user->update(['role' => $role]);

            return $user->refresh();
        });
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna dan cabut sesi aktif bila dinonaktifkan.
     */
    public function ubahStatusAktif(User $user, bool $aktif): User
    {
        return DB::transaction(function () use ($user, $aktif): User {
            $user->update(['is_active' => $aktif]);

            if (! $aktif) {
                $user->setRememberToken(Str::random(60));
                $user->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }
            }

            return $user->refresh();
        });
    }

    /**
     * Reset kata sandi akun pengguna.
     */
    public function resetPassword(User $user, string $passwordBaru): User
    {
        return DB::transaction(function () use ($user, $passwordBaru): User {
            $user->update([
                'password' => $passwordBaru,
            ]);

            return $user->refresh();
        });
    }
}
