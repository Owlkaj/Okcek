<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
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
