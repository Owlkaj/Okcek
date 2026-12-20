<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SecurityAndRbacAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_rute_pemilik_mengembalikan_403_untuk_staf_baik_html_maupun_json(): void
    {
        $staf = User::factory()->create();
        $stafLain = User::factory()->create();
        $kategori = Kategori::factory()->create(['nama' => 'ATK Audit']);
        $supplier = Supplier::factory()->create(['nama' => 'Pemasok Audit']);
        $produk = Produk::factory()->create([
            'nama' => 'Produk Audit',
            'stok_saat_ini' => 20,
            'stok_minimum' => 5,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $transaksi = TransaksiStok::factory()->masuk(20)->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
        ]);

        // Pastikan seluruh rute berawalan pemilik/ di routes/web.php dilindungi middleware role:pemilik
        $ownerRouteNames = [];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'pemilik/')) {
                $middlewares = $route->gatherMiddleware();
                $this->assertContains('auth', $middlewares, "Rute {$route->uri()} wajib memiliki middleware auth.");
                $this->assertContains('active', $middlewares, "Rute {$route->uri()} wajib memiliki middleware active.");
                $this->assertContains('role:pemilik', $middlewares, "Rute {$route->uri()} wajib memiliki middleware role:pemilik.");
                $ownerRouteNames[] = $route->getName();
            }
        }
        $this->assertCount(19, $ownerRouteNames);

        $ownerRequests = [
            ['GET', '/pemilik/dasbor', []],
            ['GET', '/pemilik/daftar-belanja', []],
            ['GET', '/pemilik/master-data', []],
            ['POST', '/pemilik/produk', [
                'nama' => 'Produk Ilegal',
                'satuan' => 'pcs',
                'stok_minimum' => 5,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ]],
            ['PATCH', "/pemilik/produk/{$produk->id}", [
                'nama' => 'Produk Diubah Staf',
                'satuan' => 'pcs',
                'stok_minimum' => 2,
                'kategori_id' => $kategori->id,
                'supplier_id' => $supplier->id,
            ]],
            ['PATCH', "/pemilik/produk/{$produk->id}/status", []],
            ['DELETE', "/pemilik/produk/{$produk->id}", []],
            ['POST', '/pemilik/kategori', ['nama' => 'Kategori Ilegal']],
            ['PATCH', "/pemilik/kategori/{$kategori->id}", ['nama' => 'Kategori Diubah Staf']],
            ['DELETE', "/pemilik/kategori/{$kategori->id}", []],
            ['POST', '/pemilik/supplier', ['nama' => 'Pemasok Ilegal', 'kontak' => '081200']],
            ['PATCH', "/pemilik/supplier/{$supplier->id}", ['nama' => 'Pemasok Diubah Staf']],
            ['DELETE', "/pemilik/supplier/{$supplier->id}", []],
            ['GET', '/pemilik/staf', []],
            ['POST', '/pemilik/staf', [
                'nama' => 'Staf Ilegal',
                'email' => 'ilegal.staf@okcek.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]],
            ['PATCH', "/pemilik/staf/{$stafLain->id}/status", []],
            ['PATCH', "/pemilik/staf/{$stafLain->id}/password", [
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ]],
            ['PATCH', "/pemilik/transaksi/{$transaksi->id}", ['jumlah' => 10, 'alasan' => 'Audit']],
            ['DELETE', "/pemilik/transaksi/{$transaksi->id}", ['alasan' => 'Audit']],
        ];

        $this->assertCount(count($ownerRouteNames), $ownerRequests);

        foreach ($ownerRequests as [$method, $uri, $payload]) {
            $htmlRes = $this->actingAs($staf)->call($method, $uri, $payload);
            $htmlRes->assertForbidden();
            $this->assertStringContainsString('Akses Halaman Dibatasi', (string) $htmlRes->getContent());
            $this->assertNoSensitiveLeak((string) $htmlRes->getContent());

            $jsonRes = $this->actingAs($staf)->json($method, $uri, $payload);
            $jsonRes->assertForbidden()
                ->assertJson([
                    'ok' => false,
                    'message' => 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.',
                ]);
            $this->assertNoSensitiveLeak((string) $jsonRes->getContent());
        }

        // Pastikan tidak ada satu pun mutasi staf yang lolos
        $this->assertSame('Produk Audit', $produk->fresh()->nama);
        $this->assertSame('ATK Audit', $kategori->fresh()->nama);
        $this->assertSame('Pemasok Audit', $supplier->fresh()->nama);
        $this->assertTrue($stafLain->fresh()->is_active);
        $this->assertSame(20, $transaksi->fresh()->jumlah);
        $this->assertDatabaseMissing('users', ['email' => 'ilegal.staf@okcek.test']);
    }

    public function test_seluruh_rute_terlindungi_mengarahkan_tamu_ke_login_dan_401_json(): void
    {
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();
        $produk = Produk::factory()->create([
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ]);
        $staf = User::factory()->create();
        $transaksi = TransaksiStok::factory()->masuk(10)->create([
            'produk_id' => $produk->id,
            'user_id' => $staf->id,
        ]);

        // Verifikasi setiap rute terlindungi di daftar rute memiliki middleware auth & active
        $publicUris = ['/', 'login', 'register', 'up', 'preview/pemilik', 'preview/staf', 'storage/{path}'];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (in_array($uri, $publicUris, true) || str_starts_with($uri, '_')) {
                continue;
            }
            $middlewares = $route->gatherMiddleware();
            $this->assertContains('auth', $middlewares, "Rute {$uri} wajib memerlukan autentikasi.");
            $this->assertContains('active', $middlewares, "Rute {$uri} wajib memeriksa status aktif pengguna.");
        }

        $protectedRequests = [
            ['GET', '/stok', []],
            ['POST', '/transaksi-stok', ['produk_id' => $produk->id, 'tipe' => 'masuk', 'jumlah' => 1]],
            ['GET', '/riwayat', []],
            ['POST', '/logout', []],
            ['GET', '/pemilik/dasbor', []],
            ['GET', '/pemilik/daftar-belanja', []],
            ['GET', '/pemilik/master-data', []],
            ['POST', '/pemilik/produk', []],
            ['PATCH', "/pemilik/produk/{$produk->id}", []],
            ['PATCH', "/pemilik/produk/{$produk->id}/status", []],
            ['DELETE', "/pemilik/produk/{$produk->id}", []],
            ['POST', '/pemilik/kategori', []],
            ['PATCH', "/pemilik/kategori/{$kategori->id}", []],
            ['DELETE', "/pemilik/kategori/{$kategori->id}", []],
            ['POST', '/pemilik/supplier', []],
            ['PATCH', "/pemilik/supplier/{$supplier->id}", []],
            ['DELETE', "/pemilik/supplier/{$supplier->id}", []],
            ['GET', '/pemilik/staf', []],
            ['POST', '/pemilik/staf', []],
            ['PATCH', "/pemilik/staf/{$staf->id}/status", []],
            ['PATCH', "/pemilik/staf/{$staf->id}/password", []],
            ['PATCH', "/pemilik/transaksi/{$transaksi->id}", []],
            ['DELETE', "/pemilik/transaksi/{$transaksi->id}", []],
        ];

        foreach ($protectedRequests as [$method, $uri, $payload]) {
            $this->call($method, $uri, $payload)->assertRedirect('/login');
            $this->json($method, $uri, $payload)
                ->assertUnauthorized()
                ->assertJson(['ok' => false]);
        }
    }

    public function test_rute_preview_tidak_aktif_saat_non_local_dan_production(): void
    {
        $this->get('/preview/pemilik')->assertNotFound();
        $this->get('/preview/staf')->assertNotFound();

        $process = Process::path(base_path())
            ->env([
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_KEY' => 'base64:'.base64_encode(str_repeat('a', 32)),
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
            ])
            ->run([PHP_BINARY, 'artisan', 'route:list', '--json']);

        $this->assertTrue($process->successful(), $process->errorOutput());

        $routes = json_decode($process->output(), true);
        $this->assertIsArray($routes);

        $uris = array_column($routes, 'uri');
        $this->assertNotContains('preview/pemilik', $uris);
        $this->assertNotContains('preview/staf', $uris);
    }

    public function test_app_debug_false_tidak_membocorkan_path_class_exception_atau_sql(): void
    {
        config()->set('app.debug', false);

        $pemilik = User::factory()->pemilik()->create();
        $staf = User::factory()->create();
        $kategori = Kategori::factory()->create();
        $supplier = Supplier::factory()->create();

        // 403 HTML & JSON
        $res403Html = $this->actingAs($staf)->get('/pemilik/master-data')->assertForbidden();
        $res403Json = $this->actingAs($staf)->getJson('/pemilik/master-data')->assertForbidden();

        // 404 HTML & JSON (termasuk parameter non-numerik dan ID > 18 digit untuk proteksi PostgreSQL bigint)
        $res404Html = $this->actingAs($pemilik)->get('/halaman-audit-tidak-ada')->assertNotFound();
        $res404Produk = $this->actingAs($pemilik)->delete('/pemilik/produk/bukan-angka')->assertNotFound();
        $res404ProdukStatus = $this->actingAs($pemilik)->patch('/pemilik/produk/bukan-angka/status')->assertNotFound();
        $res404OverflowProdukStatus = $this->actingAs($pemilik)->patch('/pemilik/produk/9999999999999999999/status')->assertNotFound();
        $res404Kategori = $this->actingAs($pemilik)->patch('/pemilik/kategori/bukan-angka', ['nama' => 'X'])->assertNotFound();
        $res404Supplier = $this->actingAs($pemilik)->delete('/pemilik/supplier/bukan-angka')->assertNotFound();
        $res404Staf = $this->actingAs($pemilik)->patch('/pemilik/staf/bukan-angka/status')->assertNotFound();
        $res404StafPassword = $this->actingAs($pemilik)->patch('/pemilik/staf/bukan-angka/password', [
            'password' => 'sandiBaru123',
            'password_confirmation' => 'sandiBaru123',
        ])->assertNotFound();
        $res404OverflowStafPassword = $this->actingAs($pemilik)->patch('/pemilik/staf/9999999999999999999/password', [
            'password' => 'sandiBaru123',
            'password_confirmation' => 'sandiBaru123',
        ])->assertNotFound();
        $res404OverflowId = $this->actingAs($pemilik)->delete('/pemilik/produk/9999999999999999999')->assertNotFound();
        $res404OverflowTransaksi = $this->actingAs($pemilik)->patch('/pemilik/transaksi/9999999999999999999', ['jumlah' => 1, 'alasan' => 'Audit'])->assertNotFound();
        $res404Json = $this->actingAs($pemilik)->deleteJson('/pemilik/produk/999999')->assertNotFound();
        $res404OverflowJson = $this->actingAs($pemilik)->deleteJson('/pemilik/produk/99999999999999999999999')->assertNotFound();

        // 422 JSON (termasuk proteksi overflow INT32 PostgreSQL pada stok_minimum & stok_awal)
        $res422Json = $this->actingAs($pemilik)->postJson('/pemilik/produk', [
            'nama' => 'Produk Overflow',
            'satuan' => 'pcs',
            'stok_minimum' => 9999999999,
            'stok_awal' => 9999999999,
            'kategori_id' => $kategori->id,
            'supplier_id' => $supplier->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stok_minimum', 'stok_awal']);

        // 500 HTML & JSON saat exception menyertakan path file & query SQL
        Route::get('/_audit-error-500', function (): never {
            throw new RuntimeException('SQLSTATE[42P01]: SELECT * FROM users di '.base_path('app/Models/User.php'));
        });

        $res500Html = $this->get('/_audit-error-500')
            ->assertStatus(500)
            ->assertSee('Terjadi Gangguan pada Server');

        $res500Json = $this->getJson('/_audit-error-500')
            ->assertStatus(500)
            ->assertJson([
                'ok' => false,
                'message' => 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.',
            ]);

        foreach ([
            $res403Html->getContent(),
            $res403Json->getContent(),
            $res404Html->getContent(),
            $res404Produk->getContent(),
            $res404ProdukStatus->getContent(),
            $res404OverflowProdukStatus->getContent(),
            $res404Kategori->getContent(),
            $res404Supplier->getContent(),
            $res404Staf->getContent(),
            $res404StafPassword->getContent(),
            $res404OverflowStafPassword->getContent(),
            $res404OverflowId->getContent(),
            $res404OverflowTransaksi->getContent(),
            $res404Json->getContent(),
            $res404OverflowJson->getContent(),
            $res422Json->getContent(),
            $res500Html->getContent(),
            $res500Json->getContent(),
        ] as $body) {
            $this->assertNoSensitiveLeak((string) $body);
        }
    }

    public function test_audit_template_env_gitignore_dan_skrip_cadangan_sqlite_aman(): void
    {
        $gitignore = file_get_contents(base_path('.gitignore'));
        $this->assertIsString($gitignore);
        $this->assertStringContainsString(".env\n", str_replace("\r\n", "\n", $gitignore));
        $this->assertStringContainsString(".env.*\n", str_replace("\r\n", "\n", $gitignore));
        $this->assertStringContainsString('!.env.example', $gitignore);
        $this->assertStringContainsString('!.env.sqlite.example', $gitignore);
        $this->assertStringContainsString('/docs', $gitignore);
        $this->assertStringContainsString('/public/build', $gitignore);

        $envExample = file_get_contents(base_path('.env.example'));
        $envSqliteExample = file_get_contents(base_path('.env.sqlite.example'));
        $this->assertIsString($envExample);
        $this->assertIsString($envSqliteExample);

        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $envExample);
        $this->assertMatchesRegularExpression('/^DB_CONNECTION=pgsql$/m', $envExample);
        $this->assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $envExample);

        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $envSqliteExample);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $envSqliteExample);
        $this->assertMatchesRegularExpression('/^APP_TIMEZONE=Asia\/Jakarta$/m', $envSqliteExample);
        $this->assertMatchesRegularExpression('/^DB_CONNECTION=sqlite$/m', $envSqliteExample);
        $this->assertMatchesRegularExpression('/^SESSION_DRIVER=file$/m', $envSqliteExample);

        foreach ([$envExample, $envSqliteExample] as $template) {
            $this->assertDoesNotMatchRegularExpression('/^APP_KEY=base64:/m', $template);
            $this->assertStringNotContainsString('eyJhbGci', $template);
            $this->assertStringNotContainsString('sbp_', $template);
            $this->assertDoesNotMatchRegularExpression('/(db|postgres)\.[a-z0-9]{16,32}\b/i', $template);
        }

        $demoScriptPath = base_path('scripts/demo-sqlite.ps1');
        $this->assertFileExists($demoScriptPath);
        $demoScript = file_get_contents($demoScriptPath);
        $this->assertIsString($demoScript);
        $this->assertStringContainsString('demo-lokal.sqlite', $demoScript);
        $this->assertStringContainsString('OkcekDemoSeeder', $demoScript);
        $this->assertStringContainsString("APP_DEBUG = 'false'", $demoScript);
        $this->assertStringContainsString("DB_URL = 'null'", $demoScript);
        $this->assertStringContainsString('--no-reload', $demoScript);
    }

    private function assertNoSensitiveLeak(string $body): void
    {
        $forbiddenTokens = [
            'Stack trace',
            'RuntimeException',
            'QueryException',
            'PDOException',
            'AccessDeniedHttpException',
            'NotFoundHttpException',
            'SQLSTATE',
            'SELECT *',
            'Illuminate\\',
            'vendor/',
            'vendor\\',
            base_path(),
        ];

        foreach ($forbiddenTokens as $token) {
            $this->assertStringNotContainsString($token, $body);
        }
    }
}
