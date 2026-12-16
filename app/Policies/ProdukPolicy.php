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
     * Hanya Pemilik Toko yang dapat melihat detail pengelolaan produk.
     */
    public function view(User $user, Produk $produk): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menambah produk baru (FR-02).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat mengubah data produk (FR-02).
     */
    public function update(User $user, Produk $produk): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menghapus produk (FR-02, T11).
     */
    public function delete(User $user, Produk $produk): bool
    {
        return $user->isPemilik();
    }
}
