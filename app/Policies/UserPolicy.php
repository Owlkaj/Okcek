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
     * Hanya Pemilik Toko yang dapat mengubah status aktif akun staf (FR-10).
     */
    public function toggleStatus(User $user, User $target): bool
    {
        return $user->isPemilik();
    }
}
