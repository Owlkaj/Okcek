<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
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

        // Produk yang sudah punya transaksi tidak boleh dihapus dan menyarankan fitur Arsipkan
        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/produk/{$produk->id}")
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath(
                'message',
                'Produk "Materai 10.000" sudah memiliki histori transaksi sehingga tidak dapat dihapus. Gunakan fitur Arsipkan untuk menyembunyikannya dari daftar aktif.'
            );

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
                'password_confirmation' => 'rahasia123',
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

    public function test_pembuatan_staf_menormalisasi_email_dan_menolak_duplikat_beda_kapital(): void
    {
        $pemilik = User::factory()->pemilik()->create([
            'email' => 'pemilik@okcek.test',
        ]);

        $this->actingAs($pemilik)
            ->post('/pemilik/staf', [
                'nama' => '  Sinta Dewi  ',
                'email' => '  Sinta.Dewi@Okcek.Test  ',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/pemilik/staf')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'nama' => 'Sinta Dewi',
            'email' => 'sinta.dewi@okcek.test',
            'role' => User::ROLE_STAF,
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'Sinta.Dewi@Okcek.Test',
        ]);

        $this->actingAs($pemilik)
            ->postJson('/pemilik/staf', [
                'nama' => 'Sinta Duplikat',
                'email' => 'SINTA.DEWI@OKCEK.TEST',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->actingAs($pemilik)
            ->postJson('/pemilik/staf', [
                'nama' => 'Pemilik Duplikat',
                'email' => '  PEMILIK@OKCEK.TEST ',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_pembuatan_staf_menolak_konfirmasi_kata_sandi_kosong_atau_tidak_cocok(): void
    {
        $pemilik = User::factory()->pemilik()->create();

        $this->actingAs($pemilik)
            ->postJson('/pemilik/staf', [
                'nama' => 'Staf Tanpa Konfirmasi',
                'email' => 'tanpa.konfirmasi@okcek.test',
                'password' => 'rahasia123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($pemilik)
            ->postJson('/pemilik/staf', [
                'nama' => 'Staf Beda Sandi',
                'email' => 'beda.sandi@okcek.test',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password')
            ->assertJsonPath(
                'errors.password.0',
                'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.'
            );

        $this->assertDatabaseCount('users', 1);
    }

    public function test_ubah_kata_sandi_staf_merotasi_token_menghapus_sesi_dan_menjaga_aturan_bisnis(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $pemilikLain = User::factory()->pemilik()->create();
        $staf = User::factory()->create([
            'nama' => 'Raka Gudang',
            'password' => 'sandiLama123',
            'remember_token' => 'token-awal-staf',
        ]);

        $hashAwal = $staf->password;
        $tokenAwal = $staf->remember_token;

        // Validasi input kosong, < 8 karakter, dan konfirmasi tidak cocok
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$staf->id}/password", [
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$staf->id}/password", [
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$staf->id}/password", [
                'password' => 'sandiBaru123',
                'password_confirmation' => 'sandiBeda123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password')
            ->assertJsonPath(
                'errors.password.0',
                'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.'
            );

        $this->assertSame($hashAwal, $staf->fresh()->password);

        // Menolak ubah kata sandi diri sendiri maupun sesama pemilik satu toko
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$pemilik->id}/password", [
                'password' => 'sandiPemilikBaru1',
                'password_confirmation' => 'sandiPemilikBaru1',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$pemilikLain->id}/password", [
                'password' => 'sandiPemilikLain1',
                'password_confirmation' => 'sandiPemilikLain1',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        // Simulasikan sesi aktif milik staf di tabel sessions
        DB::table('sessions')->insert([
            'id' => 'sesi-staf-ubah-password',
            'user_id' => $staf->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Berhasil via Web Redirect
        $webResponse = $this->actingAs($pemilik)
            ->patch("/pemilik/staf/{$staf->id}/password", [
                'password' => 'sandiBaru123',
                'password_confirmation' => 'sandiBaru123',
            ])
            ->assertRedirect('/pemilik/staf')
            ->assertSessionHas('status', 'Kata sandi akun staf "Raka Gudang" berhasil diperbarui.')
            ->assertSessionHas('saved_row_id', $staf->id);

        $this->assertStringNotContainsString('sandiBaru123', (string) $webResponse->headers->get('Location'));
        $this->assertStringNotContainsString('sandiBaru123', json_encode(session()->all()) ?: '');

        $stafSetelahWeb = $staf->fresh();
        $this->assertTrue(Hash::check('sandiBaru123', $stafSetelahWeb->password));
        $this->assertNotSame($tokenAwal, $stafSetelahWeb->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $staf->id]);

        $tokenSetelahWeb = $stafSetelahWeb->remember_token;

        // Simulasikan sesi baru lalu ubah via JSON
        DB::table('sessions')->insert([
            'id' => 'sesi-staf-ubah-password-json',
            'user_id' => $staf->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $jsonResponse = $this->actingAs($pemilik)
            ->patchJson("/pemilik/staf/{$staf->id}/password", [
                'password' => 'sandiJsonBaru456',
                'password_confirmation' => 'sandiJsonBaru456',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'Kata sandi akun staf "Raka Gudang" berhasil diperbarui.',
                'data' => [
                    'id' => $staf->id,
                    'nama' => 'Raka Gudang',
                    'toko_id' => $pemilik->toko_id,
                ],
            ]);

        $this->assertStringNotContainsString('sandiJsonBaru456', (string) $jsonResponse->getContent());

        $stafSetelahJson = $staf->fresh();
        $this->assertTrue(Hash::check('sandiJsonBaru456', $stafSetelahJson->password));
        $this->assertNotSame($tokenSetelahWeb, $stafSetelahJson->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $staf->id]);
    }

    public function test_pencarian_master_data_mengescape_wildcard_like_persen_dan_underscore(): void
    {
        $pemilik = User::factory()->pemilik()->create();

        $katBiasa = Kategori::factory()->create(['nama' => 'Alat Tulis']);
        Kategori::factory()->create(['nama' => 'Diskon 50%']);
        Kategori::factory()->create(['nama' => 'Kode_Khusus']);
        Kategori::factory()->create(['nama' => 'Rak\\Besi']);

        $supBiasa = Supplier::factory()->create(['nama' => 'PT Sumber Makmur', 'kontak' => '08120000001']);
        Supplier::factory()->create(['nama' => 'CV Hemat 10%', 'kontak' => '08120000002']);
        Supplier::factory()->create(['nama' => 'UD Mitra_Abadi', 'kontak' => '08120000003']);
        Supplier::factory()->create(['nama' => 'Agen Resmi', 'kontak' => 'wa_khusus']);
        Supplier::factory()->create(['nama' => 'Toko\\Sentosa', 'kontak' => '08120000004']);

        Produk::factory()->create([
            'nama' => 'Pulpen Hitam',
            'kategori_id' => $katBiasa->id,
            'supplier_id' => $supBiasa->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Lakban 100% Kuat',
            'kategori_id' => $katBiasa->id,
            'supplier_id' => $supBiasa->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Kertas_Folio F4',
            'kategori_id' => $katBiasa->id,
            'supplier_id' => $supBiasa->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Kabel\\Roll',
            'kategori_id' => $katBiasa->id,
            'supplier_id' => $supBiasa->id,
        ]);

        // Pencarian q=% hanya mengembalikan data yang benar-benar mengandung '%'
        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?q='.urlencode('%'))
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Lakban 100% Kuat')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.nama', 'Diskon 50%')
            ->assertJsonCount(1, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.nama', 'CV Hemat 10%');

        $this->actingAs($pemilik)
            ->get('/pemilik/master-data?tab=produk&q='.urlencode('%'))
            ->assertOk()
            ->assertSee('Lakban 100% Kuat')
            ->assertDontSee('Pulpen Hitam')
            ->assertDontSee('Kertas_Folio F4');

        // Pencarian q=_ hanya mengembalikan data yang benar-benar mengandung '_'
        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?q=_')
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Kertas_Folio F4')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.nama', 'Kode_Khusus')
            ->assertJsonCount(2, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.nama', 'Agen Resmi')
            ->assertJsonPath('data.supplierList.1.nama', 'UD Mitra_Abadi');

        $this->actingAs($pemilik)
            ->get('/pemilik/master-data?tab=kategori&q=_')
            ->assertOk()
            ->assertSee('Kode_Khusus')
            ->assertDontSee('Alat Tulis')
            ->assertDontSee('Diskon 50%');

        $this->actingAs($pemilik)
            ->get('/pemilik/master-data?tab=pemasok&q=_')
            ->assertOk()
            ->assertSee('UD Mitra_Abadi')
            ->assertSee('Agen Resmi')
            ->assertDontSee('PT Sumber Makmur')
            ->assertDontSee('CV Hemat 10%');

        // Pencarian q=\ hanya mengembalikan data yang benar-benar mengandung '\'
        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?q='.urlencode('\\'))
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Kabel\\Roll')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.nama', 'Rak\\Besi')
            ->assertJsonCount(1, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.nama', 'Toko\\Sentosa');
    }

    public function test_cegah_nama_produk_duplikat_case_insensitive_per_toko_dan_boleh_jika_arsip(): void
    {
        $tokoA = Toko::factory()->create(['nama' => 'Toko A']);
        $tokoB = Toko::factory()->create(['nama' => 'Toko B']);
        $pemilikA = User::factory()->pemilik()->untukToko($tokoA)->create();
        $pemilikB = User::factory()->pemilik()->untukToko($tokoB)->create();
        $kategoriA = Kategori::factory()->untukToko($tokoA)->create();
        $supplierA = Supplier::factory()->untukToko($tokoA)->create();
        $kategoriB = Kategori::factory()->untukToko($tokoB)->create();
        $supplierB = Supplier::factory()->untukToko($tokoB)->create();

        // Buat produk pertama di Toko A
        $this->actingAs($pemilikA)
            ->postJson('/pemilik/produk', [
                'nama' => 'Kertas HVS A4',
                'satuan' => 'rim',
                'stok_minimum' => 5,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true);

        $produkA1 = Produk::query()->untukToko($tokoA->id)->where('nama', 'Kertas HVS A4')->firstOrFail();

        // Duplikat beda huruf kapital & spasi di toko yang sama ditolak 422
        $this->actingAs($pemilikA)
            ->postJson('/pemilik/produk', [
                'nama' => '  kertas hvs a4  ',
                'satuan' => 'pcs',
                'stok_minimum' => 2,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama')
            ->assertJsonPath(
                'errors.nama.0',
                'Nama produk tersebut sudah terdaftar di daftar produk aktif toko Anda.'
            );

        // Nama sama dengan produk sendiri saat update tetap boleh
        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkA1->id}", [
                'nama' => 'Kertas HVS A4',
                'satuan' => 'rim',
                'stok_minimum' => 8,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_minimum', 8);

        // Buat produk lain di Toko A lalu coba rename ke nama produk pertama -> ditolak 422
        $produkA2 = Produk::factory()->untukToko($tokoA)->create([
            'nama' => 'Pulpen Gel',
            'kategori_id' => $kategoriA->id,
            'supplier_id' => $supplierA->id,
        ]);

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkA2->id}", [
                'nama' => '  KERTAS HVS A4 ',
                'satuan' => 'pcs',
                'stok_minimum' => 3,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        // Nama yang sama di toko berbeda tetap diizinkan
        $this->actingAs($pemilikB)
            ->postJson('/pemilik/produk', [
                'nama' => 'Kertas HVS A4',
                'satuan' => 'rim',
                'stok_minimum' => 4,
                'kategori_id' => $kategoriB->id,
                'supplier_id' => $supplierB->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.toko_id', (int) $tokoB->id);

        // Setelah produk lama di Toko A diarsipkan, boleh buat produk bersih baru bernama sama
        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkA1->id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($pemilikA)
            ->postJson('/pemilik/produk', [
                'nama' => 'Kertas HVS A4',
                'satuan' => 'rim',
                'stok_minimum' => 6,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(2, Produk::query()->untukToko($tokoA->id)->where('nama', 'Kertas HVS A4')->count());
        $this->assertSame(1, Produk::query()->untukToko($tokoA->id)->aktif()->where('nama', 'Kertas HVS A4')->count());
    }

    public function test_arsip_dan_pulihkan_produk_menyaring_semua_halaman_dan_melindungi_histori(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create(['nama' => 'Dokumen']);
        $supplier = Supplier::factory()->create(['nama' => 'Agen Pos']);

        $produkAktif = Produk::factory()->create([
            'nama' => 'Amplop Putih',
            'stok_saat_ini' => 2,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $produkArsip = Produk::factory()->create([
            'nama' => 'Materai Lama',
            'stok_saat_ini' => 5,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $transaksiLama = TransaksiStok::factory()->create([
            'produk_id' => $produkArsip->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 5,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        // Arsipkan via Web Redirect (default status=aktif)
        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produkArsip->id}/status")
            ->assertRedirect('/pemilik/master-data?tab=produk&status=aktif')
            ->assertSessionHas(
                'status',
                'Produk "Materai Lama" berhasil diarsipkan dan disembunyikan dari daftar aktif.'
            )
            ->assertSessionHas('saved_row_id', $produkArsip->id);

        $this->assertFalse($produkArsip->fresh()->is_active);

        // Master Data: default hanya aktif, ?status=arsip hanya arsip, ?status=semua keduanya
        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data')
            ->assertOk()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.counts.produk', 1)
            ->assertJsonPath('data.counts.produk_arsip', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.id', $produkAktif->id)
            ->assertJsonPath('data.produkList.0.is_active', true);

        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?status=arsip')
            ->assertOk()
            ->assertJsonPath('data.status', 'arsip')
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.id', $produkArsip->id)
            ->assertJsonPath('data.produkList.0.is_active', false);

        $this->actingAs($pemilik)
            ->getJson('/pemilik/master-data?status=semua')
            ->assertOk()
            ->assertJsonPath('data.status', 'semua')
            ->assertJsonCount(2, 'data.produkList');

        // /stok hanya menampilkan produk aktif dan jumlah kategori hanya menghitung aktif
        $this->actingAs($staf)
            ->getJson('/stok')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 1)
            ->assertJsonPath('data.kategoriList.0.jumlah_produk', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.id', $produkAktif->id);

        // /pemilik/dasbor dan /pemilik/daftar-belanja tidak menampilkan produk arsip
        $this->actingAs($pemilik)
            ->getJson('/pemilik/dasbor')
            ->assertOk()
            ->assertJsonPath('data.kpi.total_produk_aktif', 1)
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.produk_id', $produkAktif->id)
            ->assertJsonCount(1, 'data.produkOptions')
            ->assertJsonPath('data.produkOptions.0.id', $produkAktif->id);

        $this->actingAs($pemilik)
            ->getJson('/pemilik/daftar-belanja?hari=7')
            ->assertOk()
            ->assertJsonPath('data.ringkasanTotal.jumlah_produk', 1)
            ->assertJsonCount(1, 'data.grupSupplier.0.items')
            ->assertJsonPath('data.grupSupplier.0.items.0.produk_id', $produkAktif->id);

        // Transaksi stok baru untuk produk arsip ditolak 422
        $this->actingAs($staf)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produkArsip->id,
                'tipe' => TransaksiStok::TIPE_MASUK,
                'jumlah' => 3,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('produk_id')
            ->assertJsonPath(
                'errors.produk_id.0',
                'Produk "Materai Lama" sedang diarsipkan sehingga tidak bisa menerima transaksi baru.'
            );

        $this->assertSame(5, $produkArsip->fresh()->stok_saat_ini);

        // Koreksi transaksi lama pada produk arsip tetap diperbolehkan untuk audit
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$transaksiLama->id}", [
                'jumlah' => 6,
                'catatan' => 'Koreksi histori arsip',
                'alasan' => 'Penyesuaian catatan lama',
            ])
            ->assertOk();

        $this->assertSame(6, $produkArsip->fresh()->stok_saat_ini);

        // /riwayat tetap menampilkan produk arsip beserta seluruh transaksinya
        $this->actingAs($pemilik)
            ->getJson("/riwayat?produk_id={$produkArsip->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.produkList')
            ->assertJsonPath('data.produkTerpilih.id', $produkArsip->id)
            ->assertJsonPath('data.produkTerpilih.is_active', false)
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', $transaksiLama->id);

        // Pulihkan via JSON 200
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/produk/{$produkArsip->id}/status")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'Produk "Materai Lama" berhasil dipulihkan ke daftar produk aktif.',
                'data' => [
                    'id' => $produkArsip->id,
                    'nama' => 'Materai Lama',
                    'is_active' => true,
                    'toko_id' => $pemilik->toko_id,
                ],
            ]);

        $this->assertTrue($produkArsip->fresh()->is_active);
        $this->actingAs($staf)
            ->getJson('/stok')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 2);
    }

    public function test_pulihkan_produk_arsip_ditolak_bila_bentrok_nama_aktif_dan_edit_metadata_tetap_diizinkan(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create(['nama' => 'ATK']);
        $supplier = Supplier::factory()->create(['nama' => 'Sumber Jaya']);

        // Produk lama diarsipkan dengan nama punya spasi & beda kapital
        $produkArsip = Produk::factory()->create([
            'nama' => '  Kertas HVS A4  ',
            'satuan' => 'rim',
            'stok_saat_ini' => 5,
            'stok_minimum' => 2,
            'is_active' => false,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        // Produk aktif baru dengan nama sama (case-insensitive & trimmed)
        Produk::factory()->create([
            'nama' => 'kertas hvs a4',
            'satuan' => 'rim',
            'stok_saat_ini' => 10,
            'stok_minimum' => 3,
            'is_active' => true,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $expectedMessage = 'Produk "  Kertas HVS A4  " tidak dapat dipulihkan karena sudah ada produk aktif lain dengan nama yang sama. Ubah nama salah satu produk terlebih dahulu.';

        // Restore via JSON ditolak 422 dan status tetap arsip
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/produk/{$produkArsip->id}/status", ['status' => 'arsip'])
            ->assertUnprocessable()
            ->assertJson([
                'ok' => false,
                'message' => $expectedMessage,
                'errors' => [
                    'produk' => [$expectedMessage],
                ],
            ]);

        $this->assertFalse($produkArsip->fresh()->is_active);

        // Restore via Web ditolak (redirect + error_banner) dan mempertahankan filter status=arsip
        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produkArsip->id}/status", ['status' => 'arsip'])
            ->assertRedirect('/pemilik/master-data?tab=produk&status=arsip')
            ->assertSessionHas('error_banner', $expectedMessage);

        $this->assertFalse($produkArsip->fresh()->is_active);

        // Update metadata produk arsip tetap diizinkan meski namanya sama dengan produk aktif baru
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/produk/{$produkArsip->id}", [
                'nama' => 'Kertas HVS A4',
                'satuan' => 'rim',
                'stok_minimum' => 7,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.stok_minimum', 7)
            ->assertJsonPath('data.is_active', false);

        // Masih ditolak dipulihkan karena nama masih bentrok dengan produk aktif
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/produk/{$produkArsip->id}/status")
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);

        $this->assertFalse($produkArsip->fresh()->is_active);

        // Setelah nama produk arsip diganti menjadi unik, pemulihan diizinkan
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/produk/{$produkArsip->id}", [
                'nama' => 'Kertas HVS A4 Lama',
                'satuan' => 'rim',
                'stok_minimum' => 7,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Kertas HVS A4 Lama');

        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produkArsip->id}/status", ['status' => 'arsip'])
            ->assertRedirect('/pemilik/master-data?tab=produk&status=arsip')
            ->assertSessionHas(
                'status',
                'Produk "Kertas HVS A4 Lama" berhasil dipulihkan ke daftar produk aktif.'
            );

        $this->assertTrue($produkArsip->fresh()->is_active);
    }

    public function test_redirect_toggle_status_produk_mempertahankan_filter_dan_fallback_aktif(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        $produk = Produk::factory()->create([
            'nama' => 'Stapler Kantor',
            'is_active' => true,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        // Arsipkan dari filter status=semua -> redirect mempertahankan status=semua
        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produk->id}/status", ['status' => 'semua'])
            ->assertRedirect('/pemilik/master-data?tab=produk&status=semua');
        $this->assertFalse($produk->fresh()->is_active);

        // Pulihkan dari filter status=arsip -> redirect mempertahankan status=arsip
        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produk->id}/status", ['status' => 'arsip'])
            ->assertRedirect('/pemilik/master-data?tab=produk&status=arsip');
        $this->assertTrue($produk->fresh()->is_active);

        // Nilai status tidak valid -> fallback ke status=aktif
        $this->actingAs($pemilik)
            ->patch("/pemilik/produk/{$produk->id}/status", ['status' => 'tidak-valid'])
            ->assertRedirect('/pemilik/master-data?tab=produk&status=aktif');
        $this->assertFalse($produk->fresh()->is_active);
    }
}
