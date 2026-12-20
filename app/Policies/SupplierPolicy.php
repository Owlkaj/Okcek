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
     * Hanya Pemilik Toko pemilik pemasok tersebut yang dapat mengubahnya (FR-03).
     */
    public function update(User $user, Supplier $supplier): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $supplier->toko_id;
    }

    /**
     * Hanya Pemilik Toko pemilik pemasok tersebut yang dapat menghapusnya (FR-03).
     */
    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->isPemilik()
            && (int) $user->toko_id === (int) $supplier->toko_id;
    }
}
