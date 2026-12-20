<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use App\Services\PrediksiStokService;
use Database\Seeders\OkcekDemoSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\PostgresConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrediksiDanDasborTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_dan_autentikasi_dasbor_serta_daftar_belanja(): void
    {
        $staf = User::factory()->create();
        $stafNonaktif = User::factory()->nonaktif()->create();
        $pemilik = User::factory()->pemilik()->create();

        foreach (['/pemilik/dasbor', '/pemilik/daftar-belanja'] as $url) {
            $this->get($url)->assertRedirect('/login');
            $this->getJson($url)->assertUnauthorized()->assertJsonPath('ok', false);
        }

        foreach (['/pemilik/dasbor', '/pemilik/daftar-belanja'] as $url) {
            $this->actingAs($staf)
                ->get($url)
                ->assertForbidden()
                ->assertSee('Akses Halaman Dibatasi');

            $this->actingAs($staf)
                ->getJson($url)
                ->assertForbidden()
                ->assertJsonPath('ok', false);

            $this->actingAs($stafNonaktif->fresh())
                ->get($url)
                ->assertRedirect('/login');

            $this->actingAs($stafNonaktif->fresh())
                ->getJson($url)
                ->assertForbidden()
                ->assertJsonPath('ok', false);
        }

        // Saat database masih kosong, halaman Web tetap aman dirender
        $this->actingAs($pemilik)
            ->get('/pemilik/dasbor')
            ->assertOk()
            ->assertViewIs('pemilik.dasbor')
            ->assertViewHas('activeMenu', 'dasbor')
            ->assertViewHas('sorotanUtama', null);

        $this->actingAs($pemilik)
            ->get('/pemilik/daftar-belanja')
            ->assertOk()
            ->assertViewIs('pemilik.daftar-belanja')
            ->assertViewHas('activeMenu', 'belanja')
            ->assertViewHas('hari', 7);
    }

    public function test_t8_produk_baru_atau_belum_ada_riwayat_keluar_menghasilkan_data_belum_cukup(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        // Produk baru di bawah minimum (harus masuk daftar belanja memakai selisih batas minimum)
        $produkBaruMin = Produk::factory()->create([
            'nama' => 'Map Plastik',
            'satuan' => 'pcs',
            'stok_saat_ini' => 4,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        // Produk umur 2 hari meskipun sudah ada transaksi keluar tetap < 3 hari -> data_belum_cukup
        $produkDuaHari = Produk::factory()->create([
            'nama' => 'Lakban Kertas',
            'satuan' => 'rol',
            'stok_saat_ini' => 15,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $duaHariLalu = now('Asia/Jakarta')->subDays(1);
        $produkDuaHari->created_at = $duaHariLalu;
        $produkDuaHari->save();

        TransaksiStok::factory()->keluar(2)->create([
            'produk_id' => $produkDuaHari->id,
            'user_id' => $pemilik->id,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
        ]);

        $response = $this->actingAs($pemilik)
            ->getJson('/pemilik/dasbor')
            ->assertOk();

        $prediksi = collect($response->json('data.prediksiList'))->keyBy('produk_id');

        $itemBaru = $prediksi->get($produkBaruMin->id);
        $this->assertSame('data_belum_cukup', $itemBaru['status_prediksi']);
        $this->assertNull($itemBaru['sisa_hari']);
        $this->assertNull($itemBaru['rata_harian']);
        $this->assertSame('Data belum cukup', $itemBaru['label_sisa_hari']);
        $this->assertTrue($itemBaru['is_di_bawah_minimum']);
        $this->assertSame('di_bawah_min', $itemBaru['status_urgensi']);
        $this->assertSame(6, $itemBaru['saran_beli']);

        $itemDuaHari = $prediksi->get($produkDuaHari->id);
        $this->assertSame('data_belum_cukup', $itemDuaHari['status_prediksi']);
        $this->assertNull($itemDuaHari['sisa_hari']);
        $this->assertSame('Data belum cukup', $itemDuaHari['label_sisa_hari']);
        $this->assertSame('aman', $itemDuaHari['status_urgensi']);
        $this->assertSame(0, $itemDuaHari['saran_beli']);
    }

    public function test_t10_dan_fr07_perhitungan_normal_30_hari_peringatan_minimum_dan_kritis(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create(['nama' => 'Agen Pos']);
        $today = now('Asia/Jakarta')->startOfDay();

        // Kasus T10 persis: stok 30, keluar 30 hari = 60 -> rata 2.0/hari -> sisa 15.0 hari
        $produkT10 = Produk::factory()->create([
            'nama' => 'Kertas HVS F4',
            'satuan' => 'rim',
            'stok_saat_ini' => 30,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $produkT10->created_at = $today->copy()->subDays(35);
        $produkT10->save();

        // Transaksi keluar > 30 hari lalu tidak boleh ikut hitungan 30 hari terakhir
        TransaksiStok::factory()->keluar(40)->create([
            'produk_id' => $produkT10->id,
            'user_id' => $staf->id,
            'tanggal' => $today->copy()->subDays(35)->toDateString(),
        ]);
        TransaksiStok::factory()->keluar(30)->create([
            'produk_id' => $produkT10->id,
            'user_id' => $staf->id,
            'tanggal' => $today->copy()->subDays(20)->toDateString(),
        ]);
        TransaksiStok::factory()->keluar(30)->create([
            'produk_id' => $produkT10->id,
            'user_id' => $staf->id,
            'tanggal' => $today->copy()->subDays(5)->toDateString(),
        ]);

        // Kasus Kritis + Di bawah minimum (stok 6, keluar 30 hari = 90 -> rata 3.0 -> sisa 2.0 hari, saran beli 15)
        $materai = Produk::factory()->create([
            'nama' => 'Materai 10.000',
            'satuan' => 'lembar',
            'stok_saat_ini' => 6,
            'stok_minimum' => 15,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $materai->created_at = $today->copy()->subDays(35);
        $materai->save();

        foreach ([25, 15, 5] as $daysAgo) {
            TransaksiStok::factory()->keluar(30)->create([
                'produk_id' => $materai->id,
                'user_id' => $staf->id,
                'tanggal' => $today->copy()->subDays($daysAgo)->toDateString(),
            ]);
        }

        $response = $this->actingAs($pemilik)
            ->getJson('/pemilik/dasbor')
            ->assertOk()
            ->assertJsonPath('data.kpi.total_produk_aktif', 2)
            ->assertJsonPath('data.kpi.jumlah_di_bawah_minimum', 1)
            ->assertJsonPath('data.kpi.jumlah_kritis', 1)
            ->assertJsonPath('data.kpi.jumlah_habis_segera', 1)
            ->assertJsonPath('data.sorotanUtama.produk_id', $materai->id)
            ->assertJsonCount(30, 'data.grafikKeluar30Hari');

        $prediksi = collect($response->json('data.prediksiList'))->keyBy('produk_id');

        $itemT10 = $prediksi->get($produkT10->id);
        $this->assertSame('normal', $itemT10['status_prediksi']);
        $this->assertSame(60, $itemT10['total_keluar_30h']);
        $this->assertSame(30, $itemT10['hari_efektif']);
        $this->assertEquals(2.0, $itemT10['rata_harian']);
        $this->assertEquals(15.0, $itemT10['sisa_hari']);
        $this->assertSame('15,0 hari', $itemT10['label_sisa_hari']);
        $this->assertSame('aman', $itemT10['status_urgensi']);
        $this->assertSame(0, $itemT10['saran_beli']);

        $itemMaterai = $prediksi->get($materai->id);
        $this->assertSame('normal', $itemMaterai['status_prediksi']);
        $this->assertEquals(3.0, $itemMaterai['rata_harian']);
        $this->assertEquals(2.0, $itemMaterai['sisa_hari']);
        $this->assertSame('2,0 hari', $itemMaterai['label_sisa_hari']);
        $this->assertTrue($itemMaterai['is_di_bawah_minimum']);
        $this->assertSame('kritis', $itemMaterai['status_urgensi']);
        $this->assertSame(15, $itemMaterai['saran_beli']);
    }

    public function test_t12_produk_aktif_30_hari_tanpa_keluar_menghasilkan_tak_terbatas(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $today = now('Asia/Jakarta')->startOfDay();

        // Produk aktif 35 hari dengan stok aman dan 0 keluar 30 hari terakhir
        $produkAman = Produk::factory()->create([
            'nama' => 'Tinta Stempel',
            'satuan' => 'botol',
            'stok_saat_ini' => 12,
            'stok_minimum' => 4,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $produkAman->created_at = $today->copy()->subDays(35);
        $produkAman->save();

        // Produk punya stok masuk lama (>= 30 hari) dan di bawah minimum, namun 0 keluar
        $produkMin = Produk::factory()->create([
            'nama' => 'Buku Nota',
            'satuan' => 'buku',
            'stok_saat_ini' => 6,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        TransaksiStok::factory()->masuk(6)->create([
            'produk_id' => $produkMin->id,
            'user_id' => $pemilik->id,
            'tanggal' => $today->copy()->subDays(32)->toDateString(),
        ]);

        $response = $this->actingAs($pemilik)->getJson('/pemilik/dasbor')->assertOk();
        $prediksi = collect($response->json('data.prediksiList'))->keyBy('produk_id');

        $itemAman = $prediksi->get($produkAman->id);
        $this->assertSame('pemakaian_nol', $itemAman['status_prediksi']);
        $this->assertNull($itemAman['sisa_hari']);
        $this->assertEquals(0.0, $itemAman['rata_harian']);
        $this->assertSame('Tak terbatas', $itemAman['label_sisa_hari']);
        $this->assertSame('aman', $itemAman['status_urgensi']);
        $this->assertSame(0, $itemAman['saran_beli']);

        $itemMin = $prediksi->get($produkMin->id);
        $this->assertSame('pemakaian_nol', $itemMin['status_prediksi']);
        $this->assertSame('Tak terbatas', $itemMin['label_sisa_hari']);
        $this->assertTrue($itemMin['is_di_bawah_minimum']);
        $this->assertSame('di_bawah_min', $itemMin['status_urgensi']);
        $this->assertSame(4, $itemMin['saran_beli']);
    }

    public function test_kasus_batas_riwayat_kurang_30_hari_dan_deteksi_outlier(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $today = now('Asia/Jakarta')->startOfDay();

        // 1. Produk usia 12 hari (subDays(11) s.d. today = 12 hari efektif), keluar 24 -> rata 2.0 -> sisa 5.0 hari
        $produk12Hari = Produk::factory()->create([
            'nama' => 'Lakban Bening',
            'satuan' => 'rol',
            'stok_saat_ini' => 10,
            'stok_minimum' => 8,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $produk12Hari->created_at = $today->copy()->subDays(11);
        $produk12Hari->save();

        foreach ([10, 7, 4, 1] as $daysAgo) {
            TransaksiStok::factory()->keluar(6)->create([
                'produk_id' => $produk12Hari->id,
                'user_id' => $staf->id,
                'tanggal' => $today->copy()->subDays($daysAgo)->toDateString(),
            ]);
        }

        // 2. Produk dengan outlier: 4x transaksi 12 unit (48) + 1x lonjakan 84 unit (total 132), stok 28
        $produkOutlier = Produk::factory()->create([
            'nama' => 'Pulpen Gel Hitam',
            'satuan' => 'pcs',
            'stok_saat_ini' => 28,
            'stok_minimum' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $produkOutlier->created_at = $today->copy()->subDays(35);
        $produkOutlier->save();

        foreach ([25, 18, 11, 3] as $daysAgo) {
            TransaksiStok::factory()->keluar(12)->create([
                'produk_id' => $produkOutlier->id,
                'user_id' => $staf->id,
                'tanggal' => $today->copy()->subDays($daysAgo)->toDateString(),
            ]);
        }
        $tanggalOutlier = $today->copy()->subDays(5)->toDateString();
        TransaksiStok::factory()->keluar(84)->create([
            'produk_id' => $produkOutlier->id,
            'user_id' => $staf->id,
            'tanggal' => $tanggalOutlier,
        ]);

        // 3. Produk dengan hanya 2 transaksi keluar timpang tidak memicu outlier (syarat min 3 transaksi)
        $produkDuaTx = Produk::factory()->create([
            'nama' => 'Spidol Papan',
            'satuan' => 'pcs',
            'stok_saat_ini' => 20,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $produkDuaTx->created_at = $today->copy()->subDays(35);
        $produkDuaTx->save();

        TransaksiStok::factory()->keluar(2)->create([
            'produk_id' => $produkDuaTx->id,
            'user_id' => $staf->id,
            'tanggal' => $today->copy()->subDays(10)->toDateString(),
        ]);
        TransaksiStok::factory()->keluar(28)->create([
            'produk_id' => $produkDuaTx->id,
            'user_id' => $staf->id,
            'tanggal' => $today->copy()->subDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($pemilik)->getJson('/pemilik/dasbor')->assertOk();
        $prediksi = collect($response->json('data.prediksiList'))->keyBy('produk_id');

        $this->assertFalse($prediksi->get($produkDuaTx->id)['outlier']['terdeteksi']);

        $item12 = $prediksi->get($produk12Hari->id);
        $this->assertSame('riwayat_kurang_30_hari', $item12['status_prediksi']);
        $this->assertSame(12, $item12['hari_efektif']);
        $this->assertEquals(2.0, $item12['rata_harian']);
        $this->assertEquals(5.0, $item12['sisa_hari']);
        $this->assertSame('Berdasarkan data 12 hari', $item12['keterangan_basis']);
        $this->assertSame('waspada', $item12['status_urgensi']);
        $this->assertSame(4, $item12['saran_beli']);
        $this->assertFalse($item12['outlier']['terdeteksi']);

        $itemOutlier = $prediksi->get($produkOutlier->id);
        $this->assertSame('normal', $itemOutlier['status_prediksi']);
        $this->assertEquals(4.4, $itemOutlier['rata_harian']);
        $this->assertEquals(6.4, $itemOutlier['sisa_hari']);
        $this->assertTrue($itemOutlier['outlier']['terdeteksi']);
        $this->assertSame($tanggalOutlier, $itemOutlier['outlier']['tanggal']);
        $this->assertSame(84, $itemOutlier['outlier']['jumlah']);
        $this->assertEquals(1.6, $itemOutlier['outlier']['rata_tanpa_outlier']);
        $this->assertEquals(17.5, $itemOutlier['outlier']['sisa_hari_tanpa_outlier']);

        $grafikOutlier = collect($response->json('data.grafikKeluar30Hari'))->firstWhere('tanggal', $tanggalOutlier);
        $this->assertNotNull($grafikOutlier);
        $this->assertTrue($grafikOutlier['is_outlier']);
        $this->assertSame(84, $grafikOutlier['total_keluar']);
    }

    public function test_filter_pencarian_dasbor_dan_validasi_rentang_hari_daftar_belanja_fr09(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $kategori = Kategori::factory()->create(['nama' => 'Dokumen']);
        $supplierPos = Supplier::factory()->create(['nama' => 'Agen Pos', 'kontak' => '08120001']);
        $supplierAtk = Supplier::factory()->create(['nama' => 'UD Sinar ATK', 'kontak' => '08120002']);
        $today = now('Asia/Jakarta')->startOfDay();

        // Produk 1: habis 2 hari (Agen Pos, rata 3/hari, stok 6 -> beli 7hr = 15, beli 14hr = 36)
        $materai = Produk::factory()->create([
            'nama' => 'Materai 10.000',
            'satuan' => 'lembar',
            'stok_saat_ini' => 6,
            'stok_minimum' => 15,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplierPos->id,
        ]);
        $materai->created_at = $today->copy()->subDays(35);
        $materai->save();
        TransaksiStok::factory()->keluar(90)->create([
            'produk_id' => $materai->id,
            'user_id' => $pemilik->id,
            'tanggal' => $today->copy()->subDays(2)->toDateString(),
        ]);

        // Produk 2: habis 10 hari (UD Sinar ATK, rata 2/hari, stok 20 -> tidak masuk 7hr, masuk 14hr = 8)
        $pulpen = Produk::factory()->create([
            'nama' => 'Pulpen Hitam',
            'satuan' => 'pcs',
            'stok_saat_ini' => 20,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplierAtk->id,
        ]);
        $pulpen->created_at = $today->copy()->subDays(35);
        $pulpen->save();
        TransaksiStok::factory()->keluar(60)->create([
            'produk_id' => $pulpen->id,
            'user_id' => $pemilik->id,
            'tanggal' => $today->copy()->subDays(4)->toDateString(),
        ]);

        // Filter q di Web aman dari array, di JSON menolak array dengan 422
        $this->actingAs($pemilik)->get('/pemilik/dasbor?q[]=Materai')->assertOk();
        $this->actingAs($pemilik)->getJson('/pemilik/dasbor?q[]=Materai')->assertUnprocessable();
        $this->actingAs($pemilik)
            ->getJson('/pemilik/dasbor?q=Materai')
            ->assertOk()
            ->assertJsonCount(1, 'data.prediksiList')
            ->assertJsonPath('data.prediksiList.0.nama', 'Materai 10.000');

        // Daftar belanja bawaan 7 hari hanya memuat Materai (1 pemasok, 15 unit)
        $this->actingAs($pemilik)
            ->getJson('/pemilik/daftar-belanja')
            ->assertOk()
            ->assertJsonPath('data.hari', 7)
            ->assertJsonPath('data.ringkasanTotal.jumlah_supplier', 1)
            ->assertJsonPath('data.ringkasanTotal.jumlah_produk', 1)
            ->assertJsonPath('data.ringkasanTotal.total_unit_beli', 15);

        // Rentang 14 hari memasukkan kedua pemasok & kedua produk (36 + 8 = 44 unit)
        $this->actingAs($pemilik)
            ->getJson('/pemilik/daftar-belanja?hari=14')
            ->assertOk()
            ->assertJsonPath('data.hari', 14)
            ->assertJsonPath('data.ringkasanTotal.jumlah_supplier', 2)
            ->assertJsonPath('data.ringkasanTotal.jumlah_produk', 2)
            ->assertJsonPath('data.ringkasanTotal.total_unit_beli', 44);

        // Validasi rentang hari di luar 1..90 atau invalid
        $pesanError = 'Rentang hari belanja harus antara 1 sampai 90 hari.';

        foreach (['0', '-3', '91', 'abc'] as $hariInvalid) {
            $this->actingAs($pemilik)
                ->getJson("/pemilik/daftar-belanja?hari={$hariInvalid}")
                ->assertUnprocessable()
                ->assertJsonPath('ok', false)
                ->assertJsonPath('errors.hari.0', $pesanError);

            $this->actingAs($pemilik)
                ->get("/pemilik/daftar-belanja?hari={$hariInvalid}")
                ->assertRedirect('/pemilik/daftar-belanja')
                ->assertSessionHas('error_banner', $pesanError)
                ->assertSessionHasErrors('hari');
        }

        $this->actingAs($pemilik)
            ->getJson('/pemilik/daftar-belanja?hari[]=7')
            ->assertUnprocessable();

        $this->actingAs($pemilik)
            ->get('/pemilik/daftar-belanja?hari[]=7')
            ->assertRedirect('/pemilik/daftar-belanja')
            ->assertSessionHas('error_banner', $pesanError);
    }

    public function test_okcek_demo_seeder_idempoten_konsisten_ledger_dan_mencakup_semua_kasus_batas(): void
    {
        $this->seed(OkcekDemoSeeder::class);
        $this->seed(OkcekDemoSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('kategori', 4);
        $this->assertDatabaseCount('supplier', 3);
        $this->assertDatabaseCount('produk', 10);

        // Audit log harus memuat 1 koreksi dan 1 hapus (transaksi_id = null)
        $this->assertDatabaseHas('log_transaksi', ['aksi' => LogTransaksi::AKSI_KOREKSI]);
        $this->assertDatabaseHas('log_transaksi', [
            'aksi' => LogTransaksi::AKSI_HAPUS,
            'transaksi_id' => null,
            'data_sesudah' => null,
        ]);

        // Setiap produk wajib memiliki stok_saat_ini === SUM(masuk) - SUM(keluar)
        foreach (Produk::query()->get() as $produk) {
            $masuk = (int) DB::table('transaksi_stok')
                ->where('produk_id', $produk->id)
                ->where('tipe', TransaksiStok::TIPE_MASUK)
                ->sum('jumlah');
            $keluar = (int) DB::table('transaksi_stok')
                ->where('produk_id', $produk->id)
                ->where('tipe', TransaksiStok::TIPE_KELUAR)
                ->sum('jumlah');

            $this->assertSame($masuk - $keluar, $produk->stok_saat_ini, "Saldo {$produk->nama} tidak cocok dengan ledger.");
        }

        $pemilik = User::query()->where('email', 'pemilik.demo@okcek.local')->firstOrFail();
        $dasbor = app(PrediksiStokService::class)->dasborData((int) $pemilik->toko_id);
        $statuses = collect($dasbor['prediksiList'])->pluck('status_prediksi')->unique()->all();

        $this->assertContains('normal', $statuses);
        $this->assertContains('riwayat_kurang_30_hari', $statuses);
        $this->assertContains('pemakaian_nol', $statuses);
        $this->assertContains('data_belum_cukup', $statuses);

        $adaOutlier = collect($dasbor['prediksiList'])->contains(fn (array $item): bool => $item['outlier']['terdeteksi'] === true);
        $this->assertTrue($adaOutlier);
        $this->assertNotNull($dasbor['sorotanUtama']);
        $this->assertSame('Materai 10.000', $dasbor['sorotanUtama']['nama']);

        $pemilik = User::query()->where('email', 'pemilik.demo@okcek.local')->firstOrFail();

        $this->actingAs($pemilik)
            ->get('/pemilik/dasbor')
            ->assertOk()
            ->assertViewIs('pemilik.dasbor')
            ->assertViewHas('kpi');

        $this->actingAs($pemilik)
            ->get('/pemilik/daftar-belanja')
            ->assertOk()
            ->assertViewIs('pemilik.daftar-belanja')
            ->assertViewHas('grupSupplier');
    }

    public function test_database_seeder_dan_scope_rentang_tanggal_kompatibel_pgsql_dan_sqlite(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('users', ['email' => 'pemilik.demo@okcek.local', 'role' => User::ROLE_PEMILIK, 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'staf.demo@okcek.local', 'role' => User::ROLE_STAF, 'is_active' => true]);
        $this->assertDatabaseCount('produk', 10);

        $pgConn = new PostgresConnection(fn () => null, '', '', ['driver' => 'pgsql']);
        $pgBuilder = (new Builder($pgConn->query()))->setModel(new TransaksiStok);
        $pgSql = $pgBuilder->dalamRentangTanggal('2026-11-19', '2026-12-18')->toSql();

        $this->assertStringContainsString('"tanggal" >= ?', $pgSql);
        $this->assertStringContainsString('"tanggal" <= ?', $pgSql);
        $this->assertStringNotContainsString('::date', $pgSql);
    }
}
