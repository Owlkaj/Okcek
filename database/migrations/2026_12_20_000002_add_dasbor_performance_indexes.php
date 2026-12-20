<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan index komposit aditif untuk query utama Dasbor Pemilik.
     *
     * Seluruh index dipasang di belakang kolom `toko_id` agar tetap selaras
     * dengan isolasi multi-toko dan portabel di PostgreSQL 17 maupun SQLite.
     */
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table): void {
            $table->index(['toko_id', 'nama'], 'produk_toko_id_nama_index');
        });

        Schema::table('transaksi_stok', function (Blueprint $table): void {
            $table->index(
                ['toko_id', 'produk_id', 'tanggal'],
                'transaksi_stok_toko_id_produk_id_tanggal_index'
            );
            $table->index(
                ['toko_id', 'tipe', 'tanggal', 'id'],
                'transaksi_stok_toko_id_tipe_tanggal_id_index'
            );
        });
    }

    /**
     * Menghapus index komposit yang ditambahkan migrasi ini.
     */
    public function down(): void
    {
        Schema::table('transaksi_stok', function (Blueprint $table): void {
            $table->dropIndex('transaksi_stok_toko_id_tipe_tanggal_id_index');
            $table->dropIndex('transaksi_stok_toko_id_produk_id_tanggal_index');
        });

        Schema::table('produk', function (Blueprint $table): void {
            $table->dropIndex('produk_toko_id_nama_index');
        });
    }
};
