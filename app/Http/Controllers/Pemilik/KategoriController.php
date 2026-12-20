<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreKategoriRequest;
use App\Http\Requests\Pemilik\UpdateKategoriRequest;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KategoriController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Menyimpan kategori baru (FR-03).
     */
    public function store(StoreKategoriRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Kategori::class);

        $kategori = Kategori::query()->create([
            'toko_id' => (int) $request->user()->toko_id,
            'nama' => (string) $request->validated('nama'),
        ]);

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Kategori \"{$kategori->nama}\" berhasil ditambahkan.",
            $kategori,
            201,
            ['tab' => 'kategori'],
            ['saved_row_id' => $kategori->id]
        );
    }

    /**
     * Memperbarui nama kategori (FR-03).
     */
    public function update(UpdateKategoriRequest $request, Kategori $kategori): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $kategori);

        $kategori->update($request->validated());

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Kategori \"{$kategori->nama}\" berhasil diperbarui.",
            $kategori,
            200,
            ['tab' => 'kategori'],
            ['saved_row_id' => $kategori->id]
        );
    }

    /**
     * Menghapus kategori bila belum dipakai produk mana pun (FR-03, T9).
     */
    public function destroy(Request $request, Kategori $kategori): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $kategori);

        $count = $kategori->produk()->count();

        if ($count > 0) {
            $message = $this->blockedDeleteMessage($kategori->nama, $count);

            return $this->respondBusinessError(
                $request,
                'pemilik.master-data',
                $message,
                ['kategori' => [$message]],
                422,
                ['tab' => 'kategori']
            );
        }

        try {
            $namaKategori = $kategori->nama;
            $kategori->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                $latestCount = max(1, $kategori->produk()->count());
                $message = $this->blockedDeleteMessage($kategori->nama, $latestCount);

                return $this->respondBusinessError(
                    $request,
                    'pemilik.master-data',
                    $message,
                    ['kategori' => [$message]],
                    422,
                    ['tab' => 'kategori']
                );
            }

            throw $exception;
        }

        return $this->respondSuccess(
            $request,
            'pemilik.master-data',
            "Kategori \"{$namaKategori}\" berhasil dihapus.",
            null,
            200,
            ['tab' => 'kategori']
        );
    }

    private function blockedDeleteMessage(string $nama, int $count): string
    {
        return "Kategori \"{$nama}\" masih dipakai oleh {$count} produk. Pindahkan atau hapus produk terkait sebelum menghapus kategori ini.";
    }
}
