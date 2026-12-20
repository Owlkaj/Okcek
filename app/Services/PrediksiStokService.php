<?php

namespace App\Services;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PrediksiStokService
{
    private const DEFAULT_HARI = 7;

    private const WINDOW_HARI = 30;

    private const AMBANG_KRITIS_HARI = 3.0;

    /**
     * Menghitung seluruh data analitik untuk Dasbor Pemilik (KPI, sorotan, grafik 30 hari, ringkasan belanja, dan prediksi).
     *
     * @return array{
     *     kpi: array<string, int>,
     *     sorotanUtama: ?array<string, mixed>,
     *     grafikKeluar30Hari: list<array{label_tanggal: string, tanggal: string, total_keluar: int, is_outlier: bool}>,
     *     ringkasanBelanja: list<array<string, mixed>>,
     *     prediksiList: list<array<string, mixed>>,
     *     produkOptions: list<array{id: int, nama: string, satuan: string, stok_saat_ini: int}>
     * }
     */
    public function dasborData(int $tokoId): array
    {
        [
            'items' => $prediksiList,
            'outlierDates' => $outlierDates,
            'dailyTotals' => $dailyTotals,
            'windowStart' => $windowStart,
            'produkOptions' => $produkOptions,
            'totalKategori' => $totalKategori,
            'totalSupplier' => $totalSupplier,
        ] = $this->evaluateAll($tokoId, self::DEFAULT_HARI);

        $daftarBelanja = $this->buildDaftarBelanjaFromItems($prediksiList, self::DEFAULT_HARI);

        $jumlahDiBawahMinimum = 0;
        $jumlahKritis = 0;
        $jumlahWaspada = 0;

        foreach ($prediksiList as $item) {
            if ($item['is_di_bawah_minimum']) {
                $jumlahDiBawahMinimum++;
            }

            if ($item['status_urgensi'] === 'kritis') {
                $jumlahKritis++;
            } elseif ($item['status_urgensi'] === 'waspada') {
                $jumlahWaspada++;
            }
        }

        $sorotanUtama = null;
        foreach ($prediksiList as $item) {
            if ($item['status_urgensi'] !== 'aman') {
                $sorotanUtama = $item;
                break;
            }
        }

        $grafikKeluar30Hari = [];
        for ($i = 0; $i < self::WINDOW_HARI; $i++) {
            $cursor = $windowStart->copy()->addDays($i);
            $dateStr = $cursor->toDateString();

            $grafikKeluar30Hari[] = [
                'label_tanggal' => $cursor->format('d/m'),
                'tanggal' => $dateStr,
                'total_keluar' => (int) ($dailyTotals[$dateStr] ?? 0),
                'is_outlier' => isset($outlierDates[$dateStr]),
            ];
        }

        $ringkasanBelanja = array_map(
            fn (array $grup): array => [
                'supplier' => $grup['supplier'],
                'jumlah_produk' => $grup['jumlah_produk'],
                'subtotal_unit' => $grup['subtotal_unit'],
                'total_unit' => $grup['subtotal_unit'],
                'items' => $grup['items'],
            ],
            array_slice($daftarBelanja['grupSupplier'], 0, 3)
        );

        return [
            'kpi' => [
                'total_produk_aktif' => count($prediksiList),
                'total_kategori' => $totalKategori,
                'total_supplier' => $totalSupplier,
                'jumlah_di_bawah_minimum' => $jumlahDiBawahMinimum,
                'jumlah_habis_segera' => $jumlahKritis + $jumlahWaspada,
                'jumlah_kritis' => $jumlahKritis,
                'jumlah_waspada' => $jumlahWaspada,
                'total_produk_perlu_belanja' => $daftarBelanja['ringkasanTotal']['jumlah_produk'],
                'total_unit_perlu_belanja' => $daftarBelanja['ringkasanTotal']['total_unit_beli'],
                'jumlah_pemasok_perlu_belanja' => $daftarBelanja['ringkasanTotal']['jumlah_supplier'],
            ],
            'sorotanUtama' => $sorotanUtama,
            'grafikKeluar30Hari' => $grafikKeluar30Hari,
            'ringkasanBelanja' => $ringkasanBelanja,
            'prediksiList' => $prediksiList,
            'produkOptions' => $produkOptions,
        ];
    }

