<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    /**
     * Hanya Pemilik Toko yang dapat mengelola daftar pemasok.
     */
    public function viewAny(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menambah pemasok baru (FR-03).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat mengubah data pemasok (FR-03).
     */
    public function update(User $user, Supplier $supplier): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menghapus pemasok (FR-03).
     */
    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->isPemilik();
    }
}
