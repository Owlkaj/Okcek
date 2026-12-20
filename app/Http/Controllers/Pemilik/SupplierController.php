<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreSupplierRequest;
use App\Http\Requests\Pemilik\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Menyimpan pemasok baru (FR-03).
     */
    public function store(StoreSupplierRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Supplier::class);

        $validated = $request->validated();

        $supplier = Supplier::query()->create([
            'toko_id' => (int) $request->user()->toko_id,
            'nama' => $validated['nama'],
            'kontak' => ($validated['kontak'] ?? '') !== '' ? $validated['kontak'] : null,
        ]);

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Pemasok \"{$supplier->nama}\" berhasil ditambahkan.",
            $supplier,
            201,
            ['tab' => 'pemasok'],
            ['saved_row_id' => $supplier->id]
        );
    }

    /**
     * Memperbarui data pemasok (FR-03).
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $supplier);

        $validated = $request->validated();

        $supplier->update([
            'nama' => $validated['nama'],
            'kontak' => ($validated['kontak'] ?? '') !== '' ? $validated['kontak'] : null,
        ]);

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Data pemasok \"{$supplier->nama}\" berhasil diperbarui.",
            $supplier,
            200,
            ['tab' => 'pemasok'],
            ['saved_row_id' => $supplier->id]
        );
    }

    /**
     * Menghapus pemasok bila belum memasok produk mana pun (FR-03, T9).
     */
    public function destroy(Request $request, Supplier $supplier): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $supplier);

        $count = $supplier->produk()->count();

        if ($count > 0) {
            $message = $this->blockedDeleteMessage($supplier->nama, $count);

            return $this->respondBusinessError(
                $request,
                'pemilik.master-data',
                $message,
                ['supplier' => [$message]],
                422,
                ['tab' => 'pemasok']
            );
        }

        try {
            $namaSupplier = $supplier->nama;
            $supplier->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                $latestCount = max(1, $supplier->produk()->count());
                $message = $this->blockedDeleteMessage($supplier->nama, $latestCount);

                return $this->respondBusinessError(
                    $request,
                    'pemilik.master-data',
                    $message,
                    ['supplier' => [$message]],
                    422,
                    ['tab' => 'pemasok']
                );
            }

            throw $exception;
        }

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Pemasok \"{$namaSupplier}\" berhasil dihapus.",
            null,
            200,
            ['tab' => 'pemasok']
        );
    }

    private function blockedDeleteMessage(string $nama, int $count): string
    {
        return "Pemasok \"{$nama}\" masih dipakai oleh {$count} produk. Pindahkan atau hapus produk terkait sebelum menghapus pemasok ini.";
    }
}
