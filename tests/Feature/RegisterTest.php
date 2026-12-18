<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dapat_membuka_halaman_buat_akun(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Buat Akun')
            ->assertSee('name="nama"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_pengguna_yang_sudah_login_diarahkan_keluar_dari_register(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();

        $this->actingAs($pemilik)
            ->get('/register')
            ->assertRedirect('/pemilik/dasbor');

        $this->actingAs($pemilik)
            ->post('/register', [
                'nama' => 'Akun Tambahan',
                'email' => 'tambahan@okcek.local',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/pemilik/dasbor');

        $this->actingAs($staf)
            ->get('/register')
            ->assertRedirect('/stok');

        $this->assertDatabaseMissing('users', ['email' => 'tambahan@okcek.local']);
    }

    public function test_pendaftaran_valid_web_membuat_pemilik_aktif_menghash_sandi_dan_login_otomatis(): void
    {
        $response = $this->post('/register', [
            'nama' => '  Sari Rahmawati  ',
            'email' => '  Pemilik.Baru@Okcek.Local  ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/pemilik/dasbor')
            ->assertSessionHas('success', 'Akun berhasil dibuat. Selamat datang di Okcek!');

        $user = User::query()->where('email', 'pemilik.baru@okcek.local')->first();
        $this->assertNotNull($user);
        $this->assertSame('Sari Rahmawati', $user->nama);
        $this->assertSame('pemilik.baru@okcek.local', $user->email);
        $this->assertSame(User::ROLE_PEMILIK, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->assertAuthenticatedAs($user);
        $this->get('/pemilik/dasbor')->assertOk();

        // Pastikan sandi tidak ter-hash ganda sehingga pengguna dapat login kembali setelah keluar
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => 'pemilik.baru@okcek.local',
            'password' => 'rahasia123',
        ])->assertRedirect('/pemilik/dasbor');
        $this->assertAuthenticatedAs($user);
    }

    public function test_pendaftaran_valid_json_mengembalikan_201_tanpa_field_rahasia(): void
    {
        $response = $this->postJson('/register', [
            'nama' => 'Toko Berkah',
            'email' => 'TOKO.BERKAH@OKCEK.LOCAL',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertCreated()
            ->assertJson([
                'ok' => true,
                'message' => 'Akun berhasil dibuat. Selamat datang di Okcek!',
                'data' => [
                    'user' => [
                        'nama' => 'Toko Berkah',
                        'email' => 'toko.berkah@okcek.local',
                        'role' => User::ROLE_PEMILIK,
                        'is_active' => true,
                    ],
                    'redirect_to' => route('pemilik.dasbor'),
                ],
            ])
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertStringNotContainsString('rahasia123', (string) $response->getContent());
        $this->assertAuthenticated();
    }

    public function test_pendaftaran_menolak_email_duplikat_sandi_pendek_dan_konfirmasi_tidak_cocok(): void
    {
        User::factory()->pemilik()->create([
            'email' => 'baru@okcek.local',
        ]);

        // Email duplikat dengan variasi huruf kapital (case-insensitive)
        $this->postJson('/register', [
            'nama' => 'Duplikat',
            'email' => '  BARU@OKCEK.LOCAL  ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        // Kata sandi kurang dari 8 karakter
        $this->postJson('/register', [
            'nama' => 'Sandi Pendek',
            'email' => 'pendek@okcek.local',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        // Konfirmasi kata sandi tidak cocok
        $this->postJson('/register', [
            'nama' => 'Konfirmasi Salah',
            'email' => 'konfirmasi@okcek.local',
            'password' => 'rahasia123',
            'password_confirmation' => 'tidaksama1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        // Nama kosong pada form web
        $this->from('/register')
            ->post('/register', [
                'nama' => '   ',
                'email' => 'bukan-email',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['nama', 'email']);

        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_payload_role_dan_is_active_diabaikan_server_saat_mendaftar(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Uji Manipulasi Peran',
            'email' => 'manipulasi@okcek.local',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => User::ROLE_STAF,
            'is_active' => false,
        ]);

        $response->assertRedirect('/pemilik/dasbor');

        $user = User::query()->where('email', 'manipulasi@okcek.local')->firstOrFail();
        $this->assertSame(User::ROLE_PEMILIK, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertAuthenticatedAs($user);
    }

    public function test_rute_pendaftaran_memiliki_rate_limit_throttle(): void
    {
        $route = Route::getRoutes()->getByName('register.store');
        $this->assertNotNull($route);
        $this->assertContains('throttle:10,1', $route->gatherMiddleware());

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/register', [
                'nama' => '',
                'email' => 'bukan-email',
                'password' => '123',
                'password_confirmation' => '123',
            ])->assertUnprocessable();
        }

        $this->postJson('/register', [
            'nama' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertStatus(429);
    }
}
