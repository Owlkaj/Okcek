<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_t4_validasi_produk_menolak_nama_kosong_dan_stok_minimum_negatif(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($pemilik)
            ->from('/pemilik/master-data')
            ->post('/pemilik/produk', [
                'nama' => '   ',
                'satuan' => 'lembar',
                'stok_minimum' => -2,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertRedirect('/pemilik/master-data')
            ->assertSessionHasErrors(['nama', 'stok_minimum']);

        $this->assertDatabaseCount('produk', 0);
    }

    public function test_crud_produk_dan_stok_awal_positif_otomatis_mencatat_ledger_masuk_t13(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create(['nama' => 'Dokumen']);
        $supplier = Supplier::factory()->create(['nama' => 'Agen Pos']);

        // Produk baru dengan stok_awal = 25 harus membuat produk + 1 transaksi masuk atomik
        $this->actingAs($pemilik)
            ->postJson('/pemilik/produk', [
                'nama' => 'Materai 10.000',
                'satuan' => 'lembar',
                'stok_minimum' => 15,
                'stok_awal' => 25,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.stok_saat_ini', 25);

        $produk = Produk::query()->where('nama', 'Materai 10.000')->firstOrFail();

        $this->assertDatabaseHas('transaksi_stok', [
            'produk_id' => $produk->id,
            'user_id' => $pemilik->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 25,
            'catatan' => 'Stok awal produk',
        ]);

        // Produk yang sudah punya transaksi tidak boleh dihapus
        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/produk/{$produk->id}")
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        $this->assertDatabaseHas('produk', ['id' => $produk->id]);

        // Produk baru tanpa stok_awal (0) boleh diubah lalu dihapus
        $this->actingAs($pemilik)
            ->post('/pemilik/produk', [
                'nama' => 'Amplop Coklat',
                'satuan' => 'pak',
                'stok_minimum' => 6,
                'stok_awal' => 0,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertRedirect('/pemilik/master-data?tab=produk');

        $amplop = Produk::query()->where('nama', 'Amplop Coklat')->firstOrFail();
        $this->assertSame(0, $amplop->transaksiStok()->count());

        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$amplop->id}", [
                'nama' => 'Amplop Coklat Folio',
                'satuan' => 'pak',
                'stok_minimum' => 8,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertRedirect('/pemilik/master-data?tab=produk');

        $this->assertDatabaseHas('produk', [
            'id' => $amplop->id,
            'nama' => 'Amplop Coklat Folio',
            'stok_minimum' => 8,
            'stok_saat_ini' => 0,
        ]);

        $this->actingAs($pemilik)
            ->delete("/pemilik/produk/{$amplop->id}")
            ->assertRedirect('/pemilik/master-data?tab=produk');

        $this->assertDatabaseMissing('produk', ['id' => $amplop->id]);
    }

    public function test_t9_crud_kategori_dan_supplier_memblokir_hapus_jika_masih_memiliki_produk(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategoriTerpakai = Kategori::factory()->create(['nama' => 'Kertas']);
        $kategoriKosong = Kategori::factory()->create(['nama' => 'Lainnya']);
        $supplierTerpakai = Supplier::factory()->create(['nama' => 'CV Kertas Jaya']);
        $supplierKosong = Supplier::factory()->create(['nama' => 'Agen Cadangan']);

        Produk::factory()->create([
            'nama' => 'Kertas HVS A4',
            'kategori_id' => $kategoriTerpakai->id,
            'supplier_id' => $supplierTerpakai->id,
        ]);

        // Buat & validasi unik kategori
        $this->actingAs($pemilik)
            ->post('/pemilik/kategori', ['nama' => 'Alat Tulis'])
            ->assertRedirect('/pemilik/master-data?tab=kategori');

        $this->actingAs($pemilik)
            ->postJson('/pemilik/kategori', ['nama' => 'Alat Tulis'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        // Blokir hapus kategori yang masih dipakai produk
        $this->actingAs($pemilik)
            ->delete("/pemilik/kategori/{$kategoriTerpakai->id}")
            ->assertRedirect('/pemilik/master-data?tab=kategori')
            ->assertSessionHas('error_banner', 'Kategori "Kertas" masih dipakai oleh 1 produk. Pindahkan atau hapus produk terkait sebelum menghapus kategori ini.');

        $this->assertDatabaseHas('kategori', ['id' => $kategoriTerpakai->id]);

        // Kategori kosong dapat dihapus
        $this->actingAs($pemilik)
            ->delete("/pemilik/kategori/{$kategoriKosong->id}")
            ->assertRedirect('/pemilik/master-data?tab=kategori')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('kategori', ['id' => $kategoriKosong->id]);

        // Blokir hapus pemasok yang masih dipakai produk
        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/supplier/{$supplierTerpakai->id}")
            ->assertUnprocessable()
            ->assertJson([
                'ok' => false,
                'message' => 'Pemasok "CV Kertas Jaya" masih dipakai oleh 1 produk. Pindahkan atau hapus produk terkait sebelum menghapus pemasok ini.',
            ]);

        $this->assertDatabaseHas('supplier', ['id' => $supplierTerpakai->id]);

        // Pemasok kosong dapat diubah & dihapus
        $this->actingAs($pemilik)
            ->patch("/pemilik/supplier/{$supplierKosong->id}", [
                'nama' => 'Agen Baru',
                'kontak' => '08123456789',
            ])
            ->assertRedirect('/pemilik/master-data?tab=pemasok');

        $this->assertDatabaseHas('supplier', [
            'id' => $supplierKosong->id,
            'nama' => 'Agen Baru',
            'kontak' => '08123456789',
        ]);

        $this->actingAs($pemilik)
            ->delete("/pemilik/supplier/{$supplierKosong->id}")
            ->assertRedirect('/pemilik/master-data?tab=pemasok');

        $this->assertDatabaseMissing('supplier', ['id' => $supplierKosong->id]);
    }

    public function test_pencarian_master_data_mengembalikan_payload_kontrak_api(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategoriKertas = Kategori::factory()->create(['nama' => 'Kertas']);
        $kategoriDokumen = Kategori::factory()->create(['nama' => 'Dokumen']);
        $supplierJaya = Supplier::factory()->create(['nama' => 'CV Jaya']);
        $supplierMandiri = Supplier::factory()->create(['nama' => 'UD Mandiri']);

        Produk::factory()->diBawahMinimum()->create([
            'nama' => 'Kertas A4 70gr',
            'kategori_id' => $kategoriKertas->id,
            'supplier_id' => $supplierJaya->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Map Plastik',
            'stok_saat_ini' => 25,
            'stok_minimum' => 5,
            'kategori_id' => $kategoriDokumen->id,
            'supplier_id' => $supplierMandiri->id,
        ]);

        $this->actingAs($pemilik)
            ->get('/pemilik/master-data?tab=produk&q=kertas')
            ->assertOk()
            ->assertSee('Kertas A4 70gr')
            ->assertDontSee('Map Plastik');

        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?tab=produk&q=kertas')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.counts.produk', 2)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Kertas A4 70gr')
            ->assertJsonPath('data.produkList.0.is_di_bawah_minimum', true)
            ->assertJsonPath('data.produkList.0.bisa_dihapus', true);
    }

    public function test_daftar_staf_hanya_menampilkan_akun_staf_dan_mendukung_json(): void
    {
        $pemilik = User::factory()->pemilik()->create(['nama' => 'Sari Pemilik']);
        User::factory()->pemilik()->create(['nama' => 'Pemilik Cadangan']);
        $staf = User::factory()->create(['nama' => 'Budi Gudang']);

        $this->actingAs($pemilik)
            ->get('/pemilik/staf')
            ->assertOk()
            ->assertSee('Budi Gudang')
            ->assertDontSee('Pemilik Cadangan');

        $this->actingAs($pemilik)
            ->getJson('/pemilik/staf')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'data.stafList')
            ->assertJsonPath('data.stafList.0.id', $staf->id);
    }

    public function test_kelola_akun_staf_membuat_menonaktifkan_membersihkan_sesi_dan_blokir_diri_sendiri(): void
    {
        $pemilik = User::factory()->pemilik()->create();

        $this->actingAs($pemilik)
            ->post('/pemilik/staf', [
                'nama' => 'Raka Pratama',
                'email' => 'raka@okcek.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/pemilik/staf')
            ->assertSessionHas('status');

        $staf = User::query()->where('email', 'raka@okcek.test')->firstOrFail();
        $this->assertSame(User::ROLE_STAF, $staf->role);
        $this->assertTrue($staf->is_active);
        $this->assertTrue(Hash::check('rahasia123', $staf->password));

        // Simulasikan sesi aktif milik staf di tabel sessions
        DB::table('sessions')->insert([
            'id' => 'sesi-staf-raka',
            'user_id' => $staf->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Nonaktifkan staf & verifikasi sesi terhapus
        $this->actingAs($pemilik)
            ->patch("/pemilik/staf/{$staf->id}/status")
            ->assertRedirect('/pemilik/staf')
            ->assertSessionHas('status');

        $this->assertFalse($staf->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $staf->id]);

        // Aktifkan kembali staf
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$staf->id}/status")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.is_active', true);

        $this->assertTrue($staf->fresh()->is_active);

        // Pemilik tidak dapat menonaktifkan dirinya sendiri
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$pemilik->id}/status")
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        $this->assertTrue($pemilik->fresh()->is_active);
    }
}
