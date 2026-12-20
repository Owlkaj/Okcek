<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikePattern;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StokController extends Controller
{
    use EscapesLikePattern;

    /**
     * Menampilkan daftar produk dan stok terkini milik toko pengguna (FR-04/FR-05).
     */
    public function index(Request $request): View|JsonResponse
    {
        $tokoId = (int) $request->user()->toko_id;

        $kategoriList = Kategori::query()
            ->untukToko($tokoId)
            ->withCount(['produk' => fn ($query) => $query->untukToko($tokoId)->aktif()])
            ->orderBy('nama')
            ->get();

        ['q' => $q, 'kategoriId' => $kategoriId] = $this->resolveFilters(
            $request,
            $kategoriList->pluck('id')->all(),
            $tokoId
        );
        $searchPattern = $this->buildLikePattern($q);

        $produkList = Produk::query()
            ->untukToko($tokoId)
            ->aktif()
            ->with(['kategori:id,nama', 'supplier:id,nama'])
            ->when($kategoriId !== null, fn ($query) => $query->where('kategori_id', $kategoriId))
            ->when($searchPattern !== null, fn ($query) => $query->whereRaw($this->likeClause(), [$searchPattern]))
            ->orderBy('nama')
            ->get();

        $totalProduk = ($kategoriId === null && $searchPattern === null)
            ? $produkList->count()
            : Produk::query()->untukToko($tokoId)->aktif()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Daftar produk dan stok berhasil dimuat.',
                'data' => [
                    'q' => $q,
                    'kategori_id' => $kategoriId,
                    'total_produk' => $totalProduk,
                    'kategoriList' => $kategoriList->map(fn (Kategori $kategori): array => [
                        'id' => (int) $kategori->id,
                        'nama' => $kategori->nama,
                        'jumlah_produk' => (int) $kategori->produk_count,
                    ])->values(),
                    'produkList' => $produkList->map(fn (Produk $produk): array => [
                        'id' => (int) $produk->id,
                        'nama' => $produk->nama,
                        'satuan' => $produk->satuan,
                        'stok_saat_ini' => (int) $produk->stok_saat_ini,
                        'stok_minimum' => (int) $produk->stok_minimum,
                        'kategori' => $produk->kategori ? [
                            'id' => (int) $produk->kategori->id,
                            'nama' => $produk->kategori->nama,
                        ] : null,
                        'supplier' => $produk->supplier ? [
                            'id' => (int) $produk->supplier->id,
                            'nama' => $produk->supplier->nama,
                        ] : null,
                    ])->values(),
                ],
            ]);
        }

        return view('stok.index', [
            'activeMenu' => 'stok',
            'kategoriList' => $kategoriList,
            'produkList' => $produkList,
            'totalProduk' => $totalProduk,
            'q' => $q,
            'kategoriId' => $kategoriId,
        ]);
    }

    /**
     * Memvalidasi atau menormalisasi filter pencarian dan kategori pada GET /stok.
     *
     * @param  list<int|string>  $validKategoriIds
     * @return array{q: string, kategoriId: ?int}
     */
    private function resolveFilters(Request $request, array $validKategoriIds, int $tokoId): array
    {
        $rawQuery = $request->query('q');
        $rawKategoriId = $request->query('kategori_id');

        if ($request->expectsJson()) {
            $validated = Validator::make(
                [
                    'q' => $rawQuery === '' ? null : $rawQuery,
                    'kategori_id' => $rawKategoriId === '' ? null : $rawKategoriId,
                ],
                [
                    'q' => ['nullable', 'string', 'max:100'],
                    'kategori_id' => [
                        'nullable',
                        'integer',
                        'min:1',
                        Rule::exists('kategori', 'id')->where(fn ($query) => $query->where('toko_id', $tokoId)),
                    ],
                ],
                [
                    'q.string' => 'Kata kunci pencarian harus berupa teks.',
                    'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
                    'kategori_id.integer' => 'Kategori yang dipilih tidak valid.',
                    'kategori_id.min' => 'Kategori yang dipilih tidak valid.',
                    'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan pada toko Anda.',
                ]
            )->validate();

            return [
                'q' => isset($validated['q']) ? trim((string) $validated['q']) : '',
                'kategoriId' => isset($validated['kategori_id']) ? (int) $validated['kategori_id'] : null,
            ];
        }

        $q = $this->normalizeSearchQuery($rawQuery, 100);
        $kategoriId = null;

        if (is_scalar($rawKategoriId) && ! is_bool($rawKategoriId)) {
            $candidate = trim((string) $rawKategoriId);

            if ($candidate !== '' && ctype_digit($candidate)) {
                $parsedId = (int) $candidate;
                $normalizedIds = array_map('intval', $validKategoriIds);

                if ($parsedId > 0 && in_array($parsedId, $normalizedIds, true)) {
                    $kategoriId = $parsedId;
                }
            }
        }

        return [
            'q' => $q,
            'kategoriId' => $kategoriId,
        ];
    }
}
