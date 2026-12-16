<?php

use App\Support\DatabaseSecurity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('satuan');
            $table->integer('stok_saat_ini')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->foreignId('kategori_id')
                ->constrained('kategori')
                ->restrictOnDelete();
            $table->foreignId('supplier_id')
                ->constrained('supplier')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index('nama');
            $table->index('kategori_id');
            $table->index('supplier_id');
            $table->index(['stok_saat_ini', 'stok_minimum']);
        });

        DatabaseSecurity::addCheckConstraint('produk', 'chk_produk_stok_saat_ini', 'stok_saat_ini >= 0');
        DatabaseSecurity::addCheckConstraint('produk', 'chk_produk_stok_minimum', 'stok_minimum >= 0');
        DatabaseSecurity::protectPublicTables(['produk']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
