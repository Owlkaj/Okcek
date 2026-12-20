<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
use App\Models\TransaksiStok;
use App\Models\User;
use App\Services\StokTransaksiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OkcekDemoSeeder extends Seeder
{
    /**
     * Mengisi data demo sintetis UMKM 30 hari terakhir secara idempoten (dipanggil oleh DatabaseSeeder).
     */
    public function run(): void
    {
        $stokTransaksiService = app(StokTransaksiService::class);
        $today = now('Asia/Jakarta')->startOfDay();

        DB::transaction(function () use ($stokTransaksiService, $today): void {
            $tokoId = $this->tentukanTokoAktifDemo([
                'pemilik.demo@okcek.local',
                'staf.demo@okcek.local',
                'dina.demo@okcek.local',
            ]);

            $pemilik = $this->siapkanAkunDemo(
                'pemilik.demo@okcek.local',
                $tokoId,
                [
                    'nama' => 'Sari Rahmawati',
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_PEMILIK,
                    'is_active' => true,
                ]
            );

            $stafAktif = $this->siapkanAkunDemo(
                'staf.demo@okcek.local',
                $tokoId,
                [
                    'nama' => 'Raka Pratama',
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_STAF,
                    'is_active' => true,
                ]
            );

            $stafNonaktif = $this->siapkanAkunDemo(
                'dina.demo@okcek.local',
                $tokoId,
                [
                    'nama' => 'Dina Lestari',
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_STAF,
                    'is_active' => false,
                ]
            );

            // Transaksi demo hanya boleh dicatat oleh akun yang berada di toko aktif.
            $aktorStafAktif = (int) $stafAktif->toko_id === $tokoId ? $stafAktif : $pemilik;
            $aktorStafNonaktif = (int) $stafNonaktif->toko_id === $tokoId ? $stafNonaktif : $pemilik;

            $kategoriDokumen = Kategori::query()->firstOrCreate(['toko_id' => $tokoId, 'nama' => 'Dokumen']);
            $kategoriKertas = Kategori::query()->firstOrCreate(['toko_id' => $tokoId, 'nama' => 'Kertas']);
            $kategoriAlatTulis = Kategori::query()->firstOrCreate(['toko_id' => $tokoId, 'nama' => 'Alat Tulis']);
            $kategoriKemasan = Kategori::query()->firstOrCreate(['toko_id' => $tokoId, 'nama' => 'Kemasan']);

            $agenPos = Supplier::query()->updateOrCreate(
                ['toko_id' => $tokoId, 'nama' => 'Agen Pos'],
                ['kontak' => '0812-7100-1001']
            );
            $cvKertas = Supplier::query()->updateOrCreate(
                ['toko_id' => $tokoId, 'nama' => 'CV Kertas Mandiri'],
                ['kontak' => '0813-7200-2002']
            );
            $udSinar = Supplier::query()->updateOrCreate(
                ['toko_id' => $tokoId, 'nama' => 'UD Sinar ATK'],
                ['kontak' => '0852-7300-3003']
            );

            $definitions = [
                [
                    'nama' => 'Materai 10.000',
                    'satuan' => 'lembar',
                    'stok_minimum' => 15,
                    'kategori_id' => $kategoriDokumen->id,
                    'supplier_id' => $agenPos->id,
                    'created_days_ago' => 35,
                ],
                [
                    'nama' => 'Amplop Coklat Folio',
                    'satuan' => 'pak',
                    'stok_minimum' => 10,
                    'kategori_id' => $kategoriDokumen->id,
                    'supplier_id' => $agenPos->id,
                    'created_days_ago' => 34,
                ],
                [
                    'nama' => 'Kertas HVS A4 70gsm',
                    'satuan' => 'rim',
                    'stok_minimum' => 8,
                    'kategori_id' => $kategoriKertas->id,
                    'supplier_id' => $cvKertas->id,
                    'created_days_ago' => 35,
                ],
                [
                    'nama' => 'Lakban Bening 48mm',
                    'satuan' => 'rol',
                    'stok_minimum' => 8,
                    'kategori_id' => $kategoriKemasan->id,
                    'supplier_id' => $udSinar->id,
                    'created_days_ago' => 11,
                ],
                [
                    'nama' => 'Pulpen Gel Hitam 0.5mm',
                    'satuan' => 'pcs',
                    'stok_minimum' => 10,
                    'kategori_id' => $kategoriAlatTulis->id,
                    'supplier_id' => $udSinar->id,
                    'created_days_ago' => 35,
                ],
                [
                    'nama' => 'Tinta Stempel Biru',
                    'satuan' => 'botol',
                    'stok_minimum' => 4,
                    'kategori_id' => $kategoriDokumen->id,
                    'supplier_id' => $agenPos->id,
                    'created_days_ago' => 35,
                ],
                [
                    'nama' => 'Buku Nota Rangkap 2',
                    'satuan' => 'buku',
                    'stok_minimum' => 12,
                    'kategori_id' => $kategoriKertas->id,
                    'supplier_id' => $cvKertas->id,
                    'created_days_ago' => 40,
                ],
                [
                    'nama' => 'Map Plastik Snelhecter',
                    'satuan' => 'pcs',
                    'stok_minimum' => 10,
                    'kategori_id' => $kategoriDokumen->id,
                    'supplier_id' => $cvKertas->id,
                    'created_days_ago' => 0,
                ],
                [
                    'nama' => 'Plastik Packing 30x40',
                    'satuan' => 'pak',
                    'stok_minimum' => 5,
                    'kategori_id' => $kategoriKemasan->id,
                    'supplier_id' => $udSinar->id,
                    'created_days_ago' => 1,
                ],
                [
                    'nama' => 'Kertas HVS F4 70gsm',
                    'satuan' => 'rim',
                    'stok_minimum' => 6,
                    'kategori_id' => $kategoriKertas->id,
                    'supplier_id' => $cvKertas->id,
                    'created_days_ago' => 35,
                ],
            ];

            /** @var array<string, Produk> $produkMap */
            $produkMap = [];
            foreach ($definitions as $def) {
                $produk = Produk::query()->updateOrCreate(
                    ['toko_id' => $tokoId, 'nama' => $def['nama']],
                    [
                        'satuan' => $def['satuan'],
                        'stok_saat_ini' => 0,
                        'stok_minimum' => $def['stok_minimum'],
                        'kategori_id' => $def['kategori_id'],
                        'supplier_id' => $def['supplier_id'],
                    ]
                );

                $createdTimestamp = $today->copy()->subDays($def['created_days_ago'])->setTime(8, 0);
                $produk->created_at = $createdTimestamp;
                $produk->updated_at = $createdTimestamp;
                $produk->save();

                $produkMap[$def['nama']] = $produk;
            }

            $demoProdukIds = array_map(fn (Produk $p): int => (int) $p->id, array_values($produkMap));

            LogTransaksi::query()->whereIn('produk_id', $demoProdukIds)->delete();
            TransaksiStok::query()->whereIn('produk_id', $demoProdukIds)->delete();

            // 1. Materai 10.000: Normal + Kritis (sisa 2,0 hari, di bawah minimum, saran beli 15)
            $this->recordMasuk($stokTransaksiService, $produkMap['Materai 10.000'], $pemilik, 96, $today->copy()->subDays(35), 'Stok awal Agen Pos');
            foreach ([28, 25, 22, 19, 16, 13, 10, 7, 4, 1] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Materai 10.000'], $aktorStafAktif, 9, $today->copy()->subDays($daysAgo), 'Penjualan loket');
            }

            // 2. Amplop Coklat Folio: Normal + Waspada (sisa 5,0 hari, di bawah minimum)
            $this->recordMasuk($stokTransaksiService, $produkMap['Amplop Coklat Folio'], $pemilik, 35, $today->copy()->subDays(34), 'Kiriman Agen Pos');
            foreach ([27, 22, 17, 12, 7, 2] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Amplop Coklat Folio'], $aktorStafAktif, 5, $today->copy()->subDays($daysAgo), 'Penjualan harian');
            }

            // 3. Kertas HVS A4 70gsm: Normal + Waspada (sisa 5,5 hari) + 1 audit koreksi oleh Pemilik
            $this->recordMasuk($stokTransaksiService, $produkMap['Kertas HVS A4 70gsm'], $pemilik, 71, $today->copy()->subDays(35), 'Restok bulanan kertas');
            foreach ([26, 21, 16, 11, 1] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Kertas HVS A4 70gsm'], $aktorStafAktif, 10, $today->copy()->subDays($daysAgo), 'Penjualan eceran');
            }
            $txKoreksiData = $this->recordKeluar($stokTransaksiService, $produkMap['Kertas HVS A4 70gsm'], $aktorStafNonaktif, 8, $today->copy()->subDays(6), 'Penjualan toko');
            $txKoreksiModel = TransaksiStok::query()->findOrFail($txKoreksiData['transaksi_id']);
            $stokTransaksiService->koreksiTransaksi(
                $txKoreksiModel,
                $pemilik,
                10,
                'Penjualan grosir kantor',
                'Penyesuaian nota penjualan grosir'
            );

            // 4. Lakban Bening 48mm: Kasus < 30 hari (12 hari efektif, sisa 5,0 hari)
            $this->recordMasuk($stokTransaksiService, $produkMap['Lakban Bening 48mm'], $pemilik, 34, $today->copy()->subDays(11), 'Stok awal lakban');
            foreach ([10, 7, 4, 1] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Lakban Bening 48mm'], $aktorStafAktif, 6, $today->copy()->subDays($daysAgo), 'Dipakai Sendiri - bungkus paket toko');
            }

            // 5. Pulpen Gel Hitam 0.5mm: Normal + Lonjakan sekali waktu (Outlier)
            $this->recordMasuk($stokTransaksiService, $produkMap['Pulpen Gel Hitam 0.5mm'], $pemilik, 160, $today->copy()->subDays(35), 'Kiriman UD Sinar ATK');
            foreach ([25, 18, 11, 3] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Pulpen Gel Hitam 0.5mm'], $aktorStafAktif, 12, $today->copy()->subDays($daysAgo), 'Penjualan eceran');
            }
            $this->recordKeluar($stokTransaksiService, $produkMap['Pulpen Gel Hitam 0.5mm'], $aktorStafAktif, 84, $today->copy()->subDays(5), 'Pesanan borongan panitia acara');

            // 6. Tinta Stempel Biru: Pemakaian nol 30 hari + Aman (Tak terbatas)
            $this->recordMasuk($stokTransaksiService, $produkMap['Tinta Stempel Biru'], $pemilik, 12, $today->copy()->subDays(35), 'Stok awal tinta');

            // 7. Buku Nota Rangkap 2: Pemakaian nol 30 hari + Di bawah minimum (Tak terbatas, saran beli min)
            $this->recordMasuk($stokTransaksiService, $produkMap['Buku Nota Rangkap 2'], $pemilik, 15, $today->copy()->subDays(40), 'Stok awal buku nota');
            $this->recordKeluar($stokTransaksiService, $produkMap['Buku Nota Rangkap 2'], $aktorStafNonaktif, 7, $today->copy()->subDays(34), 'Penjualan bulan lalu');

            // 8. Map Plastik Snelhecter: Data belum cukup (< 3 hari) + Di bawah minimum
            $this->recordMasuk($stokTransaksiService, $produkMap['Map Plastik Snelhecter'], $pemilik, 6, $today, 'Stok awal produk');

            // 9. Plastik Packing 30x40: Data belum cukup (< 3 hari) + Aman + 1 audit hapus (transaksi_id = null)
            $this->recordMasuk($stokTransaksiService, $produkMap['Plastik Packing 30x40'], $pemilik, 20, $today->copy()->subDays(1), 'Stok awal plastik packing');
            $txHapusData = $this->recordKeluar($stokTransaksiService, $produkMap['Plastik Packing 30x40'], $aktorStafAktif, 3, $today, 'Salah input dobel');
            $txHapusModel = TransaksiStok::query()->findOrFail($txHapusData['transaksi_id']);
            $stokTransaksiService->hapusTransaksi(
                $txHapusModel,
                $pemilik,
                'Transaksi ganda dari shift pagi'
            );

            // 10. Kertas HVS F4 70gsm: Normal + Aman (stok 30, keluar 60 -> sisa 15,0 hari)
            $this->recordMasuk($stokTransaksiService, $produkMap['Kertas HVS F4 70gsm'], $pemilik, 90, $today->copy()->subDays(35), 'Restok kertas F4');
            foreach ([24, 17, 10, 3] as $daysAgo) {
                $this->recordKeluar($stokTransaksiService, $produkMap['Kertas HVS F4 70gsm'], $aktorStafAktif, 15, $today->copy()->subDays($daysAgo), 'Penjualan reguler');
            }
        });
    }

    /**
     * Mencatat transaksi barang masuk sintetis lewat StokTransaksiService agar saldo selalu sinkron.
     *
     * @return array<string, mixed>
     */
    private function recordMasuk(
        StokTransaksiService $service,
        Produk $produk,
        User $user,
        int $jumlah,
        Carbon $tanggal,
        string $catatan
    ): array {
        return $service->catatTransaksi(
            produkId: (int) $produk->id,
            actor: $user,
            tipe: TransaksiStok::TIPE_MASUK,
            jumlah: $jumlah,
            tanggal: $tanggal->toDateString(),
            catatan: $catatan
        );
    }

    /**
     * Mencatat transaksi barang keluar sintetis lewat StokTransaksiService agar saldo selalu sinkron.
     *
     * @return array<string, mixed>
     */
    private function recordKeluar(
        StokTransaksiService $service,
        Produk $produk,
        User $user,
        int $jumlah,
        Carbon $tanggal,
        string $catatan
    ): array {
        return $service->catatTransaksi(
            produkId: (int) $produk->id,
            actor: $user,
            tipe: TransaksiStok::TIPE_KELUAR,
            jumlah: $jumlah,
            tanggal: $tanggal->toDateString(),
            catatan: $catatan
        );
    }

    /**
     * Menentukan toko aktif seed: toko milik akun demo yang sudah ada diutamakan
     * agar akun dan data lama tidak terbelah. Toko Sinar Berkah hanya dibuat
     * apabila belum ada akun demo yang terikat ke toko mana pun.
     *
     * @param  list<string>  $emails
     */
    private function tentukanTokoAktifDemo(array $emails): int
    {
        foreach ($emails as $email) {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null && $user->toko_id !== null) {
                return (int) $user->toko_id;
            }
        }

        $toko = Toko::query()->firstOrCreate(['nama' => 'Toko Sinar Berkah']);

        return (int) $toko->id;
    }

    /**
     * Membuat atau memperbarui akun demo tanpa memindahkan akun yang sudah
     * memiliki toko. Akun baru atau yang belum bertoko diikat ke toko aktif.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function siapkanAkunDemo(string $email, int $tokoAktifId, array $attributes): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists || $user->toko_id === null) {
            $user->toko_id = $tokoAktifId;
        }

        $user->fill($attributes);
        $user->save();

        return $user;
    }
}
