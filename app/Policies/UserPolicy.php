<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Hanya pemilik aktif yang dapat melihat daftar pengguna.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isAktif() && $actor->isOwner();
    }

    /**
     * Hanya pemilik aktif yang dapat menambah pengguna baru.
     */
    public function create(User $actor): bool
    {
        return $actor->isAktif() && $actor->isOwner();
    }

    /**
     * Hanya pemilik aktif yang dapat mengubah peran pengguna lain.
     */
    public function updateRole(User $actor, User $target): bool
    {
        return $actor->isAktif() && $actor->isOwner() && $actor->id !== $target->id;
    }

    /**
     * Hanya pemilik aktif yang dapat menonaktifkan atau mengaktifkan akun pengguna lain.
     */
    public function toggleStatus(User $actor, User $target): bool
    {
        return $actor->isAktif() && $actor->isOwner() && $actor->id !== $target->id;
    }

    /**
     * Hanya pemilik aktif yang dapat mereset kata sandi pengguna.
     */
    public function resetPassword(User $actor, User $target): bool
    {
        return $actor->isAktif() && $actor->isOwner();
    }
}
