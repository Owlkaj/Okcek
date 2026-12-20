<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class RiwayatDanAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_fr06_riwayat_terurut_terbaru_filter_berfungsi_dan_log_disembunyikan_dari_staf(): void
    {
        $pemilik = User::factory()->pemilik()->create(['nama' => 'Sari Pemilik']);
        $stafAktif = User::factory()->create(['nama' => 'Raka Gudang', 'is_active' => true]);
        $stafNonaktif = User::factory()->nonaktif()->create(['nama' => 'Dina Lama']);

        $this->get('/riwayat')->assertRedirect('/login');
        $this->getJson('/riwayat')->assertUnauthorized()->assertJsonPath('ok', false);

        // Saat belum ada produk, halaman tetap aman dirender tanpa error
        $this->actingAs($stafAktif)
            ->get('/riwayat')
            ->assertOk()
            ->assertViewIs('riwayat.index')
            ->assertViewHas('activeMenu', 'riwayat')
            ->assertViewHas('produkTerpilih', null)
            ->assertViewHas('logPerubahanList', null);

        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        $amplop = Produk::factory()->create([
            'nama' => 'Amplop Coklat',
            'satuan' => 'pak',
            'stok_saat_ini' => 10,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $kertas = Produk::factory()->create([
            'nama' => 'Kertas HVS A4',
            'satuan' => 'rim',
            'stok_saat_ini' => 12,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $today = now('Asia/Jakarta');

        // Transaksi > 30 hari tidak ikut total_keluar_30h, tetapi tetap masuk ledger
        $txMasukLama = TransaksiStok::factory()->create([
            'produk_id' => $kertas->id,
            'user_id' => $stafNonaktif->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 25,
            'tanggal' => $today->copy()->subDays(35)->toDateString(),
            'catatan' => 'Stok bulan lalu',
        ]);
        $txKeluarLama = TransaksiStok::factory()->create([
            'produk_id' => $kertas->id,
            'user_id' => $stafNonaktif->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 4,
            'tanggal' => $today->copy()->subDays(35)->toDateString(),
            'catatan' => 'Keluar bulan lalu',
        ]);
        $txKeluarKemarin = TransaksiStok::factory()->create([
            'produk_id' => $kertas->id,
            'user_id' => $stafAktif->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 6,
            'tanggal' => $today->copy()->subDays(1)->toDateString(),
            'catatan' => 'Penjualan kemarin',
        ]);
        // Dua transaksi di tanggal hari ini: ID lebih besar harus berada di urutan paling atas
        $txKeluarHariIniAwal = TransaksiStok::factory()->create([
            'produk_id' => $kertas->id,
            'user_id' => $stafAktif->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 1,
            'tanggal' => $today->toDateString(),
            'catatan' => 'Pakai pagi',
        ]);
        $txKeluarHariIniTerbaru = TransaksiStok::factory()->create([
            'produk_id' => $kertas->id,
            'user_id' => $pemilik->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 2,
            'tanggal' => $today->toDateString(),
            'catatan' => 'Penjualan sore',
        ]);

        // Log audit untuk $txKeluarKemarin agar sudah_dikoreksi = true dan log tampil untuk Pemilik saja
        LogTransaksi::query()->create([
            'toko_id' => $kertas->toko_id,
            'transaksi_id' => $txKeluarKemarin->id,
            'produk_id' => $kertas->id,
            'user_id' => $pemilik->id,
            'aksi' => LogTransaksi::AKSI_KOREKSI,
            'data_sebelum' => ['jumlah' => 5],
            'data_sesudah' => ['jumlah' => 6],
            'alasan' => 'Penyesuaian hitung fisik',
            'created_at' => $today,
        ]);

        // Transaksi produk lain tidak boleh bocor saat filter produk_id = $kertas->id
        TransaksiStok::factory()->create([
            'produk_id' => $amplop->id,
            'user_id' => $stafAktif->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 10,
            'tanggal' => $today->toDateString(),
        ]);

        // Staf membuka view web: logPerubahanList wajib null
        $this->actingAs($stafAktif)
            ->get("/riwayat?produk_id={$kertas->id}")
            ->assertOk()
            ->assertViewIs('riwayat.index')
            ->assertViewHas('activeMenu', 'riwayat')
            ->assertViewHas('logPerubahanList', null);

        // Staf membuka JSON: logPerubahanList wajib null, urutan tanggal DESC, id DESC, 30h akurat
        $this->actingAs($stafAktif)
            ->getJson("/riwayat?produk_id={$kertas->id}")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.produk_id', $kertas->id)
            ->assertJsonPath('data.produkTerpilih.total_keluar_30h', 9)
            ->assertJsonPath('data.produkTerpilih.saldo_cocok_ledger', true)
            ->assertJsonPath('data.logPerubahanList', null)
            ->assertJsonCount(5, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', $txKeluarHariIniTerbaru->id)
            ->assertJsonPath('data.transaksiList.1.id', $txKeluarHariIniAwal->id)
            ->assertJsonPath('data.transaksiList.2.id', $txKeluarKemarin->id)
            ->assertJsonPath('data.transaksiList.2.sudah_dikoreksi', true)
            ->assertJsonPath('data.transaksiList.3.id', $txKeluarLama->id)
            ->assertJsonPath('data.transaksiList.4.id', $txMasukLama->id)
            ->assertJsonPath('data.transaksiList.4.pencatat', [
                'id' => $stafNonaktif->id,
                'nama' => 'Dina Lama',
                'is_active' => false,
            ])
            ->assertJsonPath('data.transaksiList.4.sudah_dikoreksi', false);

        // Filter tipe=masuk
        $this->actingAs($stafAktif)
            ->getJson("/riwayat?produk_id={$kertas->id}&tipe=masuk")
            ->assertOk()
            ->assertJsonPath('data.tipe', 'masuk')
            ->assertJsonCount(1, 'data.transaksiList')
            ->assertJsonPath('data.transaksiList.0.id', $txMasukLama->id);

        // Pemilik menerima logPerubahanList lengkap dengan pelaku
        $this->actingAs($pemilik)
            ->getJson("/riwayat?produk_id={$kertas->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.logPerubahanList')
            ->assertJsonPath('data.logPerubahanList.0.transaksi_id', $txKeluarKemarin->id)
            ->assertJsonPath('data.logPerubahanList.0.aksi', LogTransaksi::AKSI_KOREKSI)
            ->assertJsonPath('data.logPerubahanList.0.pelaku.nama', 'Sari Pemilik');
    }

    public function test_fr06_input_query_array_dan_invalid_aman_di_web_dan_422_di_json(): void
    {
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'nama' => 'Buku Folio',
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        // Web mode menormalisasi query array/invalid tanpa error 500
        $this->actingAs($staf)
            ->get('/riwayat?produk_id[]=1&tipe[]=masuk')
            ->assertOk()
            ->assertViewHas('produkId', $produk->id)
            ->assertViewHas('tipe', 'semua');

        foreach (['abc', '-1', '999999'] as $badProdukId) {
            $this->actingAs($staf)
                ->get("/riwayat?produk_id={$badProdukId}&tipe=acak")
                ->assertOk()
                ->assertViewHas('produkId', $produk->id)
                ->assertViewHas('tipe', 'semua');
        }

        // JSON mode menolak query invalid/array dengan 422 rapi
        $this->actingAs($staf)
            ->getJson('/riwayat?produk_id[]=1&tipe[]=masuk')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors(['produk_id', 'tipe']);

        $this->actingAs($staf)
            ->getJson('/riwayat?produk_id=999999&tipe=salah')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors(['produk_id', 'tipe']);
    }

    public function test_fr11_staf_ditolak_403_saat_mencoba_koreksi_atau_hapus_transaksi(): void
    {
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'stok_saat_ini' => 15,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $transaksi = TransaksiStok::factory()->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 15,
        ]);

        $this->actingAs($staf)
            ->patch("/pemilik/transaksi/{$transaksi->id}", [
                'jumlah' => 10,
                'alasan' => 'Coba ubah sendiri',
            ])
            ->assertForbidden()
            ->assertSee('Akses Halaman Dibatasi');

        $this->actingAs($staf)
            ->patchJson("/pemilik/transaksi/{$transaksi->id}", [
                'jumlah' => 10,
                'alasan' => 'Coba ubah sendiri',
            ])
            ->assertForbidden()
            ->assertJson([
                'ok' => false,
                'message' => 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.',
            ]);

        $this->actingAs($staf)
            ->delete("/pemilik/transaksi/{$transaksi->id}", ['alasan' => 'Coba hapus'])
            ->assertForbidden();

        $this->actingAs($staf)
            ->deleteJson("/pemilik/transaksi/{$transaksi->id}", ['alasan' => 'Coba hapus'])
            ->assertForbidden()
            ->assertJsonPath('ok', false);

        // ID tidak ada tetap 403 untuk Staf (middleware role:pemilik berjalan lebih dulu)
        $this->actingAs($staf)
            ->deleteJson('/pemilik/transaksi/999999', ['alasan' => 'Coba hapus'])
            ->assertForbidden();

        $this->assertDatabaseHas('transaksi_stok', [
            'id' => $transaksi->id,
            'jumlah' => 15,
        ]);
        $this->assertSame(15, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('log_transaksi', 0);
    }

    public function test_fr11_koreksi_transaksi_atomik_mencatat_log_dan_menolak_saldo_negatif(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'nama' => 'Lakban Bening',
            'satuan' => 'roll',
            'stok_saat_ini' => 12,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $txMasuk = TransaksiStok::factory()->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 20,
            'catatan' => 'Kiriman awal',
        ]);
        $txKeluar = TransaksiStok::factory()->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 8,
            'catatan' => 'Penjualan pagi',
        ]);

        // Wajib isi alasan & jumlah > 0
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$txKeluar->id}", [
                'jumlah' => 0,
                'alasan' => '   ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah', 'alasan']);

        // Tolak koreksi jika membuat saldo menjadi negatif (12 + (5 - 20) = -3)
        $pesanNegatif = 'Koreksi/penghapusan dibatalkan karena akan membuat saldo stok produk menjadi negatif.';

        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$txMasuk->id}", [
                'jumlah' => 5,
                'catatan' => 'Koreksi salah',
                'alasan' => 'Salah ketik',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', $pesanNegatif);

        // Tolak koreksi keluar yang melebihi saldo (12 + (8 - 25) = -5) via Web
        $this->actingAs($pemilik)
            ->patch("/pemilik/transaksi/{$txKeluar->id}", [
                'jumlah' => 25,
                'catatan' => 'Terlalu besar',
                'alasan' => 'Tes negatif',
            ])
            ->assertRedirect("/riwayat?produk_id={$produk->id}")
            ->assertSessionHas('error_banner', $pesanNegatif);

        // Saldo, transaksi, dan log harus tetap bersih (0 log tertulis)
        $this->assertSame(12, $produk->fresh()->stok_saat_ini);
        $this->assertSame(20, $txMasuk->fresh()->jumlah);
        $this->assertSame(8, $txKeluar->fresh()->jumlah);
        $this->assertDatabaseCount('log_transaksi', 0);

        // Koreksi keluar valid via JSON: 8 -> 5 (saldo 12 -> 15)
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$txKeluar->id}", [
                'jumlah' => 5,
                'catatan' => 'Koreksi nota #12',
                'alasan' => 'Salah hitung jumlah keluar',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'Transaksi stok berhasil dikoreksi dan dicatat ke log audit.',
                'data' => [
                    'transaksi_id' => $txKeluar->id,
                    'produk_id' => $produk->id,
                    'jumlah' => 5,
                    'catatan' => 'Koreksi nota #12',
                    'stok_sebelum' => 12,
                    'stok_saat_ini' => 15,
                ],
            ]);

        $this->assertSame(15, $produk->fresh()->stok_saat_ini);

        $log = LogTransaksi::query()->firstOrFail();
        $this->assertSame($txKeluar->id, $log->transaksi_id);
        $this->assertSame($produk->id, $log->produk_id);
        $this->assertSame($pemilik->id, $log->user_id);
        $this->assertSame(LogTransaksi::AKSI_KOREKSI, $log->aksi);
        $this->assertSame(8, $log->data_sebelum['jumlah']);
        $this->assertSame(12, $log->data_sebelum['stok_produk']);
        $this->assertSame(5, $log->data_sesudah['jumlah']);
        $this->assertSame(15, $log->data_sesudah['stok_produk']);
        $this->assertSame('Salah hitung jumlah keluar', $log->alasan);

        // Koreksi masuk valid via Web: 20 -> 23 (saldo 15 -> 18) dengan session flash
        $this->actingAs($pemilik)
            ->patch("/pemilik/transaksi/{$txMasuk->id}", [
                'jumlah' => 23,
                'catatan' => 'Kiriman awal + bonus',
                'alasan' => 'Tambahan dari pemasok terlewat',
            ])
            ->assertRedirect("/riwayat?produk_id={$produk->id}")
            ->assertSessionHas('status', 'Transaksi stok berhasil dikoreksi dan dicatat ke log audit.')
            ->assertSessionHas('saved_row_id', $txMasuk->id);

        $this->assertSame(18, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('log_transaksi', 2);
    }

    public function test_fr11_hapus_transaksi_atomik_mengatur_transaksi_id_null_dan_menolak_saldo_negatif(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'stok_saat_ini' => 15,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $txMasuk = TransaksiStok::factory()->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 20,
        ]);
        $txKeluar = TransaksiStok::factory()->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 5,
        ]);

        // Wajib isi alasan saat hapus
        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/transaksi/{$txKeluar->id}", ['alasan' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan');

        // Hapus txMasuk (15 - 20 = -5) wajib ditolak tanpa menulis log
        $pesanNegatif = 'Koreksi/penghapusan dibatalkan karena akan membuat saldo stok produk menjadi negatif.';

        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/transaksi/{$txMasuk->id}", ['alasan' => 'Salah input'])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', $pesanNegatif);

        $this->actingAs($pemilik)
            ->delete("/pemilik/transaksi/{$txMasuk->id}", ['alasan' => 'Salah input'])
            ->assertRedirect("/riwayat?produk_id={$produk->id}")
            ->assertSessionHas('error_banner', $pesanNegatif);

        $this->assertDatabaseHas('transaksi_stok', ['id' => $txMasuk->id]);
        $this->assertSame(15, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('log_transaksi', 0);

        // Koreksi txKeluar terlebih dahulu, lalu hapus txKeluar agar teruji nullOnDelete lintas PG/SQLite
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$txKeluar->id}", [
                'jumlah' => 4,
                'catatan' => 'Revisi sebelum hapus',
                'alasan' => 'Cek nota ulang',
            ])
            ->assertOk();

        $this->assertSame(16, $produk->fresh()->stok_saat_ini);

        $this->actingAs($pemilik)
            ->deleteJson("/pemilik/transaksi/{$txKeluar->id}", [
                'alasan' => 'Transaksi duplikat dibatalkan',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'Transaksi stok berhasil dihapus dan dicatat ke log audit.',
                'data' => [
                    'transaksi_id' => $txKeluar->id,
                    'produk_id' => $produk->id,
                    'stok_sebelum' => 16,
                    'stok_saat_ini' => 20,
                ],
            ]);

        $this->assertDatabaseMissing('transaksi_stok', ['id' => $txKeluar->id]);
        $this->assertSame(20, $produk->fresh()->stok_saat_ini);

        // Seluruh log terkait (termasuk koreksi sebelumnya) kini memiliki transaksi_id = null
        $logs = LogTransaksi::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertNull($logs[0]->transaksi_id);
        $this->assertSame(LogTransaksi::AKSI_KOREKSI, $logs[0]->aksi);
        $this->assertNull($logs[1]->transaksi_id);
        $this->assertSame(LogTransaksi::AKSI_HAPUS, $logs[1]->aksi);
        $this->assertSame(4, $logs[1]->data_sebelum['jumlah']);
        $this->assertNull($logs[1]->data_sesudah);
        $this->assertSame('Transaksi duplikat dibatalkan', $logs[1]->alasan);
    }

    public function test_t13_konsistensi_saldo_produk_sama_persis_dengan_ledger_setelah_rangkaian_mutasi(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        // 1. Buat produk dengan stok_awal = 30 (membuat transaksi masuk awal = 30)
        $this->actingAs($pemilik)
            ->postJson('/pemilik/produk', [
                'nama' => 'Kertas Thermal 58mm',
                'satuan' => 'roll',
                'stok_minimum' => 10,
                'stok_awal' => 30,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ])
            ->assertCreated();

        $produk = Produk::query()->where('nama', 'Kertas Thermal 58mm')->firstOrFail();

        // 2. Staf catat masuk 20 -> saldo 50
        $this->actingAs($staf)->postJson('/transaksi-stok', [
            'produk_id' => $produk->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 20,
        ])->assertCreated();

        // 3. Staf catat keluar 8 -> saldo 42
        $resKeluar1 = $this->actingAs($staf)->postJson('/transaksi-stok', [
            'produk_id' => $produk->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 8,
            'catatan' => 'Penjualan shift 1',
        ])->assertCreated();

        // 4. Staf catat keluar 7 -> saldo 35
        $resKeluar2 = $this->actingAs($staf)->postJson('/transaksi-stok', [
            'produk_id' => $produk->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 7,
            'catatan' => 'Penjualan shift 2',
        ])->assertCreated();

        $txKeluar1Id = (int) $resKeluar1->json('data.transaksi_id');
        $txKeluar2Id = (int) $resKeluar2->json('data.transaksi_id');

        // 5. Pemilik koreksi keluar 8 -> 12 -> saldo 31
        $this->actingAs($pemilik)
            ->patchJson("/pemilik/transaksi/{$txKeluar1Id}", [
                'jumlah' => 12,
                'catatan' => 'Koreksi penjualan shift 1',
                'alasan' => 'Hitung ulang fisik',
            ])
            ->assertOk();

        // 6. Pemilik hapus keluar 7 (lewat Web) -> saldo 38
        $this->actingAs($pemilik)
            ->delete("/pemilik/transaksi/{$txKeluar2Id}", [
                'alasan' => 'Salah catat ganda',
            ])
            ->assertRedirect("/riwayat?produk_id={$produk->id}")
            ->assertSessionHas('status');

        $produk->refresh();
        $this->assertSame(38, $produk->stok_saat_ini);

        $sumMasuk = (int) DB::table('transaksi_stok')
            ->where('produk_id', $produk->id)
            ->where('tipe', TransaksiStok::TIPE_MASUK)
            ->sum('jumlah');
        $sumKeluar = (int) DB::table('transaksi_stok')
            ->where('produk_id', $produk->id)
            ->where('tipe', TransaksiStok::TIPE_KELUAR)
            ->sum('jumlah');

        $this->assertSame($sumMasuk - $sumKeluar, $produk->stok_saat_ini);

        $this->actingAs($pemilik)
            ->getJson("/riwayat?produk_id={$produk->id}")
            ->assertOk()
            ->assertJsonPath('data.produkTerpilih.stok_saat_ini', 38)
            ->assertJsonPath('data.produkTerpilih.saldo_cocok_ledger', true)
            ->assertJsonCount(2, 'data.logPerubahanList');
    }

    public function test_penanganan_error_403_404_422_dan_500_tidak_membocorkan_stack_trace(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();

        $forbiddenTokens = [
            'Stack trace',
            'RuntimeException',
            'QueryException',
            'SQLSTATE',
            'Illuminate\\',
            'vendor/',
            'vendor\\',
        ];

        // 403 HTML & JSON
        $res403Html = $this->actingAs($staf)->get('/pemilik/dasbor')->assertForbidden();
        $res403Json = $this->actingAs($staf)->getJson('/pemilik/dasbor')->assertForbidden();

        // 404 HTML & JSON (termasuk parameter non-numerik)
        $res404Html = $this->actingAs($pemilik)->get('/halaman-tidak-ada')->assertNotFound();
        $res404NonNumeric = $this->actingAs($pemilik)->delete('/pemilik/transaksi/bukan-angka')->assertNotFound();
        $res404Json = $this->actingAs($pemilik)->deleteJson('/pemilik/transaksi/999999', ['alasan' => 'cek'])->assertNotFound();

        // 422 JSON
        $res422Json = $this->actingAs($staf)->postJson('/transaksi-stok', ['jumlah' => 0])->assertUnprocessable();

        foreach ([
            $res403Html->getContent(),
            $res403Json->getContent(),
            $res404Html->getContent(),
            $res404NonNumeric->getContent(),
            $res404Json->getContent(),
            $res422Json->getContent(),
        ] as $body) {
            foreach ($forbiddenTokens as $token) {
                $this->assertStringNotContainsString($token, (string) $body);
            }
        }

        // 500 saat APP_DEBUG=false harus aman untuk HTML & JSON
        Route::get('/_uji-error-500', function (): never {
            throw new RuntimeException('SELECT * FROM rahasia_internal');
        });

        config()->set('app.debug', false);

        $res500Html = $this->get('/_uji-error-500')
            ->assertStatus(500)
            ->assertSee('Terjadi Gangguan pada Server');

        $res500Json = $this->getJson('/_uji-error-500')
            ->assertStatus(500)
            ->assertJson([
                'ok' => false,
                'message' => 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.',
            ]);

        foreach ([$res500Html->getContent(), $res500Json->getContent()] as $body500) {
            $this->assertStringNotContainsString('rahasia_internal', (string) $body500);
            $this->assertStringNotContainsString('SELECT *', (string) $body500);
            foreach ($forbiddenTokens as $token) {
                $this->assertStringNotContainsString($token, (string) $body500);
            }
        }
    }
}
