<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\EscapesLikePattern;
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
    use EscapesLikePattern;

    /**
     * Menampilkan halaman atau payload JSON Master Data Toko (produk, kategori, pemasok).
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Produk::class);

        $tokoId = (int) $request->user()->toko_id;

        $tab = in_array($request->query('tab'), ['produk', 'kategori', 'pemasok'], true)
            ? (string) $request->query('tab')
            : 'produk';

        $status = in_array($request->query('status'), ['aktif', 'arsip', 'semua'], true)
            ? (string) $request->query('status')
            : 'aktif';

        $q = $this->normalizeSearchQuery($request->query('q', ''), 100);
        $searchPattern = $this->buildLikePattern($q);
        $likeNamaClause = $this->likeClause();
        $likeKontakClause = $this->likeClause("COALESCE(kontak, '')");

        $produkList = Produk::query()
            ->untukToko($tokoId)
            ->when($status === 'aktif', fn ($query) => $query->aktif())
            ->when($status === 'arsip', fn ($query) => $query->arsip())
            ->with(['kategori:id,nama', 'supplier:id,nama'])
            ->withCount([
                'transaksiStok' => fn ($query) => $query->untukToko($tokoId),
                'logTransaksi' => fn ($query) => $query->untukToko($tokoId),
            ])
            ->when($searchPattern !== null, function ($query) use ($searchPattern, $likeNamaClause, $tokoId): void {
                $query->where(function ($subQuery) use ($searchPattern, $likeNamaClause, $tokoId): void {
                    $subQuery->whereRaw($likeNamaClause, [$searchPattern])
                        ->orWhereHas('kategori', fn ($rel) => $rel->untukToko($tokoId)->whereRaw($likeNamaClause, [$searchPattern]))
                        ->orWhereHas('supplier', fn ($rel) => $rel->untukToko($tokoId)->whereRaw($likeNamaClause, [$searchPattern]));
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
            ->untukToko($tokoId)
            ->withCount(['produk' => fn ($query) => $query->untukToko($tokoId)])
            ->when($searchPattern !== null, fn ($query) => $query->whereRaw($likeNamaClause, [$searchPattern]))
            ->orderBy('nama')
            ->get();

        $supplierList = Supplier::query()
            ->untukToko($tokoId)
            ->withCount(['produk' => fn ($query) => $query->untukToko($tokoId)])
            ->when($searchPattern !== null, function ($query) use ($searchPattern, $likeNamaClause, $likeKontakClause): void {
                $query->where(function ($subQuery) use ($searchPattern, $likeNamaClause, $likeKontakClause): void {
                    $subQuery->whereRaw($likeNamaClause, [$searchPattern])
                        ->orWhereRaw($likeKontakClause, [$searchPattern]);
                });
            })
            ->orderBy('nama')
            ->get();

        $jumlahProdukAktif = ($searchPattern === null && $status === 'aktif')
            ? $produkList->count()
            : Produk::query()->untukToko($tokoId)->aktif()->count();

        $jumlahProdukArsip = ($searchPattern === null && $status === 'arsip')
            ? $produkList->count()
            : Produk::query()->untukToko($tokoId)->arsip()->count();

        $counts = [
            'produk' => $jumlahProdukAktif,
            'produk_arsip' => $jumlahProdukArsip,
            'kategori' => $searchPattern === null
                ? $kategoriList->count()
                : Kategori::query()->untukToko($tokoId)->count(),
            'supplier' => $searchPattern === null
                ? $supplierList->count()
                : Supplier::query()->untukToko($tokoId)->count(),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Data master toko berhasil dimuat.',
                'data' => [
                    'tab' => $tab,
                    'status' => $status,
                    'q' => $q,
                    'counts' => $counts,
                    'produkList' => $produkList->map(fn (Produk $produk): array => [
                        'id' => $produk->id,
                        'nama' => $produk->nama,
                        'satuan' => $produk->satuan,
                        'stok_saat_ini' => $produk->stok_saat_ini,
                        'stok_minimum' => $produk->stok_minimum,
                        'is_active' => (bool) $produk->is_active,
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
            'status' => $status,
            'q' => $q,
            'counts' => $counts,
            'produkList' => $produkList,
            'kategoriList' => $kategoriList,
            'supplierList' => $supplierList,
            'allKategori' => $searchPattern === null
                ? $kategoriList
                : Kategori::query()->untukToko($tokoId)->orderBy('nama')->get(['id', 'nama']),
            'allSupplier' => $searchPattern === null
                ? $supplierList
                : Supplier::query()->untukToko($tokoId)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}