    /**
     * Menghasilkan daftar item prediksi stok untuk seluruh produk dengan rentang N hari (bawaan 7).
     *
     * @return list<array<string, mixed>>
     */
    public function prediksiSemuaProduk(int $tokoId, int $hari = self::DEFAULT_HARI): array
    {
        return $this->evaluateAll($tokoId, $hari)['items'];
    }

    /**
     * Menyusun daftar belanja terkelompok per pemasok untuk N hari ke depan (FR-09).
     *
     * @return array{
     *     hari: int,
     *     ringkasanTotal: array{jumlah_supplier: int, jumlah_produk: int, total_unit_beli: int},
     *     grupSupplier: list<array<string, mixed>>
     * }
     */
    public function daftarBelanja(int $tokoId, int $hari = self::DEFAULT_HARI): array
    {
        ['items' => $items] = $this->evaluateAll($tokoId, $hari);

        return $this->buildDaftarBelanjaFromItems($items, $hari);
    }

    /**
     * Menyusun payload lengkap halaman Daftar Belanja sekaligus produkOptions & badge 7 hari dalam 3 query saja.
     *
     * @return array{
     *     hari: int,
     *     ringkasanTotal: array{jumlah_supplier: int, jumlah_produk: int, total_unit_beli: int},
     *     grupSupplier: list<array<string, mixed>>,
     *     produkOptions: list<array{id: int, nama: string, satuan: string, stok_saat_ini: int}>,
     *     shoppingCountDefault: int
     * }
     */
    public function daftarBelanjaLengkap(int $tokoId, int $hari = self::DEFAULT_HARI): array
    {
        ['items' => $items, 'produkOptions' => $produkOptions] = $this->evaluateAll($tokoId, $hari);
        $belanja = $this->buildDaftarBelanjaFromItems($items, $hari);

        $shoppingCountDefault = $hari === self::DEFAULT_HARI
            ? $belanja['ringkasanTotal']['jumlah_produk']
            : count(array_filter(
                $items,
                fn (array $item): bool => ($item['sisa_hari'] !== null && $item['sisa_hari'] <= self::DEFAULT_HARI)
                    || $item['is_di_bawah_minimum'] === true
            ));

        return [
            ...$belanja,
            'produkOptions' => $produkOptions,
            'shoppingCountDefault' => $shoppingCountDefault,
        ];
    }

    /**
     * Mengambil opsi ringkas produk terurut nama untuk Drawer Catat Cepat di Dasbor & Daftar Belanja.
     *
     * @return list<array{id: int, nama: string, satuan: string, stok_saat_ini: int}>
     */
    public function produkOptions(int $tokoId): array
    {
        return Produk::query()
            ->untukToko($tokoId)
            ->aktif()
            ->orderBy('nama')
            ->get(['id', 'nama', 'satuan', 'stok_saat_ini'])
            ->map(fn (Produk $produk): array => [
                'id' => (int) $produk->id,
                'nama' => $produk->nama,
                'satuan' => $produk->satuan,
                'stok_saat_ini' => (int) $produk->stok_saat_ini,
            ])
            ->values()
            ->all();
    }

    /**
     * Mengevaluasi prediksi seluruh produk dalam 3 query efisien (lintas PostgreSQL 17 & SQLite).
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     outlierDates: array<string, true>,
     *     dailyTotals: array<string, int>,
     *     windowStart: Carbon,
     *     produkOptions: list<array{id: int, nama: string, satuan: string, stok_saat_ini: int}>,
     *     totalKategori: int,
     *     totalSupplier: int
     * }
     */
    private function evaluateAll(int $tokoId, int $hari): array
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $todayStr = $today->toDateString();
        $windowStart = $today->copy()->subDays(self::WINDOW_HARI - 1);
        $windowStartStr = $windowStart->toDateString();

