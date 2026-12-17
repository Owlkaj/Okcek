<?php

namespace App\Http\Controllers\Pemilik;

use App\Exceptions\SaldoStokNegatifException;
use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\DeleteTransaksiRequest;
use App\Http\Requests\Pemilik\UpdateTransaksiRequest;
use App\Models\TransaksiStok;
use App\Services\StokTransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransaksiController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Mengoreksi jumlah/catatan transaksi lama dan mencatat jejak audit (FR-11).
     */
    public function update(
        UpdateTransaksiRequest $request,
        TransaksiStok $transaksi,
        StokTransaksiService $stokTransaksiService
    ): JsonResponse|RedirectResponse {
        Gate::authorize('update', $transaksi);

        $validated = $request->validated();

        try {
            $result = $stokTransaksiService->koreksiTransaksi(
                transaksi: $transaksi,
                userId: (int) $request->user()->id,
                jumlahBaru: (int) $validated['jumlah'],
                catatanBaru: isset($validated['catatan']) ? (string) $validated['catatan'] : null,
                alasan: (string) $validated['alasan'],
            );
        } catch (SaldoStokNegatifException $exception) {
            return $this->respondBusinessError(
                $request,
                'riwayat.index',
                $exception->getMessage(),
                ['jumlah' => [$exception->getMessage()]],
                422,
                ['produk_id' => (int) $transaksi->produk_id]
            );
        }

        return $this->respondSuccess(
            $request,
            'riwayat.index',
            'Transaksi stok berhasil dikoreksi dan dicatat ke log audit.',
            $result,
            200,
            ['produk_id' => $result['produk_id']],
            ['saved_row_id' => $result['transaksi_id']]
        );
    }

    /**
     * Menghapus transaksi lama, menghitung ulang saldo stok, dan mencatat log audit (FR-11).
     */
    public function destroy(
        DeleteTransaksiRequest $request,
        TransaksiStok $transaksi,
        StokTransaksiService $stokTransaksiService
    ): JsonResponse|RedirectResponse {
        Gate::authorize('delete', $transaksi);

        $validated = $request->validated();

        try {
            $result = $stokTransaksiService->hapusTransaksi(
                transaksi: $transaksi,
                userId: (int) $request->user()->id,
                alasan: (string) $validated['alasan'],
            );
        } catch (SaldoStokNegatifException $exception) {
            return $this->respondBusinessError(
                $request,
                'riwayat.index',
                $exception->getMessage(),
                ['transaksi' => [$exception->getMessage()]],
                422,
                ['produk_id' => (int) $transaksi->produk_id]
            );
        }

        return $this->respondSuccess(
            $request,
            'riwayat.index',
            'Transaksi stok berhasil dihapus dan dicatat ke log audit.',
            $result,
            200,
            ['produk_id' => $result['produk_id']]
        );
    }
}
