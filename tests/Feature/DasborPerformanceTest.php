<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OkcekDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DasborPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasbor_pemilik_memakai_query_tereduksi_dan_tidak_bisa_di_cache_publik(): void
    {
        $this->seed(OkcekDemoSeeder::class);

        $pemilik = User::query()->where('email', 'pemilik.demo@okcek.local')->firstOrFail();

        // HTML: 6 query (5 analitik + 1 nama toko via view composer), tanpa N+1.
        DB::flushQueryLog();
        DB::enableQueryLog();

        $responsHtml = $this->actingAs($pemilik)->get('/pemilik/dasbor');

        $queryHtml = DB::getQueryLog();
        DB::disableQueryLog();

        $responsHtml->assertOk()->assertViewIs('pemilik.dasbor');
        $this->assertLessThanOrEqual(6, count($queryHtml), 'Dasbor HTML tidak boleh menjalankan lebih dari 6 query.');
        $this->assertStringContainsString('no-cache, private', (string) $responsHtml->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $responsHtml->headers->get('Cache-Control'));

        // JSON: 5 query analitik (tanpa render view dan tanpa query toko).
        DB::flushQueryLog();
        DB::enableQueryLog();

        $responsJson = $this->actingAs($pemilik)->getJson('/pemilik/dasbor');

        $queryJson = DB::getQueryLog();
        DB::disableQueryLog();

        $responsJson->assertOk()->assertJsonPath('ok', true);
        $this->assertLessThanOrEqual(5, count($queryJson), 'Dasbor JSON tidak boleh menjalankan lebih dari 5 query.');
        $this->assertStringContainsString('no-cache, private', (string) $responsJson->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $responsJson->headers->get('Cache-Control'));
    }
}
