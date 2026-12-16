<?php

namespace App\Policies;

use App\Models\Kategori;
use App\Models\User;

class KategoriPolicy
{
    /**
     * Hanya Pemilik Toko yang dapat mengelola daftar kategori.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menambah kategori baru (FR-03).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat mengubah kategori (FR-03).
     */
    public function update(User $user, Kategori $kategori): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menghapus kategori (FR-03).
     */
    public function delete(User $user, Kategori $kategori): bool
    {
        return $user->isPemilik();
    }
}