        // Ambil master kategori & pemasok sekali saja, lalu pakai juga sebagai
        // sumber KPI count sehingga tidak ada query COUNT dan eager-load terpisah.
        $kategoriList = Kategori::query()
            ->untukToko($tokoId)
            ->get(['id', 'nama'])
            ->keyBy('id');

        $supplierList = Supplier::query()
            ->untukToko($tokoId)
            ->get(['id', 'nama', 'kontak'])
            ->keyBy('id');

        $produkList = Produk::query()
            ->untukToko($tokoId)
            ->aktif()
            ->orderBy('nama')
            ->get();

        foreach ($produkList as $produk) {
            $produk->setRelation(
                'kategori',
                $produk->kategori_id !== null ? $kategoriList->get((int) $produk->kategori_id) : null
            );
            $produk->setRelation(
                'supplier',
                $produk->supplier_id !== null ? $supplierList->get((int) $produk->supplier_id) : null
            );
        }

        $produkOptions = $produkList
            ->map(fn (Produk $produk): array => [
                'id' => (int) $produk->id,
                'nama' => $produk->nama,
                'satuan' => $produk->satuan,
                'stok_saat_ini' => (int) $produk->stok_saat_ini,
            ])
            ->values()
            ->all();

        $earliestTxDates = TransaksiStok::query()
            ->untukToko($tokoId)
            ->selectRaw('produk_id, MIN(tanggal) AS earliest_tanggal')
            ->groupBy('produk_id')
            ->pluck('earliest_tanggal', 'produk_id');

        $keluar30hRows = TransaksiStok::query()
            ->untukToko($tokoId)
            ->where('tipe', TransaksiStok::TIPE_KELUAR)
            ->dalamRentangTanggal($windowStartStr, $todayStr)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get(['id', 'produk_id', 'jumlah', 'tanggal']);

        $keluarByProduk = $keluar30hRows->groupBy('produk_id');

        $dailyTotals = [];
        foreach ($keluar30hRows as $tx) {
            $dateStr = $tx->tanggal?->toDateString();
            if ($dateStr !== null) {
                $dailyTotals[$dateStr] = ($dailyTotals[$dateStr] ?? 0) + (int) $tx->jumlah;
            }
        }

        $items = [];
        $outlierDates = [];

        foreach ($produkList as $produk) {
            /** @var Collection<int, TransaksiStok> $keluarProduk */
            $keluarProduk = $keluarByProduk->get($produk->id, collect());
            $earliestTxRaw = $earliestTxDates->get($produk->id);
            $earliestTxDate = $earliestTxRaw !== null
                ? Carbon::parse((string) $earliestTxRaw, 'Asia/Jakarta')->startOfDay()
                : null;

            $item = $this->evaluateProduk(
                $produk,
                $keluarProduk,
                $earliestTxDate,
                $today,
                $hari
            );

            if ($item['outlier']['terdeteksi'] && $item['outlier']['tanggal'] !== null) {
                $outlierDates[$item['outlier']['tanggal']] = true;
            }

            $items[] = $item;
        }

        $items = $this->sortPrediksiItems($items);

