<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
use App\Models\TransaksiStok;
use App\Models\User;
use App\Services\StokTransaksiService;
use Database\Seeders\OkcekDemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTokoIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dua_pendaftar_mendapat_toko_berbeda_dengan_nama_default_dan_nama_kustom(): void
    {
        $this->postJson('/register', [
            'nama' => 'Andi Wijaya',
            'email' => 'andi@okcek.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.toko.nama', 'Toko Andi Wijaya')
            ->assertJsonPath('data.user.nama_toko', 'Toko Andi Wijaya');

        $tokoAndi = Toko::query()->where('nama', 'Toko Andi Wijaya')->firstOrFail();
        $userAndi = User::query()->where('email', 'andi@okcek.test')->firstOrFail();
        $this->assertSame((int) $tokoAndi->id, (int) $userAndi->toko_id);
        $this->assertSame('Toko Andi Wijaya', $userAndi->toko->nama);
        $this->assertSame('Toko Andi Wijaya', $userAndi->namaToko());

        $this->postJson('/logout')->assertOk();

        $this->postJson('/register', [
            'nama' => 'Budi Santoso',
            'nama_toko' => '  Toko Makmur Jaya  ',
            'email' => 'budi@okcek.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.toko.nama', 'Toko Makmur Jaya')
            ->assertJsonPath('data.user.nama_toko', 'Toko Makmur Jaya');

        $tokoBudi = Toko::query()->where('nama', 'Toko Makmur Jaya')->firstOrFail();
        $userBudi = User::query()->where('email', 'budi@okcek.test')->firstOrFail();
        $this->assertSame((int) $tokoBudi->id, (int) $userBudi->toko_id);
        $this->assertNotSame((int) $tokoAndi->id, (int) $tokoBudi->id);
        $this->assertNotSame((int) $userAndi->toko_id, (int) $userBudi->toko_id);
        $this->assertDatabaseHas('toko', ['id' => $tokoAndi->id, 'nama' => 'Toko Andi Wijaya']);
        $this->assertDatabaseHas('toko', ['id' => $tokoBudi->id, 'nama' => 'Toko Makmur Jaya']);

        $this->postJson('/logout')->assertOk();

        // Nama toko yang melebihi 120 karakter ditolak validasi.
        $this->postJson('/register', [
            'nama' => 'Validasi Toko',
            'nama_toko' => str_repeat('X', 121),
            'email' => 'validasi@okcek.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama_toko');

        // Nama bawaan "Toko {nama}" dipotong aman sampai 120 karakter.
        $namaPanjang = str_repeat('N', 120);
        $this->postJson('/register', [
            'nama' => $namaPanjang,
            'email' => 'panjang@okcek.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertCreated();

        $tokoPanjang = Toko::query()->whereHas('users', fn ($query) => $query->where('email', 'panjang@okcek.test'))->firstOrFail();
        $this->assertSame(120, mb_strlen($tokoPanjang->nama));
        $this->assertSame(mb_substr('Toko '.$namaPanjang, 0, 120), $tokoPanjang->nama);
    }

    public function test_nama_kategori_unik_per_toko_tetapi_boleh_sama_di_toko_berbeda(): void
    {
        $tokoA = $this->buatToko('Toko A');
        $tokoB = $this->buatToko('Toko B');
        $pemilikA = $this->buatPemilik($tokoA);
        $pemilikB = $this->buatPemilik($tokoB);

        $this->actingAs($pemilikA)
            ->postJson('/pemilik/kategori', ['nama' => 'Elektronik'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Elektronik')
            ->assertJsonPath('data.toko_id', (int) $tokoA->id);

        $this->actingAs($pemilikA)
            ->postJson('/pemilik/kategori', ['nama' => 'Elektronik'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        $this->actingAs($pemilikB)
            ->postJson('/pemilik/kategori', ['nama' => 'Elektronik'])
            ->assertCreated()
            ->assertJsonPath('data.toko_id', (int) $tokoB->id);

        $kategoriA = Kategori::query()->where('toko_id', $tokoA->id)->where('nama', 'Elektronik')->firstOrFail();
        $kategoriB = Kategori::query()->where('toko_id', $tokoB->id)->where('nama', 'Elektronik')->firstOrFail();

        $this->assertSame(2, Kategori::query()->where('nama', 'Elektronik')->count());
        $this->assertNotSame((int) $kategoriA->id, (int) $kategoriB->id);

        // Mengubah nama kategori ke nama yang sudah ada di toko sendiri ditolak.
        $this->actingAs($pemilikB)
            ->postJson('/pemilik/kategori', ['nama' => 'Peralatan'])
            ->assertCreated();

        $this->actingAs($pemilikB)
            ->patchJson("/pemilik/kategori/{$kategoriB->id}", ['nama' => 'Peralatan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        // Nama yang sama dengan dirinya sendiri tetap boleh dan toko tidak berubah.
        $this->actingAs($pemilikB)
            ->patchJson("/pemilik/kategori/{$kategoriB->id}", ['nama' => 'Elektronik'])
            ->assertOk()
            ->assertJsonPath('data.toko_id', (int) $tokoB->id);

        // Mengubah kategori toko lain ditolak 403.
        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/kategori/{$kategoriB->id}", ['nama' => 'Elektronik'])
            ->assertForbidden();
    }

    public function test_isolasi_produk_kategori_supplier_stok_riwayat_dasbor_belanja_dan_staf(): void
    {
        $tokoA = $this->buatToko('Toko A');
        $tokoB = $this->buatToko('Toko B');
        $pemilikA = $this->buatPemilik($tokoA);
        $pemilikB = $this->buatPemilik($tokoB);
        $stafA = $this->buatStaf($tokoA);
        $stafB = $this->buatStaf($tokoB);

        $kategoriA = Kategori::factory()->untukToko($tokoA)->create(['nama' => 'Kategori Sama']);
        $kategoriB = Kategori::factory()->untukToko($tokoB)->create(['nama' => 'Kategori Sama']);
        $supplierA = Supplier::factory()->untukToko($tokoA)->create(['nama' => 'Supplier A', 'kontak' => '0811']);
        $supplierB = Supplier::factory()->untukToko($tokoB)->create(['nama' => 'Supplier B', 'kontak' => '0822']);

        $produkA = $this->buatProduk($tokoA, $kategoriA, $supplierA, [
            'nama' => 'Pulpen A',
            'stok_saat_ini' => 5,
            'stok_minimum' => 10,
        ]);
        $produkB = $this->buatProduk($tokoB, $kategoriB, $supplierB, [
            'nama' => 'Pulpen B',
            'stok_saat_ini' => 3,
            'stok_minimum' => 10,
        ]);

        $transaksiA = TransaksiStok::factory()->untukToko($tokoA)->create([
            'produk_id' => $produkA->id,
            'user_id' => $stafA->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 5,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);
        $transaksiB = TransaksiStok::factory()->untukToko($tokoB)->create([
            'produk_id' => $produkB->id,
            'user_id' => $stafB->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 3,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        LogTransaksi::query()->create([
            'toko_id' => $tokoA->id,
            'transaksi_id' => $transaksiA->id,
            'produk_id' => $produkA->id,
            'user_id' => $pemilikA->id,
            'aksi' => LogTransaksi::AKSI_KOREKSI,
            'data_sebelum' => ['jumlah' => 4],
            'data_sesudah' => ['jumlah' => 5],
            'alasan' => 'Audit toko A',
        ]);

        // Relasi dan scope toko bekerja konsisten.
        $this->assertTrue($produkA->toko->is($tokoA));
        $this->assertTrue($transaksiB->toko->is($tokoB));
        $this->assertSame(1, Produk::query()->untukToko($tokoA->id)->count());
        $this->assertSame(1, Produk::query()->untukToko($tokoB->id)->count());
        $this->assertSame(1, Kategori::query()->untukToko($tokoA->id)->count());
        $this->assertSame(1, Supplier::query()->untukToko($tokoB->id)->count());
        $this->assertSame(1, TransaksiStok::query()->untukToko($tokoA->id)->count());
        $this->assertSame(1, LogTransaksi::query()->untukToko($tokoA->id)->count());

        // GET /stok: masing-masing staf hanya melihat produk & kategori tokonya.
        $this->actingAs($stafA)
            ->getJson('/stok')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.nama', 'Kategori Sama')
            ->assertJsonPath('data.kategoriList.0.jumlah_produk', 1);

        $this->actingAs($stafB)
            ->getJson('/stok')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B')
            ->assertJsonPath('data.produkList.0.stok_saat_ini', 3);

        // Filter kategori toko lain ditolak 422.
        $this->actingAs($stafA)
            ->getJson("/stok?kategori_id={$kategoriB->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kategori_id');

        // Master data hanya memuat data toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/master-data')
            ->assertOk()
            ->assertJsonPath('data.counts', ['produk' => 1, 'produk_arsip' => 0, 'kategori' => 1, 'supplier' => 1])
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.nama', 'Kategori Sama')
            ->assertJsonCount(1, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.nama', 'Supplier A');

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/master-data')
            ->assertOk()
            ->assertJsonPath('data.counts', ['produk' => 1, 'produk_arsip' => 0, 'kategori' => 1, 'supplier' => 1])
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B')
            ->assertJsonPath('data.supplierList.0.nama', 'Supplier B');

        // Riwayat & audit log hanya untuk produk dan transaksi toko sendiri.
        $this->actingAs($stafA)
            ->getJson("/riwayat?produk_id={$produkA->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiA->id)
            ->assertJsonPath('data.logPerubahanList', null);

        $this->actingAs($stafA)
            ->getJson("/riwayat?produk_id={$produkB->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('produk_id');

        $this->actingAs($pemilikB)
            ->getJson("/riwayat?produk_id={$produkB->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiB->id)
            ->assertJsonCount(0, 'data.logPerubahanList');

        $this->actingAs($pemilikA)
            ->getJson("/riwayat?produk_id={$produkA->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.logPerubahanList')
            ->assertJsonPath('data.logPerubahanList.0.alasan', 'Audit toko A');

        // Dasbor, prediksi, dan produkOptions terisolasi per toko.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/dasbor')
            ->assertOk()
            ->assertJsonPath('data.kpi.total_produk_aktif', 1)
            ->assertJsonPath('data.kpi.total_kategori', 1)
            ->assertJsonPath('data.kpi.total_supplier', 1)
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.produkOptions')
            ->assertJsonPath('data.produkOptions.0.nama', 'Pulpen A');

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/dasbor')
            ->assertOk()
            ->assertJsonPath('data.kpi.total_produk_aktif', 1)
            ->assertJsonPath('data.kpi.total_kategori', 1)
            ->assertJsonPath('data.kpi.total_supplier', 1)
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.nama', 'Pulpen B')
            ->assertJsonCount(1, 'data.produkOptions')
            ->assertJsonPath('data.produkOptions.0.nama', 'Pulpen B');

        // Daftar belanja hanya memuat produk & pemasok toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/daftar-belanja?hari=7')
            ->assertOk()
            ->assertJsonPath('data.ringkasanTotal.jumlah_produk', 1)
            ->assertJsonCount(1, 'data.grupSupplier')
            ->assertJsonPath('data.grupSupplier.0.supplier.nama', 'Supplier A')
            ->assertJsonPath('data.grupSupplier.0.items.0.nama', 'Pulpen A');

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/daftar-belanja?hari=7')
            ->assertOk()
            ->assertJsonPath('data.ringkasanTotal.jumlah_produk', 1)
            ->assertJsonCount(1, 'data.grupSupplier')
            ->assertJsonPath('data.grupSupplier.0.supplier.nama', 'Supplier B')
            ->assertJsonPath('data.grupSupplier.0.items.0.nama', 'Pulpen B');

        // Daftar akun staf hanya memuat staf toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/staf')
            ->assertOk()
            ->assertJsonCount(1, 'data.stafList')
            ->assertJsonPath('data.stafList.0.id', (int) $stafA->id)
            ->assertJsonPath('data.stafList.0.transaksi_stok_count', 1);

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/staf')
            ->assertOk()
            ->assertJsonCount(1, 'data.stafList')
            ->assertJsonPath('data.stafList.0.id', (int) $stafB->id);

        // Nama toko aktif dibagikan ke view sesuai pengguna yang login.
        $this->actingAs($stafA)
            ->get('/stok')
            ->assertOk()
            ->assertViewHas('namaTokoAktif', 'Toko A');

        $this->actingAs($pemilikB)
            ->get('/pemilik/dasbor')
            ->assertOk()
            ->assertViewHas('namaTokoAktif', 'Toko B');

        // Factory transaksi terikat konsisten ke toko yang sama dengan produk & penggunanya.
        $transaksiOtomatis = TransaksiStok::factory()->untukToko($tokoB)->create();
        $this->assertSame((int) $tokoB->id, (int) $transaksiOtomatis->toko_id);
        $this->assertSame((int) $tokoB->id, (int) $transaksiOtomatis->produk->toko_id);
        $this->assertSame((int) $tokoB->id, (int) $transaksiOtomatis->user->toko_id);
    }

    public function test_staf_toko_a_hanya_melihat_dan_mencatat_stok_toko_a(): void
    {
        $tokoA = $this->buatToko('Toko A');
        $tokoB = $this->buatToko('Toko B');
        $pemilikA = $this->buatPemilik($tokoA);
        $pemilikB = $this->buatPemilik($tokoB);
        $stafA = $this->buatStaf($tokoA);
        $stafB = $this->buatStaf($tokoB);

        $kategoriA = Kategori::factory()->untukToko($tokoA)->create();
        $kategoriB = Kategori::factory()->untukToko($tokoB)->create();
        $supplierA = Supplier::factory()->untukToko($tokoA)->create();
        $supplierB = Supplier::factory()->untukToko($tokoB)->create();

        $produkA = $this->buatProduk($tokoA, $kategoriA, $supplierA, [
            'nama' => 'Produk A',
            'stok_saat_ini' => 10,
        ]);
        $produkB = $this->buatProduk($tokoB, $kategoriB, $supplierB, [
            'nama' => 'Produk B',
            'stok_saat_ini' => 10,
        ]);

        // Staf A mencatat barang masuk untuk produk toko A.
        $this->actingAs($stafA)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produkA->id,
                'tipe' => TransaksiStok::TIPE_MASUK,
                'jumlah' => 5,
            ])
            ->assertCreated()
            ->assertJsonPath('data.stok_sebelum', 10)
            ->assertJsonPath('data.stok_saat_ini', 15);

        $this->assertSame(15, $produkA->fresh()->stok_saat_ini);
        $transaksiA = TransaksiStok::query()->where('produk_id', $produkA->id)->firstOrFail();
        $this->assertSame((int) $tokoA->id, (int) $transaksiA->toko_id);
        $this->assertSame((int) $stafA->id, (int) $transaksiA->user_id);

        // Staf A tidak dapat mencatat transaksi untuk produk toko B.
        $this->actingAs($stafA)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produkB->id,
                'tipe' => TransaksiStok::TIPE_MASUK,
                'jumlah' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('produk_id');

        $this->assertSame(10, $produkB->fresh()->stok_saat_ini);
        $this->assertSame(0, TransaksiStok::query()->where('produk_id', $produkB->id)->count());

        // Staf B mencatat transaksi untuk produk toko B dan hanya melihat riwayat tokonya.
        $this->actingAs($stafB)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produkB->id,
                'tipe' => TransaksiStok::TIPE_KELUAR,
                'jumlah' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('data.stok_saat_ini', 6);

        $transaksiB = TransaksiStok::query()->where('produk_id', $produkB->id)->firstOrFail();
        $this->assertSame((int) $tokoB->id, (int) $transaksiB->toko_id);

        $this->actingAs($stafA)
            ->getJson("/riwayat?produk_id={$produkA->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiA->id);

        $this->actingAs($stafA)
            ->getJson("/riwayat?produk_id={$produkB->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('produk_id');

        $this->actingAs($stafB)
            ->getJson("/riwayat?produk_id={$produkB->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiB->id);

        // Verifikasi lapis kedua di service: aktor toko A ditolak saat menyentuh produk/transaksi toko B.
        $service = app(StokTransaksiService::class);

        try {
            $service->catatTransaksi((int) $produkB->id, $stafA, TransaksiStok::TIPE_MASUK, 5);
            $this->fail('Service seharusnya menolak pencatatan lintas toko.');
        } catch (AuthorizationException $exception) {
            $this->assertStringContainsString('bukan milik toko Anda', $exception->getMessage());
        }

        try {
            $service->koreksiTransaksi($transaksiB, $pemilikA, 1, null, 'Uji lintas toko');
            $this->fail('Service seharusnya menolak koreksi lintas toko.');
        } catch (AuthorizationException) {
            // Ditolak sebelum transaksi dijalankan.
        }

        try {
            $service->hapusTransaksi($transaksiB, $pemilikA, 'Uji lintas toko');
            $this->fail('Service seharusnya menolak penghapusan lintas toko.');
        } catch (AuthorizationException) {
            // Ditolak sebelum transaksi dijalankan.
        }

        $this->assertSame(6, $produkB->fresh()->stok_saat_ini);
        $this->assertSame(4, (int) $transaksiB->fresh()->jumlah);
        $this->assertSame(1, TransaksiStok::query()->where('produk_id', $produkB->id)->count());

        // Koreksi sah oleh pemilik toko A mencatat log dengan toko_id toko A.
        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/transaksi/{$transaksiA->id}", [
                'jumlah' => 7,
                'catatan' => 'Koreksi toko A',
                'alasan' => 'Penyesuaian stok fisik',
            ])
            ->assertOk();

        $log = LogTransaksi::query()->where('transaksi_id', $transaksiA->id)->firstOrFail();
        $this->assertSame((int) $tokoA->id, (int) $log->toko_id);
        $this->assertSame(17, $produkA->fresh()->stok_saat_ini);

        // Pemilik toko B tidak dapat mengoreksi atau menghapus transaksi toko A.
        $this->actingAs($pemilikB)
            ->patchJson("/pemilik/transaksi/{$transaksiA->id}", [
                'jumlah' => 1,
                'alasan' => 'Uji lintas toko',
            ])
            ->assertForbidden();

        $this->actingAs($pemilikB)
            ->deleteJson("/pemilik/transaksi/{$transaksiA->id}", [
                'alasan' => 'Uji lintas toko',
            ])
            ->assertForbidden();

        $this->assertSame(1, LogTransaksi::query()->where('transaksi_id', $transaksiA->id)->count());
        $this->assertSame(7, (int) $transaksiA->fresh()->jumlah);
    }

    public function test_upaya_idor_lintas_toko_ditolak_403_atau_422(): void
    {
        $tokoA = $this->buatToko('Toko A');
        $tokoB = $this->buatToko('Toko B');
        $pemilikA = $this->buatPemilik($tokoA);
        $pemilikB = $this->buatPemilik($tokoB);
        $stafB = $this->buatStaf($tokoB);

        $kategoriA = Kategori::factory()->untukToko($tokoA)->create(['nama' => 'Kategori A']);
        $kategoriB = Kategori::factory()->untukToko($tokoB)->create(['nama' => 'Kategori B']);
        $supplierA = Supplier::factory()->untukToko($tokoA)->create(['nama' => 'Supplier A']);
        $supplierB = Supplier::factory()->untukToko($tokoB)->create(['nama' => 'Supplier B']);

        $produkA = $this->buatProduk($tokoA, $kategoriA, $supplierA, ['nama' => 'Produk A', 'stok_saat_ini' => 8]);
        $produkB = $this->buatProduk($tokoB, $kategoriB, $supplierB, ['nama' => 'Produk B', 'stok_saat_ini' => 12]);

        $transaksiB = TransaksiStok::factory()->untukToko($tokoB)->create([
            'produk_id' => $produkB->id,
            'user_id' => $stafB->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 12,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        // Seluruh aksi model milik toko B oleh pemilik toko A ditolak 403.
        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkB->id}", [
                'nama' => 'Produk Diretas',
                'satuan' => 'pcs',
                'stok_minimum' => 5,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkB->id}/status")
            ->assertForbidden();

        $this->assertTrue($produkB->fresh()->is_active);

        $this->actingAs($pemilikA)
            ->deleteJson("/pemilik/produk/{$produkB->id}")
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/kategori/{$kategoriB->id}", ['nama' => 'Kategori Diretas'])
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->deleteJson("/pemilik/kategori/{$kategoriB->id}")
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/supplier/{$supplierB->id}", ['nama' => 'Supplier Diretas'])
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->deleteJson("/pemilik/supplier/{$supplierB->id}")
            ->assertForbidden();

        $passwordAwalStafB = $stafB->password;

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/staf/{$stafB->id}/status")
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/staf/{$stafB->id}/password", [
                'password' => 'sandiDiretas123',
                'password_confirmation' => 'sandiDiretas123',
            ])
            ->assertForbidden();

        $this->assertSame($passwordAwalStafB, $stafB->fresh()->password);

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/transaksi/{$transaksiB->id}", [
                'jumlah' => 1,
                'alasan' => 'Uji IDOR',
            ])
            ->assertForbidden();

        $this->actingAs($pemilikA)
            ->deleteJson("/pemilik/transaksi/{$transaksiB->id}", [
                'alasan' => 'Uji IDOR',
            ])
            ->assertForbidden();

        // Data toko B tetap utuh.
        $this->assertSame('Produk B', $produkB->fresh()->nama);
        $this->assertSame(12, $produkB->fresh()->stok_saat_ini);
        $this->assertSame('Kategori B', $kategoriB->fresh()->nama);
        $this->assertSame('Supplier B', $supplierB->fresh()->nama);
        $this->assertTrue($stafB->fresh()->is_active);
        $this->assertSame(12, (int) $transaksiB->fresh()->jumlah);

        // Referensi master data toko lain pada input produk ditolak 422.
        $this->actingAs($pemilikA)
            ->postJson('/pemilik/produk', [
                'nama' => 'Produk Lintas Toko',
                'satuan' => 'pcs',
                'stok_minimum' => 5,
                'kategori_id' => $kategoriB->id,
                'supplier_id' => $supplierA->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kategori_id');

        $this->actingAs($pemilikA)
            ->postJson('/pemilik/produk', [
                'nama' => 'Produk Lintas Toko',
                'satuan' => 'pcs',
                'stok_minimum' => 5,
                'kategori_id' => $kategoriA->id,
                'supplier_id' => $supplierB->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('supplier_id');

        $this->actingAs($pemilikA)
            ->patchJson("/pemilik/produk/{$produkA->id}", [
                'nama' => 'Produk A',
                'satuan' => 'pcs',
                'stok_minimum' => 5,
                'kategori_id' => $kategoriB->id,
                'supplier_id' => $supplierB->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kategori_id', 'supplier_id']);

        $this->assertSame(2, Produk::query()->count());

        // Staf baru yang dibuat pemilik toko A otomatis mewarisi toko_id toko A.
        $this->actingAs($pemilikA)
            ->postJson('/pemilik/staf', [
                'nama' => 'Staf Baru Toko A',
                'email' => 'staf.baru.tokoa@okcek.test',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertCreated()
            ->assertJsonPath('data.toko_id', (int) $tokoA->id);

        $this->assertDatabaseHas('users', [
            'email' => 'staf.baru.tokoa@okcek.test',
            'role' => User::ROLE_STAF,
            'toko_id' => $tokoA->id,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $pemilikB->id,
            'toko_id' => $tokoB->id,
        ]);
    }

    public function test_pencarian_q_dan_riwayat_tanpa_filter_produk_terisolasi_antar_toko(): void
    {
        $tokoA = $this->buatToko('Toko A');
        $tokoB = $this->buatToko('Toko B');
        $pemilikA = $this->buatPemilik($tokoA);
        $pemilikB = $this->buatPemilik($tokoB);
        $stafA = $this->buatStaf($tokoA);
        $stafB = $this->buatStaf($tokoB);

        $kategoriA = Kategori::factory()->untukToko($tokoA)->create(['nama' => 'Kategori Sama']);
        $kategoriB = Kategori::factory()->untukToko($tokoB)->create(['nama' => 'Kategori Sama']);
        $supplierA = Supplier::factory()->untukToko($tokoA)->create(['nama' => 'Supplier Sama', 'kontak' => '0811']);
        $supplierB = Supplier::factory()->untukToko($tokoB)->create(['nama' => 'Supplier Sama', 'kontak' => '0822']);

        $produkA = $this->buatProduk($tokoA, $kategoriA, $supplierA, [
            'nama' => 'Pulpen A',
            'stok_saat_ini' => 5,
            'stok_minimum' => 10,
        ]);
        $produkB = $this->buatProduk($tokoB, $kategoriB, $supplierB, [
            'nama' => 'Pulpen B',
            'stok_saat_ini' => 3,
            'stok_minimum' => 10,
        ]);

        $transaksiA = TransaksiStok::factory()->untukToko($tokoA)->create([
            'produk_id' => $produkA->id,
            'user_id' => $stafA->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 5,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);
        $transaksiB = TransaksiStok::factory()->untukToko($tokoB)->create([
            'produk_id' => $produkB->id,
            'user_id' => $stafB->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 3,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        LogTransaksi::query()->create([
            'toko_id' => $tokoA->id,
            'transaksi_id' => $transaksiA->id,
            'produk_id' => $produkA->id,
            'user_id' => $pemilikA->id,
            'aksi' => LogTransaksi::AKSI_KOREKSI,
            'data_sebelum' => ['jumlah' => 4],
            'data_sesudah' => ['jumlah' => 5],
            'alasan' => 'Audit toko A',
        ]);

        // Pencarian master data dengan kata kunci yang sama hanya mengembalikan milik toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/master-data?q=Pulpen')
            ->assertOk()
            ->assertJsonPath('data.counts', ['produk' => 1, 'produk_arsip' => 0, 'kategori' => 1, 'supplier' => 1])
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(0, 'data.kategoriList')
            ->assertJsonCount(0, 'data.supplierList');

        $this->actingAs($pemilikA)
            ->getJson('/pemilik/master-data?q=Sama')
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.id', (int) $kategoriA->id)
            ->assertJsonPath('data.kategoriList.0.produk_count', 1)
            ->assertJsonCount(1, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.id', (int) $supplierA->id)
            ->assertJsonPath('data.supplierList.0.produk_count', 1);

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/master-data?q=Pulpen')
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B');

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/master-data?q=Sama')
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.id', (int) $kategoriB->id)
            ->assertJsonCount(1, 'data.supplierList')
            ->assertJsonPath('data.supplierList.0.id', (int) $supplierB->id);

        // Pencarian stok tidak membocorkan produk maupun kategori toko lain.
        $this->actingAs($stafA)
            ->getJson('/stok?q=Pulpen')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.id', (int) $kategoriA->id)
            ->assertJsonPath('data.kategoriList.0.jumlah_produk', 1);

        $this->actingAs($stafB)
            ->getJson('/stok?q=Pulpen')
            ->assertOk()
            ->assertJsonPath('data.total_produk', 1)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B')
            ->assertJsonCount(1, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.id', (int) $kategoriB->id)
            ->assertJsonPath('data.kategoriList.0.jumlah_produk', 1);

        // Pencarian dasbor hanya memfilter prediksi milik toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/pemilik/dasbor?q=Pulpen')
            ->assertOk()
            ->assertJsonPath('data.q', 'Pulpen')
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.produkOptions')
            ->assertJsonPath('data.produkOptions.0.id', (int) $produkA->id);

        $this->actingAs($pemilikB)
            ->getJson('/pemilik/dasbor?q=Pulpen')
            ->assertOk()
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.nama', 'Pulpen B')
            ->assertJsonCount(1, 'data.produkOptions')
            ->assertJsonPath('data.produkOptions.0.id', (int) $produkB->id);

        // Riwayat tanpa produk_id memilih produk dan transaksi milik toko sendiri.
        $this->actingAs($pemilikA)
            ->getJson('/riwayat')
            ->assertOk()
            ->assertJsonPath('data.produk_id', (int) $produkA->id)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen A')
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiA->id)
            ->assertJsonCount(1, 'data.logPerubahanList')
            ->assertJsonPath('data.logPerubahanList.0.alasan', 'Audit toko A');

        $this->actingAs($pemilikB)
            ->getJson('/riwayat')
            ->assertOk()
            ->assertJsonPath('data.produk_id', (int) $produkB->id)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Pulpen B')
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiB->id)
            ->assertJsonCount(0, 'data.logPerubahanList');

        $this->actingAs($stafA)
            ->getJson('/riwayat')
            ->assertOk()
            ->assertJsonPath('data.produk_id', (int) $produkA->id)
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', (int) $transaksiA->id)
            ->assertJsonPath('data.logPerubahanList', null);
    }

    public function test_seeder_demo_tidak_memindahkan_akun_bertoko_dan_tetap_idempoten(): void
    {
        $tokoLama = $this->buatToko('Toko Lama');

        $pemilik = User::factory()->pemilik()->untukToko($tokoLama)->create([
            'email' => 'pemilik.demo@okcek.local',
            'nama' => 'Nama Lama Pemilik',
        ]);
        $stafAktif = User::factory()->untukToko($tokoLama)->create([
            'email' => 'staf.demo@okcek.local',
            'nama' => 'Nama Lama Staf',
        ]);
        $stafNonaktif = User::factory()->nonaktif()->untukToko($tokoLama)->create([
            'email' => 'dina.demo@okcek.local',
            'nama' => 'Nama Lama Dina',
        ]);

        $this->seed(OkcekDemoSeeder::class);

        // Akun demo lama tidak berpindah toko dan Toko Sinar Berkah tidak dibuat.
        $this->assertSame((int) $tokoLama->id, (int) $pemilik->fresh()->toko_id);
        $this->assertSame((int) $tokoLama->id, (int) $stafAktif->fresh()->toko_id);
        $this->assertSame((int) $tokoLama->id, (int) $stafNonaktif->fresh()->toko_id);
        $this->assertSame('Toko Lama', $pemilik->fresh()->toko->nama);
        $this->assertSame(0, Toko::query()->where('nama', 'Toko Sinar Berkah')->count());
        $this->assertSame(1, Toko::query()->count());

        // Seluruh data hasil seed konsisten berada di toko aktif yang sama.
        $this->assertSame(4, Kategori::query()->untukToko($tokoLama->id)->count());
        $this->assertSame(3, Supplier::query()->untukToko($tokoLama->id)->count());
        $this->assertSame(10, Produk::query()->untukToko($tokoLama->id)->count());
        $this->assertGreaterThan(0, TransaksiStok::query()->untukToko($tokoLama->id)->count());
        $this->assertGreaterThan(0, LogTransaksi::query()->untukToko($tokoLama->id)->count());
        $this->assertSame(0, Kategori::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, Supplier::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, Produk::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, TransaksiStok::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, LogTransaksi::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, TransaksiStok::query()->whereHas('user', fn ($query) => $query->where('toko_id', '!=', $tokoLama->id))->count());

        $produkIdsAwal = Produk::query()->untukToko($tokoLama->id)->orderBy('id')->pluck('id')->all();
        $jumlahTransaksiAwal = TransaksiStok::query()->untukToko($tokoLama->id)->count();
        $jumlahLogAwal = LogTransaksi::query()->untukToko($tokoLama->id)->count();

        // Menjalankan seeder lagi tidak menggandakan data maupun membuat toko baru.
        $this->seed(OkcekDemoSeeder::class);

        $this->assertSame(1, Toko::query()->count());
        $this->assertSame($produkIdsAwal, Produk::query()->untukToko($tokoLama->id)->orderBy('id')->pluck('id')->all());
        $this->assertSame(4, Kategori::query()->untukToko($tokoLama->id)->count());
        $this->assertSame(3, Supplier::query()->untukToko($tokoLama->id)->count());
        $this->assertSame(10, Produk::query()->untukToko($tokoLama->id)->count());
        $this->assertSame($jumlahTransaksiAwal, TransaksiStok::query()->untukToko($tokoLama->id)->count());
        $this->assertSame($jumlahLogAwal, LogTransaksi::query()->untukToko($tokoLama->id)->count());
        $this->assertSame((int) $tokoLama->id, (int) $pemilik->fresh()->toko_id);
        $this->assertSame((int) $tokoLama->id, (int) $stafAktif->fresh()->toko_id);
        $this->assertSame((int) $tokoLama->id, (int) $stafNonaktif->fresh()->toko_id);
        $this->assertSame(0, TransaksiStok::query()->where('toko_id', '!=', $tokoLama->id)->count());
        $this->assertSame(0, LogTransaksi::query()->where('toko_id', '!=', $tokoLama->id)->count());
    }

    private function buatToko(string $nama): Toko
    {
        return Toko::query()->create(['nama' => $nama]);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatPemilik(Toko $toko, array $override = []): User
    {
        return User::factory()->pemilik()->untukToko($toko)->create($override);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatStaf(Toko $toko, array $override = []): User
    {
        return User::factory()->untukToko($toko)->create($override);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatProduk(Toko $toko, Kategori $kategori, Supplier $supplier, array $override = []): Produk
    {
        return Produk::factory()->create(array_merge([
            'toko_id' => $toko->id,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
            'stok_minimum' => 5,
        ], $override));
    }
}
