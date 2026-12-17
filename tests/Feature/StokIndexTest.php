<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_akses_get_stok_untuk_pemilik_staf_tamu_dan_akun_nonaktif(): void
    {
        $this->get('/stok')->assertRedirect('/login');
        $this->getJson('/stok')
            ->assertUnauthorized()
            ->assertJsonPath('ok', false);

        $stafNonaktif = User::factory()->nonaktif()->create();
        $this->actingAs($stafNonaktif)
            ->get('/stok')
            ->assertRedirect('/login');
        $this->actingAs($stafNonaktif->fresh())
            ->getJson('/stok')
            ->assertForbidden()
            ->assertJsonPath('ok', false);

        $staf = User::factory()->create();
        $pemilik = User::factory()->pemilik()->create();

        $this->actingAs($staf)
            ->get('/stok')
            ->assertOk()
            ->assertViewIs('stok.index')
            ->assertViewHas('activeMenu', 'stok');

        $this->actingAs($pemilik)
            ->get('/stok')
            ->assertOk()
            ->assertViewIs('stok.index')
            ->assertViewHas('activeMenu', 'stok');
    }

    public function test_stok_json_mengembalikan_struktur_sesuai_kontrak_api(): void
    {
        $staf = User::factory()->create();
        $katAtk = Kategori::factory()->create(['nama' => 'ATK']);
        $katKemasan = Kategori::factory()->create(['nama' => 'Kemasan']);
        $supPos = Supplier::factory()->create(['nama' => 'Agen Pos']);
        $supPlastik = Supplier::factory()->create(['nama' => 'Toko Plastik']);

        $amplop = Produk::factory()->create([
            'nama' => 'Amplop Coklat',
            'satuan' => 'pak',
            'stok_saat_ini' => 12,
            'stok_minimum' => 5,
            'kategori_id' => $katAtk->id,
            'supplier_id' => $supPos->id,
        ]);
        $kardus = Produk::factory()->create([
            'nama' => 'Kardus Sedang',
            'satuan' => 'lembar',
            'stok_saat_ini' => 8,
            'stok_minimum' => 10,
            'kategori_id' => $katKemasan->id,
            'supplier_id' => $supPlastik->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Materai 10.000',
            'satuan' => 'lembar',
            'stok_saat_ini' => 6,
            'stok_minimum' => 15,
            'kategori_id' => $katAtk->id,
            'supplier_id' => $supPos->id,
        ]);

        $this->actingAs($staf)
            ->getJson('/stok')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.q', '')
            ->assertJsonPath('data.kategori_id', null)
            ->assertJsonPath('data.total_produk', 3)
            ->assertJsonCount(2, 'data.kategoriList')
            ->assertJsonPath('data.kategoriList.0.id', $katAtk->id)
            ->assertJsonPath('data.kategoriList.0.nama', 'ATK')
            ->assertJsonPath('data.kategoriList.0.jumlah_produk', 2)
            ->assertJsonPath('data.kategoriList.1.id', $katKemasan->id)
            ->assertJsonPath('data.kategoriList.1.nama', 'Kemasan')
            ->assertJsonPath('data.kategoriList.1.jumlah_produk', 1)
            ->assertJsonCount(3, 'data.produkList')
            ->assertJsonPath('data.produkList.0', [
                'id' => $amplop->id,
                'nama' => 'Amplop Coklat',
                'satuan' => 'pak',
                'stok_saat_ini' => 12,
                'stok_minimum' => 5,
                'kategori' => [
                    'id' => $katAtk->id,
                    'nama' => 'ATK',
                ],
                'supplier' => [
                    'id' => $supPos->id,
                    'nama' => 'Agen Pos',
                ],
            ])
            ->assertJsonPath('data.produkList.1.id', $kardus->id);
    }

    public function test_filter_q_escape_wildcard_dan_kategori_id_pada_get_stok(): void
    {
        $staf = User::factory()->create();
        $katAtk = Kategori::factory()->create(['nama' => 'ATK']);
        $katKemasan = Kategori::factory()->create(['nama' => 'Kemasan']);
        $supplier = Supplier::factory()->create(['nama' => 'CV Makmur']);

        Produk::factory()->create([
            'nama' => 'Pulpen Hitam',
            'kategori_id' => $katAtk->id,
            'supplier_id' => $supplier->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Lakban 100% Kuat',
            'kategori_id' => $katKemasan->id,
            'supplier_id' => $supplier->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Kertas_Folio F4',
            'kategori_id' => $katAtk->id,
            'supplier_id' => $supplier->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Kabel\\Roll',
            'kategori_id' => $katAtk->id,
            'supplier_id' => $supplier->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Dus Paket',
            'kategori_id' => $katKemasan->id,
            'supplier_id' => $supplier->id,
        ]);

        // Escape wildcard '%' (tidak mengembalikan seluruh produk)
        $this->actingAs($staf)
            ->getJson('/stok?q='.urlencode('%'))
            ->assertOk()
            ->assertJsonPath('data.q', '%')
            ->assertJsonPath('data.total_produk', 5)
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Lakban 100% Kuat');

        // Escape wildcard '_' (tidak cocok dengan karakter tunggal sembarang)
        $this->actingAs($staf)
            ->getJson('/stok?q=_')
            ->assertOk()
            ->assertJsonPath('data.q', '_')
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Kertas_Folio F4');

        // Escape wildcard '\'
        $this->actingAs($staf)
            ->getJson('/stok?q='.urlencode('\\'))
            ->assertOk()
            ->assertJsonCount(1, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Kabel\\Roll');

        // Pencarian huruf besar/kecil di web view tetap mengirim totalProduk asli
        $this->actingAs($staf)
            ->get('/stok?q=LAKBAN')
            ->assertOk()
            ->assertViewHas('q', 'LAKBAN')
            ->assertViewHas('totalProduk', 5)
            ->assertViewHas('produkList', fn ($list) => $list->pluck('nama')->all() === ['Lakban 100% Kuat']);

        // Filter kategori_id menjaga total_produk dan jumlah_produk seluruh tab tetap akurat
        $this->actingAs($staf)
            ->getJson('/stok?kategori_id='.$katKemasan->id)
            ->assertOk()
            ->assertJsonPath('data.kategori_id', $katKemasan->id)
            ->assertJsonPath('data.total_produk', 5)
            ->assertJsonCount(2, 'data.kategoriList')
            ->assertJsonCount(2, 'data.produkList')
            ->assertJsonPath('data.produkList.0.nama', 'Dus Paket')
            ->assertJsonPath('data.produkList.1.nama', 'Lakban 100% Kuat');

        // Kombinasi filter q dan kategori_id
        $this->actingAs($staf)
            ->getJson('/stok?q=pulpen&kategori_id='.$katKemasan->id)
            ->assertOk()
            ->assertJsonCount(0, 'data.produkList');
    }

    public function test_input_tidak_valid_atau_array_tidak_memicu_error_500(): void
    {
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create(['nama' => 'ATK']);
        $supplier = Supplier::factory()->create(['nama' => 'Agen Pos']);

        Produk::factory()->create([
            'nama' => 'Buku Tulis',
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        Produk::factory()->create([
            'nama' => 'Spidol Papan',
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        // Input array pada web diperlakukan ramah tanpa error 500
        $this->actingAs($staf)
            ->get('/stok?q[]=x&kategori_id[]=1')
            ->assertOk()
            ->assertViewHas('q', '')
            ->assertViewHas('kategoriId', null)
            ->assertViewHas('totalProduk', 2)
            ->assertViewHas('produkList', fn ($list) => $list->count() === 2);

        // kategori_id non-numerik, negatif, atau tidak ditemukan di web diperlakukan null
        foreach (['abc', '-1', '0', '999999'] as $invalidKategoriId) {
            $this->actingAs($staf)
                ->get('/stok?kategori_id='.$invalidKategoriId)
                ->assertOk()
                ->assertViewHas('kategoriId', null);
        }

        // Panjang q > 100 di web dibatasi aman tanpa error 500
        $this->actingAs($staf)
            ->get('/stok?q='.str_repeat('a', 120))
            ->assertOk()
            ->assertViewHas('q', str_repeat('a', 100));

        // Input array atau kategori_id tidak ada pada JSON mengembalikan 422 rapi (bukan 500)
        $this->actingAs($staf)
            ->getJson('/stok?q[]=x&kategori_id[]=1')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors(['q', 'kategori_id']);

        $this->actingAs($staf)
            ->getJson('/stok?kategori_id=999999')
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors('kategori_id');
    }
}
