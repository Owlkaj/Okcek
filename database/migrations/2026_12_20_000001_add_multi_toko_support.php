<?php

use App\Support\DatabaseSecurity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel operasional yang wajib terikat ke satu toko.
     *
     * @var list<string>
     */
    private const TABEL_BERTOKO = [
        'users',
        'kategori',
        'supplier',
        'produk',
        'transaksi_stok',
        'log_transaksi',
    ];

    /**
     * Menambahkan dukungan multi-toko tanpa mengubah migrasi lama.
     *
     * Seluruh langkah bersifat additive: tabel `toko` dibuat lebih dulu, kolom
     * `toko_id` ditambahkan sebagai nullable, data lama di-backfill ke satu toko
     * default bila memang sudah ada, lalu kolom dijadikan NOT NULL.
     */
    public function up(): void
    {
        Schema::create('toko', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 120);
            $table->timestamps();
        });

        DatabaseSecurity::protectPublicTables(['toko']);

        foreach (self::TABEL_BERTOKO as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->foreignId('toko_id')->nullable();
                $table->index('toko_id');
                $table->foreign('toko_id')->references('id')->on('toko')->restrictOnDelete();
            });
        }

        $this->backfillTokoDefault();

        foreach (self::TABEL_BERTOKO as $tabel) {
            $this->terapkanWajibToko($tabel);
        }

        // Nama kategori kini unik per toko, bukan lagi unik global.
        Schema::table('kategori', function (Blueprint $table): void {
            $table->dropUnique(['nama']);
            $table->unique(['toko_id', 'nama'], 'kategori_toko_id_nama_unique');
        });
    }

    /**
     * Mengembalikan skema ke kondisi single-tenant.
     */
    public function down(): void
    {
        Schema::table('kategori', function (Blueprint $table): void {
            $table->dropUnique('kategori_toko_id_nama_unique');
            $table->unique('nama');
        });

        foreach (self::TABEL_BERTOKO as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->dropForeign(['toko_id']);
                $table->dropIndex(['toko_id']);
                $table->dropColumn('toko_id');
            });
        }

        Schema::dropIfExists('toko');
    }

    /**
     * Membuat satu toko default dan memindahkan seluruh baris lama ke toko tersebut
     * hanya apabila memang sudah ada data yang belum memiliki `toko_id`.
     */
    private function backfillTokoDefault(): void
    {
        $adaBarisLama = false;

        foreach (self::TABEL_BERTOKO as $tabel) {
            if (DB::table($tabel)->whereNull('toko_id')->exists()) {
                $adaBarisLama = true;

                break;
            }
        }

        if (! $adaBarisLama) {
            return;
        }

        $tokoId = DB::table('toko')->where('nama', 'Toko Utama')->value('id');

        if ($tokoId === null) {
            $tokoId = DB::table('toko')->insertGetId([
                'nama' => 'Toko Utama',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (self::TABEL_BERTOKO as $tabel) {
            DB::table($tabel)
                ->whereNull('toko_id')
                ->update(['toko_id' => $tokoId]);
        }
    }

    /**
     * Mengubah kolom `toko_id` menjadi NOT NULL dengan cara yang aman di
     * PostgreSQL 17 (ALTER COLUMN SET NOT NULL) maupun SQLite (rebuild tabel).
     */
    private function terapkanWajibToko(string $tabel): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(sprintf('ALTER TABLE "%s" ALTER COLUMN "toko_id" SET NOT NULL', $tabel));

            return;
        }

        Schema::table($tabel, function (Blueprint $table): void {
            $table->foreignId('toko_id')->nullable(false)->change();
        });
    }
};
