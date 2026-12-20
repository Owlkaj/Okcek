<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceIndexMigrationTest extends TestCase
{
    private mixed $databaseAsli = null;

    private ?string $databasePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseAsli = config('database.connections.sqlite.database');
        $this->databasePath = tempnam(sys_get_temp_dir(), 'okcek-index-');

        if ($this->databasePath === false) {
            $this->fail('Gagal membuat basis data SQLite sementara untuk uji migrasi index.');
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

    public function test_index_dasbor_dibuat_saat_migrasi_dan_dihapus_saat_rollback(): void
    {
        $indexProduk = 'produk_toko_id_nama_index';
        $indexRiwayatProduk = 'transaksi_stok_toko_id_produk_id_tanggal_index';
        $indexKeluar = 'transaksi_stok_toko_id_tipe_tanggal_id_index';

        $this->assertContains($indexProduk, $this->namaIndex('produk'));
        $this->assertContains($indexRiwayatProduk, $this->namaIndex('transaksi_stok'));
        $this->assertContains($indexKeluar, $this->namaIndex('transaksi_stok'));

        $migration = require database_path('migrations/2026_12_20_000002_add_dasbor_performance_indexes.php');

        $migration->down();

        $this->assertNotContains($indexProduk, $this->namaIndex('produk'));
        $this->assertNotContains($indexRiwayatProduk, $this->namaIndex('transaksi_stok'));
        $this->assertNotContains($indexKeluar, $this->namaIndex('transaksi_stok'));

        $migration->up();

        $this->assertContains($indexProduk, $this->namaIndex('produk'));
        $this->assertContains($indexRiwayatProduk, $this->namaIndex('transaksi_stok'));
        $this->assertContains($indexKeluar, $this->namaIndex('transaksi_stok'));
    }

    /**
     * @return list<string>
     */
    private function namaIndex(string $tabel): array
    {
        return array_column(Schema::getIndexes($tabel), 'name');
    }
}
