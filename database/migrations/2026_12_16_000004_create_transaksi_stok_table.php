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
        Schema::create('transaksi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')
                ->constrained('produk')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('tipe', 20);
            $table->integer('jumlah');
            $table->date('tanggal');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('user_id');
            $table->index(['produk_id', 'tanggal']);
            $table->index(['produk_id', 'tipe', 'tanggal']);
        });

        DatabaseSecurity::addCheckConstraint('transaksi_stok', 'chk_transaksi_stok_tipe', "tipe IN ('masuk', 'keluar')");
        DatabaseSecurity::addCheckConstraint('transaksi_stok', 'chk_transaksi_stok_jumlah', 'jumlah > 0');
        DatabaseSecurity::protectPublicTables(['transaksi_stok']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_stok');
    }
};
