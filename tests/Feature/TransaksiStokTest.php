<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiStokTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dan_staf_nonaktif_ditolak_saat_mencatat_transaksi_stok(): void
    {
        $produk = $this->buatProdukDenganStok(10);

        $payload = [
            'produk_id' => $produk->id,
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 5,
        ];

        $this->post('/transaksi-stok', $payload)->assertRedirect('/login');
        $this->postJson('/transaksi-stok', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('ok', false);

        $stafNonaktif = User::factory()->nonaktif()->create();

        $this->actingAs($stafNonaktif)
            ->post('/transaksi-stok', $payload)
            ->assertRedirect('/login');

        $this->actingAs($stafNonaktif->fresh())
            ->postJson('/transaksi-stok', $payload)
            ->assertForbidden()
            ->assertJsonPath('ok', false);

        $this->assertSame(10, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('transaksi_stok', 0);
    }

    public function test_t1_staf_mencatat_barang_masuk_atomik_lewat_web_dan_json(): void
    {
        $staf = User::factory()->create();
        $produk = $this->buatProdukDenganStok(5, 'lembar', 'Materai 10.000');
        $hariIniJakarta = now('Asia/Jakarta')->toDateString();

        // Mode Web tanpa field tanggal memakai tanggal hari ini Asia/Jakarta
        $this->actingAs($staf)
            ->from('/stok')
            ->post('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_MASUK,
                'jumlah' => 20,
                'catatan' => 'Restok pagi dari Agen Pos',
            ])
            ->assertRedirect('/stok')
            ->assertSessionHas('status', 'Transaksi barang masuk berhasil dicatat.')
            ->assertSessionHas('saved_product_id', $produk->id);

        $this->assertSame(25, $produk->fresh()->stok_saat_ini);
        $transaksiWeb = TransaksiStok::query()
            ->where('produk_id', $produk->id)
            ->where('user_id', $staf->id)
            ->where('catatan', 'Restok pagi dari Agen Pos')
            ->firstOrFail();

        $this->assertSame(TransaksiStok::TIPE_MASUK, $transaksiWeb->tipe);
        $this->assertSame(20, $transaksiWeb->jumlah);
        $this->assertSame($hariIniJakarta, $transaksiWeb->tanggal?->toDateString());

        // Mode JSON mengembalikan 201 Created sesuai Kontrak API Bagian 3.2
        $response = $this->actingAs($staf)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_MASUK,
                'jumlah' => 15,
                'tanggal' => '2026-12-16',
                'catatan' => 'Tambahan kiriman sore',
            ]);

        $response->assertCreated()
            ->assertJson([
                'ok' => true,
                'message' => 'Transaksi barang masuk berhasil dicatat.',
                'data' => [
                    'produk_id' => $produk->id,
                    'nama_produk' => 'Materai 10.000',
                    'tipe' => TransaksiStok::TIPE_MASUK,
                    'jumlah' => 15,
                    'stok_sebelum' => 25,
                    'stok_saat_ini' => 40,
                    'tanggal' => '2026-12-16',
                ],
            ]);

        $this->assertIsInt($response->json('data.transaksi_id'));
        $this->assertSame(40, $produk->fresh()->stok_saat_ini);
    }

    public function test_t2_staf_dan_pemilik_mencatat_barang_keluar_hingga_tepat_habis(): void
    {
        $staf = User::factory()->create();
        $pemilik = User::factory()->pemilik()->create();
        $produk = $this->buatProdukDenganStok(11, 'lembar', 'Materai 10.000');

        // Staf catat keluar 5 unit lewat JSON
        $this->actingAs($staf)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_KELUAR,
                'jumlah' => 5,
                'tanggal' => '2026-12-16',
                'catatan' => 'Dipakai Sendiri - bungkus paket toko',
            ])
            ->assertCreated()
            ->assertJson([
                'ok' => true,
                'message' => 'Transaksi barang keluar berhasil dicatat.',
                'data' => [
                    'produk_id' => $produk->id,
                    'nama_produk' => 'Materai 10.000',
                    'tipe' => TransaksiStok::TIPE_KELUAR,
                    'jumlah' => 5,
                    'stok_sebelum' => 11,
                    'stok_saat_ini' => 6,
                    'tanggal' => '2026-12-16',
                ],
            ]);

        $this->assertDatabaseHas('transaksi_stok', [
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => 5,
            'catatan' => 'Dipakai Sendiri - bungkus paket toko',
        ]);

        // Pemilik catat keluar tepat menghabiskan sisa 6 unit lewat Web
        $this->actingAs($pemilik)
            ->from('/stok')
            ->post('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_KELUAR,
                'jumlah' => 6,
                'catatan' => 'Penjualan tunai',
            ])
            ->assertRedirect('/stok')
            ->assertSessionHas('status', 'Transaksi barang keluar berhasil dicatat.')
            ->assertSessionHas('saved_product_id', $produk->id);

        $this->assertSame(0, $produk->fresh()->stok_saat_ini);
    }

    public function test_t3_menolak_jumlah_nol_negatif_atau_input_tidak_valid_tanpa_mengubah_saldo(): void
    {
        $staf = User::factory()->create();
        $produk = $this->buatProdukDenganStok(10, 'pcs', 'Pulpen Hitam');

        foreach ([0, -3] as $jumlahInvalid) {
            $this->actingAs($staf)
                ->from('/stok')
                ->post('/transaksi-stok', [
                    'produk_id' => $produk->id,
                    'tipe' => TransaksiStok::TIPE_KELUAR,
                    'jumlah' => $jumlahInvalid,
                ])
                ->assertRedirect('/stok')
                ->assertSessionHasErrors([
                    'jumlah' => 'Jumlah barang harus lebih dari 0.',
                ]);

            $this->actingAs($staf)
                ->postJson('/transaksi-stok', [
                    'produk_id' => $produk->id,
                    'tipe' => TransaksiStok::TIPE_MASUK,
                    'jumlah' => $jumlahInvalid,
                ])
                ->assertUnprocessable()
                ->assertJsonPath('ok', false)
                ->assertJsonPath('errors.jumlah.0', 'Jumlah barang harus lebih dari 0.');
        }

        // Input non-skalar/array, tipe tidak valid, tanggal salah, atau produk tidak ada
        $this->actingAs($staf)
            ->postJson('/transaksi-stok', [
                'produk_id' => 999999,
                'tipe' => 'rusak',
                'jumlah' => ['5'],
                'tanggal' => 'bukan-tanggal',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors(['produk_id', 'tipe', 'jumlah', 'tanggal']);

        $this->assertSame(10, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('transaksi_stok', 0);
    }

    public function test_t7_barang_keluar_melebihi_stok_saat_ini_ditolak_422_dan_saldo_tetap(): void
    {
        $staf = User::factory()->create();
        $produk = $this->buatProdukDenganStok(6, 'lembar', 'Materai 10.000');

        $this->actingAs($staf)
            ->postJson('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_KELUAR,
                'jumlah' => 10,
                'catatan' => 'Penjualan',
            ])
            ->assertUnprocessable()
            ->assertJson([
                'ok' => false,
                'errors' => [
                    'jumlah' => [
                        'Stok tidak mencukupi. Saldo saat ini 6 lembar.',
                    ],
                ],
            ]);

        $this->actingAs($staf)
            ->from('/stok')
            ->post('/transaksi-stok', [
                'produk_id' => $produk->id,
                'tipe' => TransaksiStok::TIPE_KELUAR,
                'jumlah' => 7,
            ])
            ->assertRedirect('/stok')
            ->assertSessionHasErrors([
                'jumlah' => 'Stok tidak mencukupi. Saldo saat ini 6 lembar.',
            ]);

        $this->assertSame(6, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('transaksi_stok', 0);
    }

    private function buatProdukDenganStok(
        int $stokAwal,
        string $satuan = 'pcs',
        string $nama = 'Produk Uji'
    ): Produk {
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        return Produk::factory()->create([
            'nama' => $nama,
            'satuan' => $satuan,
            'stok_saat_ini' => $stokAwal,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
    }
}
