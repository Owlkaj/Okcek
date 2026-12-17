<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Services\PrediksiStokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DaftarBelanjaController extends Controller
{
    private const DEFAULT_HARI = 7;

    private const PESAN_HARI_INVALID = 'Rentang hari belanja harus antara 1 sampai 90 hari.';

    /**
     * Menampilkan daftar belanja terkelompok per pemasok untuk rentang N hari ke depan (FR-09).
     */
    public function index(Request $request, PrediksiStokService $prediksiStokService): View|JsonResponse|RedirectResponse
    {
        Gate::authorize('viewAny', Produk::class);

        $hari = $this->resolveHari($request);
        if ($hari instanceof RedirectResponse) {
            return $hari;
        }

        $belanjaData = $prediksiStokService->daftarBelanja($hari);
        $produkOptions = $prediksiStokService->produkOptions();

        $shoppingCount = $hari === self::DEFAULT_HARI
            ? $belanjaData['ringkasanTotal']['jumlah_produk']
            : $prediksiStokService->daftarBelanja(self::DEFAULT_HARI)['ringkasanTotal']['jumlah_produk'];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Daftar belanja per pemasok berhasil dimuat.',
                'data' => [
                    'hari' => $belanjaData['hari'],
                    'ringkasanTotal' => $belanjaData['ringkasanTotal'],
                    'grupSupplier' => $belanjaData['grupSupplier'],
                    'produkOptions' => $produkOptions,
                ],
            ]);
        }

        return view('pemilik.daftar-belanja', [
            'activeMenu' => 'belanja',
            'hari' => $belanjaData['hari'],
            'ringkasanTotal' => $belanjaData['ringkasanTotal'],
            'grupSupplier' => $belanjaData['grupSupplier'],
            'produkOptions' => $produkOptions,
            'shoppingCount' => $shoppingCount,
        ]);
    }

    /**
     * Memvalidasi rentang hari belanja (1..90, bawaan 7) untuk respons JSON 422 maupun Web redirect ramah.
     */
    private function resolveHari(Request $request): int|RedirectResponse
    {
        $rawHari = $request->query('hari');

        if ($request->expectsJson()) {
            $validated = Validator::make(
                ['hari' => $rawHari === '' ? null : $rawHari],
                ['hari' => ['nullable', 'integer', 'min:1', 'max:90']],
                [
                    'hari.integer' => self::PESAN_HARI_INVALID,
                    'hari.min' => self::PESAN_HARI_INVALID,
                    'hari.max' => self::PESAN_HARI_INVALID,
                ]
            )->validate();

            return isset($validated['hari']) ? (int) $validated['hari'] : self::DEFAULT_HARI;
        }

        if ($rawHari === null || $rawHari === '') {
            return self::DEFAULT_HARI;
        }

        if (! is_scalar($rawHari) || is_bool($rawHari)) {
            return $this->redirectInvalidHari();
        }

        $candidate = trim((string) $rawHari);
        if ($candidate === '') {
            return self::DEFAULT_HARI;
        }

        if (! ctype_digit($candidate)) {
            return $this->redirectInvalidHari();
        }

        $parsed = (int) $candidate;
        if ($parsed < 1 || $parsed > 90) {
            return $this->redirectInvalidHari();
        }

        return $parsed;
    }

    /**
     * Mengalihkan permintaan Web berparameter hari tidak valid kembali ke daftar belanja 7 hari dengan pesan ramah.
     */
    private function redirectInvalidHari(): RedirectResponse
    {
        return redirect()
            ->route('pemilik.daftar-belanja')
            ->with('error_banner', self::PESAN_HARI_INVALID)
            ->withErrors(['hari' => self::PESAN_HARI_INVALID]);
    }
}
