<?php

namespace App\Policies;

use App\Models\TransaksiStok;
use App\Models\User;

class TransaksiStokPolicy
{
    /**
     * Pemilik Toko dan Staf Gudang yang aktif dapat melihat riwayat transaksi (FR-06).
     */
    public function viewAny(User $user): bool
    {
        return $user->isPemilik() || $user->isStaf();
    }

    /**
     * Pemilik Toko dan Staf Gudang dapat mencatat barang masuk dan keluar (FR-04, FR-05).
     */
    public function create(User $user): bool
    {
        return $user->isPemilik() || $user->isStaf();
    }

    /**
     * Hanya Pemilik Toko yang berhak melihat jejak audit log_transaksi (FR-11).
     */
    public function viewAuditLog(User $user): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat mengoreksi transaksi lama (FR-11).
     */
    public function update(User $user, TransaksiStok $transaksi): bool
    {
        return $user->isPemilik();
    }

    /**
     * Hanya Pemilik Toko yang dapat menghapus transaksi lama (FR-11).
     */
    public function delete(User $user, TransaksiStok $transaksi): bool
    {
        return $user->isPemilik();
    }
}
