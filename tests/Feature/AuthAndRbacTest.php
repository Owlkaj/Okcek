<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_t6_tamu_diarahkan_ke_login_dan_mendapat_401_untuk_json(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();

        $protectedRoutes = [
            '/stok',
            '/riwayat',
            '/pemilik/dasbor',
            '/pemilik/daftar-belanja',
            '/pemilik/master-data',
            '/pemilik/staf',
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect('/login');
            $this->getJson($url)
                ->assertUnauthorized()
                ->assertJson([
                    'ok' => false,
                ]);
        }
    }

    public function test_pemilik_dan_staf_aktif_berhasil_login_dan_diarahkan_sesuai_peran(): void
    {
        $pemilik = User::factory()->pemilik()->create([
            'email' => 'pemilik@okcek.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $staf = User::factory()->create([
            'email' => 'staf@okcek.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/login', [
            'email' => $pemilik->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/pemilik/dasbor');

        $this->assertAuthenticatedAs($pemilik);
        $this->get('/')->assertRedirect('/pemilik/dasbor');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->postJson('/login', [
            'email' => $staf->email,
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.user.role', User::ROLE_STAF)
            ->assertJsonPath('data.redirect_to', url('/stok'));

        $this->assertAuthenticatedAs($staf);
        $this->get('/')->assertRedirect('/stok');
    }

    public function test_login_ditolak_jika_sandi_salah_atau_akun_nonaktif(): void
    {
        $stafAktif = User::factory()->create([
            'email' => 'aktif@okcek.test',
            'password' => Hash::make('sandibenar1'),
        ]);

        $stafNonaktif = User::factory()->nonaktif()->create([
            'email' => 'nonaktif@okcek.test',
            'password' => Hash::make('sandibenar1'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $stafAktif->email,
                'password' => 'sandisalah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->postJson('/login', [
            'email' => $stafNonaktif->email,
            'password' => 'sandibenar1',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_staf_yang_dinonaktifkan_saat_sedang_login_otomatis_dikeluarkan(): void
    {
        $staf = User::factory()->create(['is_active' => true]);

        $this->actingAs($staf)->get('/stok')->assertOk();

        $staf->update(['is_active' => false]);

        $this->actingAs($staf->fresh())
            ->get('/stok')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($staf->fresh())
            ->getJson('/stok')
            ->assertForbidden()
            ->assertJsonPath('ok', false);
    }

    public function test_t5_staf_mendapat_403_saat_mengakses_halaman_pemilik(): void
    {
        $staf = User::factory()->create();

        $this->actingAs($staf)->get('/stok')->assertOk();
        $this->actingAs($staf)->get('/riwayat')->assertOk();

        foreach ([
            '/pemilik/dasbor',
            '/pemilik/daftar-belanja',
            '/pemilik/master-data',
            '/pemilik/staf',
        ] as $ownerUrl) {
            $this->actingAs($staf)
                ->get($ownerUrl)
                ->assertForbidden()
                ->assertSee('Akses Halaman Dibatasi');

            $this->actingAs($staf)
                ->getJson($ownerUrl)
                ->assertForbidden()
                ->assertJson([
                    'ok' => false,
                    'message' => 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.',
                ]);
        }
    }

    public function test_t11_staf_ditolak_403_saat_mengirim_http_mutasi_master_data_atau_staf(): void
    {
        $staf = User::factory()->create();
        $stafLain = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);

        $this->actingAs($staf)->post('/pemilik/produk', [
            'nama' => 'Produk Ilegal',
            'satuan' => 'pcs',
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ])->assertForbidden();

        $this->actingAs($staf)->patch("/pemilik/produk/{$produk->id}", [
            'nama' => 'Diubah Staf',
            'satuan' => 'pcs',
            'stok_minimum' => 1,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ])->assertForbidden();

        $this->actingAs($staf)->patch("/pemilik/produk/{$produk->id}/status")->assertForbidden();
        $this->actingAs($staf)->delete("/pemilik/produk/{$produk->id}")->assertForbidden();
        $this->actingAs($staf)->post('/pemilik/kategori', ['nama' => 'Baru'])->assertForbidden();
        $this->actingAs($staf)->delete("/pemilik/kategori/{$kategori->id}")->assertForbidden();
        $this->actingAs($staf)->post('/pemilik/supplier', ['nama' => 'Baru'])->assertForbidden();
        $this->actingAs($staf)->delete("/pemilik/supplier/{$supplier->id}")->assertForbidden();
        $this->actingAs($staf)->post('/pemilik/staf', [
            'nama' => 'Ilegal',
            'email' => 'ilegal@okcek.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertForbidden();
        $this->actingAs($staf)->patch("/pemilik/staf/{$stafLain->id}/status")->assertForbidden();
        $this->actingAs($staf)->patch("/pemilik/staf/{$stafLain->id}/password", [
            'password' => 'rahasiaBaru123',
            'password_confirmation' => 'rahasiaBaru123',
        ])->assertForbidden();

        $this->assertDatabaseHas('produk', ['id' => $produk->id, 'nama' => $produk->nama]);
        $this->assertDatabaseHas('kategori', ['id' => $kategori->id]);
        $this->assertDatabaseHas('supplier', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('users', ['email' => 'ilegal@okcek.test']);
        $this->assertTrue($stafLain->fresh()->is_active);
    }

    public function test_pemilik_dapat_mengakses_rute_pemilik_dan_rute_operasional(): void
    {
        $pemilik = User::factory()->pemilik()->create();

        foreach ([
            '/pemilik/dasbor',
            '/pemilik/daftar-belanja',
            '/pemilik/master-data',
            '/pemilik/staf',
            '/stok',
            '/riwayat',
        ] as $url) {
            $this->actingAs($pemilik)->get($url)->assertOk();
        }

        $this->actingAs($pemilik)
            ->get('/login')
            ->assertRedirect('/pemilik/dasbor');

        $this->actingAs($pemilik)
            ->deleteJson('/pemilik/produk/999999')
            ->assertNotFound()
            ->assertJson([
                'ok' => false,
                'message' => 'Data yang diminta tidak ditemukan.',
            ]);
    }

    public function test_login_menormalisasi_huruf_besar_kecil_dan_spasi_pada_email(): void
    {
        $pemilik = User::factory()->pemilik()->create([
            'email' => 'pemilik.toko@okcek.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $staf = User::factory()->create([
            'email' => 'staf.gudang@okcek.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/login', [
            'email' => '  PEMILIK.TOKO@OKCEK.TEST  ',
            'password' => 'rahasia123',
        ])->assertRedirect('/pemilik/dasbor');

        $this->assertAuthenticatedAs($pemilik);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->postJson('/login', [
            'email' => "  Staf.Gudang@Okcek.Test \n",
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.user.email', 'staf.gudang@okcek.test');

        $this->assertAuthenticatedAs($staf);
    }
}
