<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Rute operasional bersama Pemilik Toko & Staf Gudang (placeholder Hari 2 -> penuh Hari 3)
    Route::middleware('role:pemilik,staf')->group(function () {
        Route::view('/stok', 'stok.index', ['activeMenu' => 'stok'])->name('stok.index');
        Route::view('/riwayat', 'riwayat.index', ['activeMenu' => 'riwayat'])->name('riwayat.index');
    });

    // Rute khusus Pemilik Toko (HTTP 403 untuk Staf Gudang)
    Route::prefix('pemilik')->name('pemilik.')->middleware('role:pemilik')->group(function () {
        Route::view('/dasbor', 'pemilik.dasbor', ['activeMenu' => 'dasbor'])->name('dasbor');
        Route::view('/daftar-belanja', 'pemilik.daftar-belanja', ['activeMenu' => 'belanja'])->name('daftar-belanja');
    });
});

// === PREVIEW FRONTEND SEMENTARA ===
if (app()->environment('local')) {
    Route::view('/preview/pemilik', 'preview-shell', [
        'navRole' => 'pemilik',
        'activeMenu' => 'dasbor',
        'pageTitle' => 'Pratinjau Layout Pemilik Toko',
        'previewSuccess' => 'Transaksi barang masuk untuk Materai 10.000 (+20 lembar) berhasil disimpan.',
    ]);

    Route::view('/preview/staf', 'preview-shell', [
        'navRole' => 'staf',
        'activeMenu' => 'stok',
        'pageTitle' => 'Pratinjau Layout Staf Gudang',
        'previewError' => 'Stok tidak mencukupi. Saldo Materai 10.000 saat ini hanya 6 lembar.',
    ]);
}
