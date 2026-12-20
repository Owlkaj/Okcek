<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Pemilik\DaftarBelanjaController;
use App\Http\Controllers\Pemilik\DasborController;
use App\Http\Controllers\Pemilik\KategoriController;
use App\Http\Controllers\Pemilik\MasterDataController;
use App\Http\Controllers\Pemilik\ProdukController;
use App\Http\Controllers\Pemilik\StafController;
use App\Http\Controllers\Pemilik\SupplierController;
use App\Http\Controllers\Pemilik\TransaksiController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\TransaksiStokController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Rute operasional bersama Pemilik Toko & Staf Gudang (FR-04, FR-05, FR-06)
    Route::middleware('role:pemilik,staf')->group(function () {
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::post('/transaksi-stok', [TransaksiStokController::class, 'store'])->name('transaksi-stok.store');
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    });

    // Rute khusus Pemilik Toko (HTTP 403 untuk Staf Gudang)
    Route::prefix('pemilik')->name('pemilik.')->middleware('role:pemilik')->group(function () {
        Route::get('/dasbor', [DasborController::class, 'index'])->name('dasbor');
        Route::get('/daftar-belanja', [DaftarBelanjaController::class, 'index'])->name('daftar-belanja');

        // Master Data Produk, Kategori & Pemasok (FR-02, FR-03)
        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data');
        Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
        Route::patch('/produk/{produk}', [ProdukController::class, 'update'])
            ->where('produk', '[0-9]{1,18}')
            ->name('produk.update');
        Route::patch('/produk/{produk}/status', [ProdukController::class, 'toggleStatus'])
            ->where('produk', '[0-9]{1,18}')
            ->name('produk.toggle-status');
        Route::delete('/produk/{produk}', [ProdukController::class, 'destroy'])
            ->where('produk', '[0-9]{1,18}')
            ->name('produk.destroy');

        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::patch('/kategori/{kategori}', [KategoriController::class, 'update'])
            ->where('kategori', '[0-9]{1,18}')
            ->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])
            ->where('kategori', '[0-9]{1,18}')
            ->name('kategori.destroy');

        Route::post('/supplier', [SupplierController::class, 'store'])->name('supplier.store');
        Route::patch('/supplier/{supplier}', [SupplierController::class, 'update'])
            ->where('supplier', '[0-9]{1,18}')
            ->name('supplier.update');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
            ->where('supplier', '[0-9]{1,18}')
            ->name('supplier.destroy');

        // Koreksi & Hapus Transaksi Stok Lama + Audit Log (FR-11)
        Route::patch('/transaksi/{transaksi}', [TransaksiController::class, 'update'])
            ->where('transaksi', '[0-9]{1,18}')
            ->name('transaksi.update');
        Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])
            ->where('transaksi', '[0-9]{1,18}')
            ->name('transaksi.destroy');

        // Kelola Akun Staf Gudang (FR-10)
        Route::get('/staf', [StafController::class, 'index'])->name('staf.index');
        Route::post('/staf', [StafController::class, 'store'])->name('staf.store');
        Route::patch('/staf/{user}/status', [StafController::class, 'toggleStatus'])
            ->where('user', '[0-9]{1,18}')
            ->name('staf.toggle-status');
        Route::patch('/staf/{user}/password', [StafController::class, 'updatePassword'])
            ->where('user', '[0-9]{1,18}')
            ->name('staf.update-password');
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