        return [
            'items' => $items,
            'outlierDates' => $outlierDates,
            'dailyTotals' => $dailyTotals,
            'windowStart' => $windowStart,
            'produkOptions' => $produkOptions,
            'totalKategori' => $kategoriList->count(),
            'totalSupplier' => $supplierList->count(),
        ];
    }

    /**
     * Menghitung item prediksi untuk satu produk dengan 4 kasus batas dan deteksi outlier.
     *
     * @param  Collection<int, TransaksiStok>  $keluar30h
     * @return array<string, mixed>
     */
    private function evaluateProduk(
        Produk $produk,
        Collection $keluar30h,
        ?Carbon $earliestTxDate,
        Carbon $today,
        int $hari
    ): array {
        $stokSaatIni = (int) $produk->stok_saat_ini;
        $stokMinimum = (int) $produk->stok_minimum;
        $isDiBawahMinimum = $stokSaatIni <= $stokMinimum;
        $totalKeluar30h = (int) $keluar30h->sum('jumlah');

        $hariEfektif = $this->resolveHariEfektif($produk, $earliestTxDate, $today);

        $outlier = [
            'terdeteksi' => false,
            'tanggal' => null,
            'jumlah' => null,
            'rata_tanpa_outlier' => null,
            'sisa_hari_tanpa_outlier' => null,
        ];

        if ($hariEfektif < 3 || ($totalKeluar30h === 0 && $hariEfektif < self::WINDOW_HARI)) {
            $statusPrediksi = 'data_belum_cukup';
            $rataHarian = null;
            $sisaHari = null;
            $labelSisaHari = 'Data belum cukup';
            $keteranganBasis = $hariEfektif < 3
                ? 'Produk baru (< 3 hr) · Pakai batas min.'
                : 'Belum ada riwayat barang keluar · Pakai batas min.';
            $statusUrgensi = $isDiBawahMinimum ? 'di_bawah_min' : 'aman';
            $saranBeli = $isDiBawahMinimum ? max(0, $stokMinimum - $stokSaatIni) : 0;
        } elseif ($totalKeluar30h === 0) {
            $statusPrediksi = 'pemakaian_nol';
            $hariEfektif = self::WINDOW_HARI;
            $rataHarian = 0.0;
            $sisaHari = null;
            $labelSisaHari = 'Tak terbatas';
            $keteranganBasis = 'Belum ada barang keluar 30 hari terakhir';
            $statusUrgensi = $isDiBawahMinimum ? 'di_bawah_min' : 'aman';
            $saranBeli = $isDiBawahMinimum ? max(0, $stokMinimum - $stokSaatIni) : 0;
        } else {
            $statusPrediksi = $hariEfektif < self::WINDOW_HARI
                ? 'riwayat_kurang_30_hari'
                : 'normal';

            $rawRataHarian = $totalKeluar30h / $hariEfektif;
            $rataHarian = round($rawRataHarian, 2);
            $sisaHari = round($stokSaatIni / $rawRataHarian, 1);
            $labelSisaHari = number_format($sisaHari, 1, ',', '.').' hari';

            $keteranganBasis = $statusPrediksi === 'riwayat_kurang_30_hari'
                ? "Berdasarkan data {$hariEfektif} hari"
                : 'Rata-rata 30 hari terakhir ('.number_format($rataHarian, 1, ',', '.').'/hari)';

            $statusUrgensi = $this->resolveStatusUrgensi($sisaHari, $isDiBawahMinimum, $hari);
            $kebutuhanPeriode = (int) ceil(round(($totalKeluar30h * $hari) / $hariEfektif, 6));
            $saranBeli = max(0, $kebutuhanPeriode - $stokSaatIni);

            $outlier = $this->detectOutlier($keluar30h, $totalKeluar30h, $hariEfektif, $stokSaatIni);
        }

        return [
            'produk_id' => (int) $produk->id,
            'nama' => $produk->nama,
            'satuan' => $produk->satuan,
            'kategori' => $produk->kategori ? [
                'id' => (int) $produk->kategori->id,
                'nama' => $produk->kategori->nama,
            ] : null,
            'supplier' => $produk->supplier ? [
                'id' => (int) $produk->supplier->id,
                'nama' => $produk->supplier->nama,
                'kontak' => $produk->supplier->kontak,
            ] : null,
            'stok_saat_ini' => $stokSaatIni,
            'stok_minimum' => $stokMinimum,
            'is_di_bawah_minimum' => $isDiBawahMinimum,
            'total_keluar_30h' => $totalKeluar30h,
            'hari_efektif' => $hariEfektif,
            'rata_harian' => $rataHarian,
            'sisa_hari' => $sisaHari,
            'status_prediksi' => $statusPrediksi,
            'label_sisa_hari' => $labelSisaHari,
            'keterangan_basis' => $keteranganBasis,
            'status_urgensi' => $statusUrgensi,
            'saran_beli' => $saranBeli,
            'outlier' => $outlier,
        ];
    }

    /**
     * Menentukan jumlah hari pencatatan efektif (1..30) dari tanggal dibuat produk atau transaksi pertama.
     */
    private function resolveHariEfektif(Produk $produk, ?Carbon $earliestTxDate, Carbon $today): int
    {
        $createdAt = $produk->created_at?->copy()->timezone('Asia/Jakarta')->startOfDay();

        $startDate = match (true) {
            $createdAt !== null && $earliestTxDate !== null => $createdAt->lte($earliestTxDate) ? $createdAt : $earliestTxDate,
            $earliestTxDate !== null => $earliestTxDate,
            $createdAt !== null => $createdAt,
            default => $today,
        };

        if ($startDate->gt($today)) {
            return 1;
        }

        $usiaHari = (int) $startDate->diffInDays($today) + 1;

        return min(self::WINDOW_HARI, max(1, $usiaHari));
    }

    /**
     * Menentukan tingkat urgensi baku berdasarkan sisa hari dan ambang stok minimum.
     */
    private function resolveStatusUrgensi(float $sisaHari, bool $isDiBawahMinimum, int $hari): string
    {
        if ($sisaHari <= self::AMBANG_KRITIS_HARI) {
            return 'kritis';
        }

        if ($sisaHari <= $hari) {
            return 'waspada';
        }

        return $isDiBawahMinimum ? 'di_bawah_min' : 'aman';
    }

    /**
     * Mendeteksi satu lonjakan ekstrem (outlier) pada transaksi keluar 30 hari terakhir tanpa mengubah rumus T10.
     *
     * @param  Collection<int, TransaksiStok>  $keluar30h
     * @return array{
     *     terdeteksi: bool,
     *     tanggal: ?string,
     *     jumlah: ?int,
     *     rata_tanpa_outlier: ?float,
     *     sisa_hari_tanpa_outlier: ?float
     * }
     */
    private function detectOutlier(
        Collection $keluar30h,
        int $totalKeluar30h,
        int $hariEfektif,
        int $stokSaatIni
    ): array {
        $jumlahTransaksi = $keluar30h->count();

        if ($jumlahTransaksi < 3) {
            return [
                'terdeteksi' => false,
                'tanggal' => null,
                'jumlah' => null,
                'rata_tanpa_outlier' => null,
                'sisa_hari_tanpa_outlier' => null,
            ];
        }

        /** @var TransaksiStok $kandidat */
        $kandidat = $keluar30h
            ->sort(function (TransaksiStok $a, TransaksiStok $b): int {
                $jumlahCmp = (int) $b->jumlah <=> (int) $a->jumlah;
                if ($jumlahCmp !== 0) {
                    return $jumlahCmp;
                }

                return (int) $b->id <=> (int) $a->id;
            })
            ->first();

        $jumlahMax = (int) $kandidat->jumlah;
        $totalLainnya = $totalKeluar30h - $jumlahMax;
        $rataTransaksiLain = $totalLainnya / ($jumlahTransaksi - 1);

        $melebihiTigaKali = $rataTransaksiLain > 0 && $jumlahMax > (3 * $rataTransaksiLain);
        $melebihiSetengahTotal = $jumlahMax > (0.5 * $totalKeluar30h);

        if (! $melebihiTigaKali && ! $melebihiSetengahTotal) {
            return [
                'terdeteksi' => false,
                'tanggal' => null,
                'jumlah' => null,
                'rata_tanpa_outlier' => null,
                'sisa_hari_tanpa_outlier' => null,
            ];
        }

        $rawRataTanpaOutlier = $totalLainnya / $hariEfektif;
        $rataTanpaOutlier = round($rawRataTanpaOutlier, 2);
        $sisaHariTanpaOutlier = $rawRataTanpaOutlier > 0
            ? round($stokSaatIni / $rawRataTanpaOutlier, 1)
            : null;

        return [
            'terdeteksi' => true,
            'tanggal' => $kandidat->tanggal?->toDateString(),
            'jumlah' => $jumlahMax,
            'rata_tanpa_outlier' => $rataTanpaOutlier,
            'sisa_hari_tanpa_outlier' => $sisaHariTanpaOutlier,
        ];
    }

    /**
     * Mengelompokkan produk yang perlu dibeli dalam N hari ke depan berdasarkan pemasoknya (FR-09).
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{
     *     hari: int,
     *     ringkasanTotal: array{jumlah_supplier: int, jumlah_produk: int, total_unit_beli: int},
     *     grupSupplier: list<array<string, mixed>>
     * }
     */
    private function buildDaftarBelanjaFromItems(array $items, int $hari): array
    {
        $perluBelanja = array_values(array_filter(
            $items,
            fn (array $item): bool => ($item['sisa_hari'] !== null && $item['sisa_hari'] <= $hari)
                || $item['is_di_bawah_minimum'] === true
        ));

        $grouped = [];
        foreach ($perluBelanja as $item) {
            $supplier = $item['supplier'] ?? [
                'id' => 0,
                'nama' => 'Tanpa Pemasok',
                'kontak' => null,
            ];
            $supplierId = (int) $supplier['id'];

            if (! isset($grouped[$supplierId])) {
                $grouped[$supplierId] = [
                    'supplier' => $supplier,
                    'jumlah_produk' => 0,
                    'subtotal_unit' => 0,
                    'items' => [],
                ];
            }

            $grouped[$supplierId]['items'][] = $item;
            $grouped[$supplierId]['jumlah_produk']++;
            $grouped[$supplierId]['subtotal_unit'] += (int) $item['saran_beli'];
        }

        $grupSupplier = array_values($grouped);

        usort($grupSupplier, function (array $a, array $b): int {
            $unitCmp = $b['subtotal_unit'] <=> $a['subtotal_unit'];
            if ($unitCmp !== 0) {
                return $unitCmp;
            }

            $countCmp = $b['jumlah_produk'] <=> $a['jumlah_produk'];
            if ($countCmp !== 0) {
                return $countCmp;
            }

            return strcmp((string) $a['supplier']['nama'], (string) $b['supplier']['nama']);
        });

        $totalUnitBeli = array_sum(array_column($grupSupplier, 'subtotal_unit'));

        return [
            'hari' => $hari,
            'ringkasanTotal' => [
                'jumlah_supplier' => count($grupSupplier),
                'jumlah_produk' => count($perluBelanja),
                'total_unit_beli' => (int) $totalUnitBeli,
            ],
            'grupSupplier' => $grupSupplier,
        ];
    }

    /**
     * Mengurutkan daftar prediksi agar produk paling mendesak selalu tampil di urutan teratas.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function sortPrediksiItems(array $items): array
    {
        $urgensiRank = [
            'kritis' => 0,
            'waspada' => 1,
            'di_bawah_min' => 2,
            'aman' => 3,
        ];

        $statusRank = [
            'normal' => 0,
            'riwayat_kurang_30_hari' => 1,
            'pemakaian_nol' => 2,
            'data_belum_cukup' => 3,
        ];

        usort($items, function (array $a, array $b) use ($urgensiRank, $statusRank): int {
            $rankCmp = ($urgensiRank[$a['status_urgensi']] ?? 9) <=> ($urgensiRank[$b['status_urgensi']] ?? 9);
            if ($rankCmp !== 0) {
                return $rankCmp;
            }

            $aSisa = $a['sisa_hari'];
            $bSisa = $b['sisa_hari'];

            if ($aSisa !== null && $bSisa !== null) {
                $sisaCmp = $aSisa <=> $bSisa;
                if ($sisaCmp !== 0) {
                    return $sisaCmp;
                }
            } elseif ($aSisa !== null || $bSisa !== null) {
                return $aSisa !== null ? -1 : 1;
            }

            $statusCmp = ($statusRank[$a['status_prediksi']] ?? 9) <=> ($statusRank[$b['status_prediksi']] ?? 9);
            if ($statusCmp !== 0) {
                return $statusCmp;
            }

            $aGap = $a['stok_saat_ini'] - $a['stok_minimum'];
            $bGap = $b['stok_saat_ini'] - $b['stok_minimum'];
            $gapCmp = $aGap <=> $bGap;
            if ($gapCmp !== 0) {
                return $gapCmp;
            }

            return strcmp((string) $a['nama'], (string) $b['nama']);
        });

        return array_values($items);
    }
}
