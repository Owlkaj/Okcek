<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom status aktif (`is_active`) dan index komposit pada tabel `produk`.
     *
     * Bersifat aditif, tanpa UNIQUE constraint DB pada `nama` agar aman terhadap
     * data produksi yang sudah memiliki duplikat, serta portabel di PostgreSQL 17 & SQLite.
     */
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('stok_minimum');
            $table->index(['toko_id', 'is_active', 'nama'], 'produk_toko_id_is_active_nama_index');
        });
    }

    /**
     * Menghapus index komposit dan kolom `is_active` dari tabel `produk`.
     */
    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table): void {
            $table->dropIndex('produk_toko_id_is_active_nama_index');
            $table->dropColumn('is_active');
        });
    }
};
