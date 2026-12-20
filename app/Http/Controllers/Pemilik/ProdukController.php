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
                'is_active' => true,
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
     * Mengarsipkan atau memulihkan produk tanpa menghapus histori transaksi.
     */
    public function toggleStatus(Request $request, Produk $produk): JsonResponse|RedirectResponse
    {
        Gate::authorize('toggleStatus', $produk);

        $rawStatus = $request->input('status', 'aktif');
        $returnStatus = in_array($rawStatus, ['aktif', 'arsip', 'semua'], true) ? $rawStatus : 'aktif';

        if (! $produk->isActive()) {
            $normalizedNama = mb_strtolower(trim($produk->nama));

            $duplikatAktif = Produk::query()
                ->untukToko((int) $produk->toko_id)
                ->aktif()
                ->whereRaw('LOWER(TRIM(nama)) = ?', [$normalizedNama])
                ->whereKeyNot($produk->id)
                ->exists();

            if ($duplikatAktif) {
                $blockedMessage = "Produk \"{$produk->nama}\" tidak dapat dipulihkan karena sudah ada produk aktif lain dengan nama yang sama. Ubah nama salah satu produk terlebih dahulu.";

                return $this->respondBusinessError(
                    $request,
                    'pemilik.master-data',
                    $blockedMessage,
                    ['produk' => [$blockedMessage]],
                    422,
                    ['tab' => 'produk', 'status' => $returnStatus]
                );
            }
        }

        $produk->is_active = ! $produk->is_active;
        $produk->save();

        $message = $produk->is_active
            ? "Produk \"{$produk->nama}\" berhasil dipulihkan ke daftar produk aktif."
            : "Produk \"{$produk->nama}\" berhasil diarsipkan dan disembunyikan dari daftar aktif.";

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            $message,
            [
                'id' => (int) $produk->id,
                'nama' => $produk->nama,
                'is_active' => (bool) $produk->is_active,
                'toko_id' => (int) $produk->toko_id,
            ],
            200,
            ['tab' => 'produk', 'status' => $returnStatus],
            ['saved_row_id' => $produk->id]
        );
    }

    /**
     * Menghapus produk apabila belum memiliki riwayat transaksi maupun log audit.
     */
    public function destroy(Request $request, Produk $produk): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $produk);

        $blockedMessage = "Produk \"{$produk->nama}\" sudah memiliki histori transaksi sehingga tidak dapat dihapus. Gunakan fitur Arsipkan untuk menyembunyikannya dari daftar aktif.";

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
