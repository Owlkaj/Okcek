<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreProdukRequest;
use App\Http\Requests\Pemilik\UpdateProdukRequest;
use App\Models\Produk;
use App\Models\TransaksiStok;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProdukController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Menyimpan produk baru (FR-02) dan mencatat transaksi awal bila stok_awal > 0 (T13).
     */
    public function store(StoreProdukRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Produk::class);

        $validated = $request->validated();
        $stokAwal = (int) ($validated['stok_awal'] ?? 0);
        $userId = $request->user()->id;
        $tokoId = (int) $request->user()->toko_id;

        $produk = DB::transaction(function () use ($validated, $stokAwal, $userId, $tokoId): Produk {
            $produk = Produk::query()->create([
                'toko_id' => $tokoId,
                'nama' => $validated['nama'],
                'satuan' => $validated['satuan'],
                'stok_saat_ini' => $stokAwal,
                'stok_minimum' => (int) $validated['stok_minimum'],
                'kategori_id' => (int) $validated['kategori_id'],
                'supplier_id' => (int) $validated['supplier_id'],
            ]);

            if ($stokAwal > 0) {
                TransaksiStok::query()->create([
                    'toko_id' => $tokoId,
                    'produk_id' => $produk->id,
                    'user_id' => $userId,
                    'tipe' => TransaksiStok::TIPE_MASUK,
                    'jumlah' => $stokAwal,
                    'tanggal' => now('Asia/Jakarta')->toDateString(),
                    'catatan' => 'Stok awal produk',
                ]);
            }

            return $produk->load(['kategori:id,nama', 'supplier:id,nama']);
        });

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Produk \"{$produk->nama}\" berhasil ditambahkan.",
            $produk,
            201,
            ['tab' => 'produk'],
            ['saved_row_id' => $produk->id]
        );
    }

    /**
     * Memperbarui metadata produk tanpa mengubah saldo stok secara langsung (FR-02).
     */
    public function update(UpdateProdukRequest $request, Produk $produk): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $produk);

        $validated = $request->validated();

        $produk->update([
            'nama' => $validated['nama'],
            'satuan' => $validated['satuan'],
            'stok_minimum' => (int) $validated['stok_minimum'],
            'kategori_id' => (int) $validated['kategori_id'],
            'supplier_id' => (int) $validated['supplier_id'],
        ]);

        $produk->load(['kategori:id,nama', 'supplier:id,nama']);

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Data produk \"{$produk->nama}\" berhasil diperbarui.",
            $produk,
            200,
            ['tab' => 'produk'],
            ['saved_row_id' => $produk->id]
        );
    }

    /**
     * Menghapus produk apabila belum memiliki riwayat transaksi maupun log audit.
     */
    public function destroy(Request $request, Produk $produk): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $produk);

        $blockedMessage = "Produk \"{$produk->nama}\" sudah memiliki histori transaksi sehingga tidak dapat dihapus.";

        if ($produk->transaksiStok()->exists() || $produk->logTransaksi()->exists()) {
            return $this->respondBusinessError(
                $request,
                'pemilik.master-data',
                $blockedMessage,
                ['produk' => [$blockedMessage]],
                422,
                ['tab' => 'produk']
            );
        }

        try {
            $namaProduk = $produk->nama;
            $produk->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                return $this->respondBusinessError(
                    $request,
                    'pemilik.master-data',
                    $blockedMessage,
                    ['produk' => [$blockedMessage]],
                    422,
                    ['tab' => 'produk']
                );
            }

            throw $exception;
        }

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Produk \"{$namaProduk}\" berhasil dihapus.",
            null,
            200,
            ['tab' => 'produk']
        );
    }
}
