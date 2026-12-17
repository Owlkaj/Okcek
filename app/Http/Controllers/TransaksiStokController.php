<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Requests\StoreTransaksiStokRequest;
use App\Models\TransaksiStok;
use App\Services\StokTransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransaksiStokController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Mencatat transaksi barang masuk atau keluar secara atomik (FR-04, FR-05).
     */
    public function store(
        StoreTransaksiStokRequest $request,
        StokTransaksiService $stokTransaksiService
    ): JsonResponse|RedirectResponse {
        Gate::authorize('create', TransaksiStok::class);

        $validated = $request->validated();

        $result = $stokTransaksiService->catatTransaksi(
            produkId: (int) $validated['produk_id'],
            userId: (int) $request->user()->id,
            tipe: (string) $validated['tipe'],
            jumlah: (int) $validated['jumlah'],
            tanggal: isset($validated['tanggal']) ? (string) $validated['tanggal'] : null,
            catatan: isset($validated['catatan']) ? (string) $validated['catatan'] : null,
        );

        $labelTipe = $result['tipe'] === TransaksiStok::TIPE_MASUK ? 'masuk' : 'keluar';

        return $this->respondSuccess(
            $request,
            'stok.index',
            "Transaksi barang {$labelTipe} berhasil dicatat.",
            $result,
            201,
            [],
            ['saved_product_id' => $result['produk_id']]
        );
    }
}
