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
     * Hanya Pemilik Toko pemilik kategori tersebut yang dapat mengubahnya (FR-03).
     */
    public function update(User $user, Kategori $kategori): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $kategori->toko_id;
    }

    /**
     * Hanya Pemilik Toko pemilik kategori tersebut yang dapat menghapusnya (FR-03).
     */
    public function delete(User $user, Kategori $kategori): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $kategori->toko_id;
    }
}
