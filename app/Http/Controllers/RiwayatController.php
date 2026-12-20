<?php

namespace App\Http\Controllers;

use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\TransaksiStok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    /**
     * Menampilkan riwayat transaksi stok per produk (FR-06) dan log audit khusus Pemilik (FR-11).
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', TransaksiStok::class);

        $tokoId = (int) $request->user()->toko_id;

        $produkList = Produk::query()
            ->untukToko($tokoId)
            ->orderBy('nama')
            ->get(['id', 'nama', 'satuan', 'stok_saat_ini', 'stok_minimum', 'is_active']);

        ['produkId' => $produkId, 'tipe' => $tipe] = $this->resolveFilters(
            $request,
            $produkList->pluck('id')->all(),
            $tokoId
        );

        $selectedProduk = $produkId !== null
            ? $produkList->firstWhere('id', $produkId)
            : $produkList->first();

        $produkTerpilihModel = null;
        $produkTerpilihPayload = null;
        $transaksiList = collect();

        if ($selectedProduk !== null) {
            $today = now('Asia/Jakarta')->toDateString();
            $start30d = now('Asia/Jakarta')->subDays(29)->toDateString();

            $totalKeluar30h = (int) TransaksiStok::query()
                ->untukToko($tokoId)
                ->where('produk_id', $selectedProduk->id)
                ->where('tipe', TransaksiStok::TIPE_KELUAR)
                ->dalamRentangTanggal($start30d, $today)
                ->sum('jumlah');

            $ledgerTotals = TransaksiStok::query()
                ->untukToko($tokoId)
                ->where('produk_id', $selectedProduk->id)
                ->selectRaw('COALESCE(SUM(CASE WHEN tipe = ? THEN jumlah ELSE 0 END), 0) AS total_masuk', [TransaksiStok::TIPE_MASUK])
                ->selectRaw('COALESCE(SUM(CASE WHEN tipe = ? THEN jumlah ELSE 0 END), 0) AS total_keluar', [TransaksiStok::TIPE_KELUAR])
                ->first();

            $saldoLedger = (int) ($ledgerTotals->total_masuk ?? 0) - (int) ($ledgerTotals->total_keluar ?? 0);
            $saldoCocokLedger = (int) $selectedProduk->stok_saat_ini === $saldoLedger;

            $selectedProduk->setAttribute('total_keluar_30h', $totalKeluar30h);
            $selectedProduk->setAttribute('saldo_cocok_ledger', $saldoCocokLedger);
            $produkTerpilihModel = $selectedProduk;

            $produkTerpilihPayload = [
                'id' => (int) $selectedProduk->id,
                'nama' => $selectedProduk->nama,
                'satuan' => $selectedProduk->satuan,
                'stok_saat_ini' => (int) $selectedProduk->stok_saat_ini,
                'stok_minimum' => (int) $selectedProduk->stok_minimum,
                'is_active' => (bool) $selectedProduk->is_active,
                'total_keluar_30h' => $totalKeluar30h,
                'saldo_cocok_ledger' => $saldoCocokLedger,
            ];

            $transaksiList = TransaksiStok::query()
                ->untukToko($tokoId)
                ->where('produk_id', $selectedProduk->id)
                ->when($tipe !== 'semua', fn ($query) => $query->where('tipe', $tipe))
                ->with('user:id,nama,is_active')
                ->withCount(['logTransaksi' => fn ($query) => $query->untukToko($tokoId)])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
                ->map(function (TransaksiStok $transaksi): TransaksiStok {
                    $transaksi->setAttribute('sudah_dikoreksi', $transaksi->log_transaksi_count > 0);
                    if ($transaksi->relationLoaded('user')) {
                        $transaksi->setRelation('pencatat', $transaksi->user);
                    }

                    return $transaksi;
                });
        }

        $logPerubahanList = null;
        $logPerubahanPayload = null;

        if ($request->user()->can('viewAuditLog', TransaksiStok::class)) {
            if ($selectedProduk === null) {
                $logPerubahanList = collect();
                $logPerubahanPayload = collect();
            } else {
                $logPerubahanList = LogTransaksi::query()
                    ->untukToko($tokoId)
                    ->where('produk_id', $selectedProduk->id)
                    ->with('user:id,nama')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
                    ->map(function (LogTransaksi $log): LogTransaksi {
                        if ($log->relationLoaded('user')) {
                            $log->setRelation('pelaku', $log->user);
                        }

                        return $log;
                    });

                $logPerubahanPayload = $logPerubahanList->map(fn (LogTransaksi $log): array => [
                    'id' => (int) $log->id,
                    'transaksi_id' => $log->transaksi_id !== null ? (int) $log->transaksi_id : null,
                    'aksi' => $log->aksi,
                    'data_sebelum' => $log->data_sebelum,
                    'data_sesudah' => $log->data_sesudah,
                    'alasan' => $log->alasan,
                    'pelaku' => $log->user ? [
                        'id' => (int) $log->user->id,
                        'nama' => $log->user->nama,
                    ] : null,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])->values();
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Riwayat transaksi berhasil dimuat.',
                'data' => [
                    'produk_id' => $selectedProduk ? (int) $selectedProduk->id : null,
                    'tipe' => $tipe,
                    'produkList' => $produkList->map(fn (Produk $produk): array => [
                        'id' => (int) $produk->id,
                        'nama' => $produk->nama,
                        'satuan' => $produk->satuan,
                        'is_active' => (bool) $produk->is_active,
                    ])->values(),
                    'produkTerpilih' => $produkTerpilihPayload,
                    'transaksiList' => $transaksiList->map(fn (TransaksiStok $transaksi): array => [
                        'id' => (int) $transaksi->id,
                        'tanggal' => $transaksi->tanggal?->toDateString(),
                        'tipe' => $transaksi->tipe,
                        'jumlah' => (int) $transaksi->jumlah,
                        'catatan' => $transaksi->catatan,
                        'pencatat' => $transaksi->user ? [
                            'id' => (int) $transaksi->user->id,
                            'nama' => $transaksi->user->nama,
                            'is_active' => (bool) $transaksi->user->is_active,
                        ] : null,
                        'sudah_dikoreksi' => (bool) $transaksi->getAttribute('sudah_dikoreksi'),
                    ])->values(),
                    'logPerubahanList' => $logPerubahanPayload,
                ],
            ]);
        }

        return view('riwayat.index', [
            'activeMenu' => 'riwayat',
            'produkId' => $selectedProduk?->id,
            'tipe' => $tipe,
            'produkList' => $produkList,
            'produkTerpilih' => $produkTerpilihModel,
            'transaksiList' => $transaksiList,
            'logPerubahanList' => $logPerubahanList,
        ]);
    }

    /**
     * Memvalidasi atau menormalisasi filter produk_id dan tipe transaksi pada GET /riwayat.
     *
     * @param  list<int|string>  $validProdukIds
     * @return array{produkId: ?int, tipe: string}
     */
    private function resolveFilters(Request $request, array $validProdukIds, int $tokoId): array
    {
        $rawProdukId = $request->query('produk_id');
        $rawTipe = $request->query('tipe');

        if ($request->expectsJson()) {
            $validated = Validator::make(
                [
                    'produk_id' => $rawProdukId === '' ? null : $rawProdukId,
                    'tipe' => $rawTipe === '' ? null : $rawTipe,
                ],
                [
                    'produk_id' => [
                        'nullable',
                        'integer',
                        'min:1',
                        Rule::exists('produk', 'id')->where(fn ($query) => $query->where('toko_id', $tokoId)),
                    ],
                    'tipe' => ['nullable', 'string', Rule::in(['semua', TransaksiStok::TIPE_MASUK, TransaksiStok::TIPE_KELUAR])],
                ],
                [
                    'produk_id.integer' => 'Produk yang dipilih tidak valid.',
                    'produk_id.min' => 'Produk yang dipilih tidak valid.',
                    'produk_id.exists' => 'Produk yang dipilih tidak ditemukan pada toko Anda.',
                    'tipe.string' => 'Filter jenis transaksi harus berupa semua, masuk, atau keluar.',
                    'tipe.in' => 'Filter jenis transaksi harus berupa semua, masuk, atau keluar.',
                ]
            )->validate();

            return [
                'produkId' => isset($validated['produk_id']) ? (int) $validated['produk_id'] : null,
                'tipe' => isset($validated['tipe']) ? (string) $validated['tipe'] : 'semua',
            ];
        }

        $produkId = null;
        if (is_scalar($rawProdukId) && ! is_bool($rawProdukId)) {
            $candidate = trim((string) $rawProdukId);

            if ($candidate !== '' && ctype_digit($candidate)) {
                $parsedId = (int) $candidate;
                $normalizedIds = array_map('intval', $validProdukIds);

                if ($parsedId > 0 && in_array($parsedId, $normalizedIds, true)) {
                    $produkId = $parsedId;
                }
            }
        }

        $tipe = 'semua';
        if (is_string($rawTipe)) {
            $candidateTipe = trim($rawTipe);
            if (in_array($candidateTipe, ['semua', TransaksiStok::TIPE_MASUK, TransaksiStok::TIPE_KELUAR], true)) {
                $tipe = $candidateTipe;
            }
        }

        return [
            'produkId' => $produkId,
            'tipe' => $tipe,
        ];
    }
}
