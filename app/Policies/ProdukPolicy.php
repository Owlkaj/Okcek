<?php

namespace App\Policies;

use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    /**
     * Hanya Pemilik Toko yang dapat mengelola master data produk.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko pemilik produk tersebut yang dapat melihat detail pengelolaannya.
     */
    public function view(User $user, Produk $produk): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $produk->toko_id;
    }

    /**
     * Hanya Pemilik Toko yang dapat menambah produk baru (FR-02).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko pemilik produk tersebut yang dapat mengubahnya (FR-02).
     */
    public function update(User $user, Produk $produk): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $produk->toko_id;
    }

    /**
     * Hanya Pemilik Toko pemilik produk tersebut yang dapat menghapusnya (FR-02, T11).
     */
    public function delete(User $user, Produk $produk): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $produk->toko_id;
    }

    /**
     * Hanya Pemilik Toko pemilik produk tersebut yang dapat mengarsipkan atau memulihkannya.
     */
    public function toggleStatus(User $user, Produk $produk): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $produk->toko_id;
    }
}
