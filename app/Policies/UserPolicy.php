<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Hanya Pemilik Toko yang dapat melihat daftar akun staf (FR-10).
     */
    public function viewAny(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat membuat akun staf baru (FR-10).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko pemilik akun staf tersebut yang dapat mengubah statusnya (FR-10).
     */
    public function toggleStatus(User $user, User $target): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $target->toko_id;
    }

    /**
     * Hanya Pemilik Toko pemilik akun staf tersebut yang dapat mengubah kata sandinya (FR-10).
     */
    public function updatePassword(User $user, User $target): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $target->toko_id;
    }
}
