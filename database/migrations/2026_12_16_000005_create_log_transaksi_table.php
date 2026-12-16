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
        Schema::create('log_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->nullable()
                ->constrained('transaksi_stok')
                ->nullOnDelete();
            $table->foreignId('produk_id')
                ->constrained('produk')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('aksi', 20);
            $table->jsonb('data_sebelum');
            $table->jsonb('data_sesudah')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['produk_id', 'created_at']);
            $table->index('transaksi_id');
            $table->index('user_id');
        });

        DatabaseSecurity::addCheckConstraint('log_transaksi', 'chk_log_transaksi_aksi', "aksi IN ('koreksi', 'hapus')");
        DatabaseSecurity::protectPublicTables(['log_transaksi']);
        DatabaseSecurity::protectPublicTableIfExists('migrations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_transaksi');
    }
};
