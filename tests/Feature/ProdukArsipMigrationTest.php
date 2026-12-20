<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProdukArsipMigrationTest extends TestCase
{
    private mixed $databaseAsli = null;

    private ?string $databasePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseAsli = config('database.connections.sqlite.database');
        $this->databasePath = tempnam(sys_get_temp_dir(), 'okcek-arsip-');

        if ($this->databasePath === false) {
            $this->fail('Gagal membuat basis data SQLite sementara untuk uji migrasi arsip produk.');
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

    public function test_kolom_dan_index_is_active_produk_dibuat_dan_bisa_dirollback(): void
    {
        $indexName = 'produk_toko_id_is_active_nama_index';

        $this->assertTrue(Schema::hasColumn('produk', 'is_active'));
        $this->assertContains($indexName, $this->namaIndex('produk'));

        $migration = require database_path('migrations/2026_12_20_000003_add_is_active_to_produk_table.php');

        $migration->down();

        $this->assertFalse(Schema::hasColumn('produk', 'is_active'));
        $this->assertNotContains($indexName, $this->namaIndex('produk'));

        $migration->up();

        $this->assertTrue(Schema::hasColumn('produk', 'is_active'));
        $this->assertContains($indexName, $this->namaIndex('produk'));
    }

    /**
     * @return list<string>
     */
    private function namaIndex(string $tabel): array
    {
        return array_column(Schema::getIndexes($tabel), 'name');
    }
}
