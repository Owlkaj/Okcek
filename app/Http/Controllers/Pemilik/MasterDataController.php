<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    private const LIKE_NAMA_CLAUSE = "LOWER(nama) LIKE ? ESCAPE '\\'";

    private const LIKE_KONTAK_CLAUSE = "LOWER(COALESCE(kontak, '')) LIKE ? ESCAPE '\\'";

    /**
     * Menampilkan halaman atau payload JSON Master Data Toko (produk, kategori, pemasok).
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Produk::class);

        $tab = in_array($request->query('tab'), ['produk', 'kategori', 'pemasok'], true)
            ? (string) $request->query('tab')
            : 'produk';

        $rawQuery = $request->query('q', '');
        $q = is_string($rawQuery) ? trim($rawQuery) : '';
        $searchPattern = $q !== '' ? '%'.$this->escapeLikePattern(mb_strtolower($q)).'%' : null;

        $counts = [
            'produk' => Produk::query()->count(),
            'kategori' => Kategori::query()->count(),
            'supplier' => Supplier::query()->count(),
        ];

        $produkList = Produk::query()
            ->with(['kategori:id,nama', 'supplier:id,nama'])
            ->withCount(['transaksiStok', 'logTransaksi'])
            ->when($searchPattern !== null, function ($query) use ($searchPattern): void {
                $query->where(function ($subQuery) use ($searchPattern): void {
                    $subQuery->whereRaw(self::LIKE_NAMA_CLAUSE, [$searchPattern])
                        ->orWhereHas('kategori', fn ($rel) => $rel->whereRaw(self::LIKE_NAMA_CLAUSE, [$searchPattern]))
                        ->orWhereHas('supplier', fn ($rel) => $rel->whereRaw(self::LIKE_NAMA_CLAUSE, [$searchPattern]));
                });
            })
            ->orderBy('nama')
            ->get()
            ->map(function (Produk $produk): Produk {
                $produk->setAttribute('is_di_bawah_minimum', $produk->isDiBawahMinimum());
                $produk->setAttribute(
                    'bisa_dihapus',
                    ($produk->transaksi_stok_count + $produk->log_transaksi_count) === 0
                );

                return $produk;
            });

        $kategoriList = Kategori::query()
            ->withCount('produk')
            ->when($searchPattern !== null, fn ($query) => $query->whereRaw(self::LIKE_NAMA_CLAUSE, [$searchPattern]))
            ->orderBy('nama')
            ->get();

        $supplierList = Supplier::query()
            ->withCount('produk')
            ->when($searchPattern !== null, function ($query) use ($searchPattern): void {
                $query->where(function ($subQuery) use ($searchPattern): void {
                    $subQuery->whereRaw(self::LIKE_NAMA_CLAUSE, [$searchPattern])
                        ->orWhereRaw(self::LIKE_KONTAK_CLAUSE, [$searchPattern]);
                });
            })
            ->orderBy('nama')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Data master toko berhasil dimuat.',
                'data' => [
                    'tab' => $tab,
                    'q' => $q,
                    'counts' => $counts,
                    'produkList' => $produkList->map(fn (Produk $produk): array => [
                        'id' => $produk->id,
                        'nama' => $produk->nama,
                        'satuan' => $produk->satuan,
                        'stok_saat_ini' => $produk->stok_saat_ini,
                        'stok_minimum' => $produk->stok_minimum,
                        'is_di_bawah_minimum' => (bool) $produk->getAttribute('is_di_bawah_minimum'),
                        'kategori' => $produk->kategori ? [
                            'id' => $produk->kategori->id,
                            'nama' => $produk->kategori->nama,
                        ] : null,
                        'supplier' => $produk->supplier ? [
                            'id' => $produk->supplier->id,
                            'nama' => $produk->supplier->nama,
                        ] : null,
                        'bisa_dihapus' => (bool) $produk->getAttribute('bisa_dihapus'),
                    ])->values(),
                    'kategoriList' => $kategoriList->map(fn (Kategori $kategori): array => [
                        'id' => $kategori->id,
                        'nama' => $kategori->nama,
                        'produk_count' => $kategori->produk_count,
                    ])->values(),
                    'supplierList' => $supplierList->map(fn (Supplier $supplier): array => [
                        'id' => $supplier->id,
                        'nama' => $supplier->nama,
                        'kontak' => $supplier->kontak,
                        'produk_count' => $supplier->produk_count,
                    ])->values(),
                ],
            ]);
        }

        return view('pemilik.master-data', [
            'activeMenu' => 'master',
            'tab' => $tab,
            'q' => $q,
            'counts' => $counts,
            'produkList' => $produkList,
            'kategoriList' => $kategoriList,
            'supplierList' => $supplierList,
            'allKategori' => Kategori::query()->orderBy('nama')->get(['id', 'nama']),
            'allSupplier' => Supplier::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Mengamankan karakter wildcard LIKE (\, %, _) agar diperlakukan sebagai karakter literal.
     */
    private function escapeLikePattern(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]);
    }
}
