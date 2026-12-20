<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiTokoMigrationTest extends TestCase
{
    private mixed $databaseAsli = null;

    private ?string $databasePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseAsli = config('database.connections.sqlite.database');
        $this->databasePath = tempnam(sys_get_temp_dir(), 'okcek-multi-toko-');

        if ($this->databasePath === false) {
            $this->fail('Gagal membuat basis data SQLite sementara untuk uji migrasi.');
        }

        config(['database.connections.sqlite.database' => $this->databasePath]);
        DB::purge('sqlite');

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        config(['database.connections.sqlite.database' => $this->databaseAsli]);
        DB::purge('sqlite');

        if ($this->databasePath !== null && is_file($this->databasePath)) {
            @unlink($this->databasePath);
        }

        parent::tearDown();
    }

    public function test_rollback_aman_untuk_kategori_kembar_lintas_toko_lalu_bisa_up_kembali(): void
    {
        $now = now();

        $tokoA = DB::table('toko')->insertGetId([
            'nama' => 'Toko A',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $tokoB = DB::table('toko')->insertGetId([
            'nama' => 'Toko B',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $userA = DB::table('users')->insertGetId([
            'toko_id' => $tokoA,
            'nama' => 'Pemilik A',
            'email' => 'pemilik.a@okcek.test',
            'password' => 'x',
            'role' => 'pemilik',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $userB = DB::table('users')->insertGetId([
            'toko_id' => $tokoB,
            'nama' => 'Pemilik B',
            'email' => 'pemilik.b@okcek.test',
            'password' => 'x',
            'role' => 'pemilik',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $namaKembarPendek = 'Kategori Kembar';
        $namaKembarPanjang = str_repeat('K', 255);

        $kategoriA1 = DB::table('kategori')->insertGetId([
            'toko_id' => $tokoA,
            'nama' => $namaKembarPendek,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $kategoriB1 = DB::table('kategori')->insertGetId([
            'toko_id' => $tokoB,
            'nama' => $namaKembarPendek,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $kategoriA2 = DB::table('kategori')->insertGetId([
            'toko_id' => $tokoA,
            'nama' => $namaKembarPanjang,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $kategoriB2 = DB::table('kategori')->insertGetId([
            'toko_id' => $tokoB,
            'nama' => $namaKembarPanjang,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $supplierA = DB::table('supplier')->insertGetId([
            'toko_id' => $tokoA,
            'nama' => 'Supplier A',
            'kontak' => '0811',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $supplierB = DB::table('supplier')->insertGetId([
            'toko_id' => $tokoB,
            'nama' => 'Supplier B',
            'kontak' => '0822',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $produkA = DB::table('produk')->insertGetId([
            'toko_id' => $tokoA,
            'nama' => 'Produk A',
            'satuan' => 'pcs',
            'stok_saat_ini' => 5,
            'stok_minimum' => 2,
            'kategori_id' => $kategoriA1,
            'supplier_id' => $supplierA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $produkB = DB::table('produk')->insertGetId([
            'toko_id' => $tokoB,
            'nama' => 'Produk B',
            'satuan' => 'pcs',
            'stok_saat_ini' => 3,
            'stok_minimum' => 2,
            'kategori_id' => $kategoriB1,
            'supplier_id' => $supplierB,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $transaksiA = DB::table('transaksi_stok')->insertGetId([
            'toko_id' => $tokoA,
            'produk_id' => $produkA,
            'user_id' => $userA,
            'tipe' => 'masuk',
            'jumlah' => 5,
            'tanggal' => '2026-12-20',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $transaksiB = DB::table('transaksi_stok')->insertGetId([
            'toko_id' => $tokoB,
            'produk_id' => $produkB,
            'user_id' => $userB,
            'tipe' => 'masuk',
            'jumlah' => 3,
            'tanggal' => '2026-12-20',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('log_transaksi')->insert([
            [
                'toko_id' => $tokoA,
                'transaksi_id' => $transaksiA,
                'produk_id' => $produkA,
                'user_id' => $userA,
                'aksi' => 'koreksi',
                'data_sebelum' => json_encode(['jumlah' => 4]),
                'data_sesudah' => json_encode(['jumlah' => 5]),
                'alasan' => 'Audit A',
                'created_at' => $now,
            ],
            [
                'toko_id' => $tokoB,
                'transaksi_id' => $transaksiB,
                'produk_id' => $produkB,
                'user_id' => $userB,
                'aksi' => 'koreksi',
                'data_sebelum' => json_encode(['jumlah' => 2]),
                'data_sesudah' => json_encode(['jumlah' => 3]),
                'alasan' => 'Audit B',
                'created_at' => $now,
            ],
        ]);

        $migration = require database_path('migrations/2026_12_20_000001_add_multi_toko_support.php');
        $indexMigration = require database_path('migrations/2026_12_20_000002_add_dasbor_performance_indexes.php');
        $arsipMigration = require database_path('migrations/2026_12_20_000003_add_is_active_to_produk_table.php');

        // Rollback nyata berjalan mundur per batch: migrasi terbaru dilepas lebih dulu.
        $arsipMigration->down();
        $indexMigration->down();
        $migration->down();

        $this->assertFalse(Schema::hasTable('toko'));

        foreach (['users', 'kategori', 'supplier', 'produk', 'transaksi_stok', 'log_transaksi'] as $tabel) {
            $this->assertFalse(Schema::hasColumn($tabel, 'toko_id'), "Kolom toko_id pada {$tabel} seharusnya sudah dihapus.");
        }

        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));

        // Data tetap utuh, nama kategori kembar dirapikan, dan unique global kembali berlaku.
        $this->assertSame(2, DB::table('users')->count());
        $this->assertSame(4, DB::table('kategori')->count());
        $this->assertSame(2, DB::table('supplier')->count());
        $this->assertSame(2, DB::table('produk')->count());
        $this->assertSame(2, DB::table('transaksi_stok')->count());
        $this->assertSame(2, DB::table('log_transaksi')->count());

        $namaKategori = DB::table('kategori')->orderBy('id')->pluck('nama', 'id');

        $this->assertSame($namaKembarPendek, $namaKategori[$kategoriA1]);
        $this->assertSame("{$namaKembarPendek} ({$tokoB})", $namaKategori[$kategoriB1]);
        $this->assertSame($namaKembarPanjang, $namaKategori[$kategoriA2]);
        $this->assertSame(255, mb_strlen((string) $namaKategori[$kategoriB2]));
        $this->assertStringEndsWith(" ({$tokoB})", (string) $namaKategori[$kategoriB2]);
        $this->assertSame(4, count(array_unique($namaKategori->all())));

        try {
            DB::table('kategori')->insert([
                'nama' => $namaKembarPendek,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('Unique global nama kategori seharusnya menolak duplikat setelah rollback.');
        } catch (QueryException) {
            // Duplikat ditolak oleh unique global yang sudah dipasang kembali.
        }

        DB::table('kategori')->insert([
            'nama' => 'Kategori Baru Setelah Rollback',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->assertSame(5, DB::table('kategori')->count());

        // Migrasi up kembali berhasil dan mem-backfill seluruh baris ke Toko Utama.
        $migration->up();
        $indexMigration->up();
        $arsipMigration->up();

        $this->assertTrue(Schema::hasTable('toko'));
        $tokoUtama = DB::table('toko')->where('nama', 'Toko Utama')->first();
        $this->assertNotNull($tokoUtama);
        $this->assertSame(1, DB::table('toko')->count());

        $jumlahBaris = [
            'users' => 2,
            'kategori' => 5,
            'supplier' => 2,
            'produk' => 2,
            'transaksi_stok' => 2,
            'log_transaksi' => 2,
        ];

        foreach ($jumlahBaris as $tabel => $jumlah) {
            $this->assertTrue(Schema::hasColumn($tabel, 'toko_id'));
            $this->assertSame(0, DB::table($tabel)->whereNull('toko_id')->count());
            $this->assertSame($jumlah, DB::table($tabel)->where('toko_id', $tokoUtama->id)->count());
        }

        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));

        try {
            DB::table('kategori')->insert([
                'toko_id' => $tokoUtama->id,
                'nama' => 'Kategori Baru Setelah Rollback',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('Unique komposit (toko_id, nama) seharusnya menolak duplikat dalam satu toko.');
        } catch (QueryException) {
            // Duplikat dalam toko yang sama ditolak setelah migrasi up kembali.
        }
    }
}
