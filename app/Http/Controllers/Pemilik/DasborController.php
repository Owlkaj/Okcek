<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\EscapesLikePattern;
use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Services\PrediksiStokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DasborController extends Controller
{
    use EscapesLikePattern;

    /**
     * Menampilkan ringkasan KPI, sorotan utama, grafik keluar 30 hari, ringkasan belanja, dan prediksi stok (FR-07, FR-08).
     */
    public function index(Request $request, PrediksiStokService $prediksiStokService): View|JsonResponse
    {
        Gate::authorize('viewAny', Produk::class);

        $q = $this->resolveSearch($request);
        $dasborData = $prediksiStokService->dasborData((int) $request->user()->toko_id);
        $produkOptions = $dasborData['produkOptions'];

        $prediksiList = $dasborData['prediksiList'];
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $prediksiList = array_values(array_filter(
                $prediksiList,
                function (array $item) use ($needle): bool {
                    $namaProduk = mb_strtolower((string) ($item['nama'] ?? ''));
                    $namaSupplier = mb_strtolower((string) ($item['supplier']['nama'] ?? ''));
                    $namaKategori = mb_strtolower((string) ($item['kategori']['nama'] ?? ''));

                    return str_contains($namaProduk, $needle)
                        || str_contains($namaSupplier, $needle)
                        || str_contains($namaKategori, $needle);
                }
            ));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Data dasbor pemilik berhasil dimuat.',
                'data' => [
                    'q' => $q,
                    'kpi' => $dasborData['kpi'],
                    'sorotanUtama' => $dasborData['sorotanUtama'],
                    'grafikKeluar30Hari' => $dasborData['grafikKeluar30Hari'],
                    'ringkasanBelanja' => $dasborData['ringkasanBelanja'],
                    'prediksiList' => $prediksiList,
                    'produkOptions' => $produkOptions,
                ],
            ]);
        }

        return view('pemilik.dasbor', [
            'activeMenu' => 'dasbor',
            'q' => $q,
            'kpi' => $dasborData['kpi'],
            'sorotanUtama' => $dasborData['sorotanUtama'],
            'grafikKeluar30Hari' => $dasborData['grafikKeluar30Hari'],
            'ringkasanBelanja' => $dasborData['ringkasanBelanja'],
            'prediksiList' => $prediksiList,
            'produkOptions' => $produkOptions,
            'shoppingCount' => $dasborData['kpi']['total_produk_perlu_belanja'],
        ]);
    }

    /**
     * Memvalidasi parameter pencarian q pada mode JSON dan menormalisasinya dengan aman pada mode Web.
     */
    private function resolveSearch(Request $request): string
    {
        $rawQuery = $request->query('q');

        if ($request->expectsJson()) {
            $validated = Validator::make(
                ['q' => $rawQuery === '' ? null : $rawQuery],
                ['q' => ['nullable', 'string', 'max:100']],
                [
                    'q.string' => 'Kata kunci pencarian harus berupa teks.',
                    'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
                ]
            )->validate();

            return isset($validated['q']) ? trim((string) $validated['q']) : '';
        }

        return $this->normalizeSearchQuery($rawQuery, 100);
    }
}
