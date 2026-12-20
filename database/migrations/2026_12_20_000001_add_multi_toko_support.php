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
     * Panjang maksimum kolom `kategori.nama` pada skema lama (string 255).
     */
    private const MAX_NAMA_KATEGORI = 255;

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
     * Mengembalikan skema ke kondisi single-tenant dengan aman.
     *
     * Nama kategori yang sama di toko berbeda dirapikan lebih dulu sebelum unique
     * global `nama` dipasang kembali, lalu seluruh operasi dijalankan dalam satu
     * transaksi agar kegagalan tidak meninggalkan skema separuh jalan.
     */
    public function down(): void
    {
        $this->jalankanRollbackAman(function (): void {
            $this->rapikanNamaKategoriGanda();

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
        });
    }

    /**
     * Menjalankan rollback secara atomik di PostgreSQL maupun SQLite.
     *
     * SQLite tidak mengizinkan perubahan pragma foreign_keys di dalam transaksi,
     * sehingga constraint dimatikan sesaat sebelum transaksi dimulai lalu
     * dikembalikan pada kondisi semula setelah transaksi selesai.
     */
    private function jalankanRollbackAman(callable $operasi): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::transaction($operasi);

            return;
        }

        $foreignKeysAktif = (int) (DB::selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0);
        $bisaAturPragma = DB::transactionLevel() === 0;

        if ($bisaAturPragma) {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        try {
            DB::transaction($operasi);
        } finally {
            if ($bisaAturPragma && $foreignKeysAktif === 1) {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }
    }

    /**
     * Mengganti nama kategori kembar lintas toko agar unik secara global tanpa
     * melampaui panjang kolom `nama`.
     */
    private function rapikanNamaKategoriGanda(): void
    {
        $daftarKategori = DB::table('kategori')
            ->select(['id', 'toko_id', 'nama'])
            ->orderBy('id')
            ->get();

        /** @var array<string, true> $namaTerpakai */
        $namaTerpakai = [];
        $duplikat = [];

        foreach ($daftarKategori as $kategori) {
            $nama = (string) $kategori->nama;

            if (array_key_exists($nama, $namaTerpakai)) {
                $duplikat[] = $kategori;

                continue;
            }

            $namaTerpakai[$nama] = true;
        }

        foreach ($duplikat as $kategori) {
            $namaBaru = $this->buatNamaKategoriUnik(
                (string) $kategori->nama,
                (int) $kategori->toko_id,
                $namaTerpakai
            );

            DB::table('kategori')
                ->where('id', $kategori->id)
                ->update(['nama' => $namaBaru]);

            $namaTerpakai[$namaBaru] = true;
        }
    }

    /**
     * Menyusun nama unik dengan akhiran ID toko (dan nomor urut bila perlu),
     * memotong bagian awal secara aman terhadap batas panjang kolom.
     *
     * @param  array<string, true>  $namaTerpakai
     */
    private function buatNamaKategoriUnik(string $namaAsli, int $tokoId, array $namaTerpakai): string
    {
        for ($urutan = 1; ; $urutan++) {
            $akhiran = $urutan === 1
                ? " ({$tokoId})"
                : " ({$tokoId}-{$urutan})";

            $sisa = self::MAX_NAMA_KATEGORI - mb_strlen($akhiran);
            $kandidat = mb_substr($namaAsli, 0, max(0, $sisa)).$akhiran;

            if (! array_key_exists($kandidat, $namaTerpakai)) {
                return $kandidat;
            }
        }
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
