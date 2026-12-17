@extends('layouts.app')

@section('title', 'Daftar Belanja per Pemasok')

@section('content')
    @php
        $bulanId = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $nowJakarta = now('Asia/Jakarta');
        $tanggalCetak = $nowJakarta->format('d') . ' ' . ($bulanId[(int) $nowJakarta->format('n')] ?? $nowJakarta->format('M')) . ' ' . $nowJakarta->format('Y H:i');

        $formatTglShort = static function (?string $dateStr) use ($bulanId): string {
            if (! $dateStr) {
                return '';
            }
            try {
                $dt = \Illuminate\Support\Carbon::parse($dateStr, 'Asia/Jakarta');

                return $dt->format('j') . ' ' . ($bulanId[(int) $dt->format('n')] ?? $dt->format('M'));
            } catch (\Throwable) {
                return $dateStr;
            }
        };

        $presets = [
            3 => '3 Hari',
            7 => '7 Hari (Bawaan)',
            14 => '14 Hari',
            30 => '30 Hari',
        ];
    @endphp

    <div class="space-y-6">
        {{-- Blok Header Khusus Cetak (@media print) --}}
        <div class="hidden okcek-print-only border-b border-[#0B1405]/30 pb-4 mb-2">
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <x-okcek-logo variant="light" size="md" />
                    <p class="text-xs font-semibold text-[#1F3D0D]">
                        Toko Sinar Berkah · Daftar Belanja per Pemasok
                    </p>
                </div>

                <div class="text-right text-xs text-[#1F3D0D] okcek-tabular space-y-0.5">
                    <p class="font-bold text-[#0B1405]">Kebutuhan {{ $hari }} Hari Ke Depan</p>
                    <p>Dicetak: {{ $tanggalCetak }} WIB</p>
                    <p class="font-semibold">
                        {{ $ringkasanTotal['jumlah_supplier'] }} Pemasok · {{ $ringkasanTotal['jumlah_produk'] }} Produk · {{ $ringkasanTotal['total_unit_beli'] }} Unit
                    </p>
                </div>
            </div>
        </div>

        {{-- Header Layar & Aksi --}}
        <div class="okcek-no-print flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">Daftar Belanja per Pemasok</h1>
                <p class="text-sm text-[#1F3D0D]">
                    Rekomendasi belanja berdasarkan perkiraan habis dan batas stok minimum
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    data-motion-press
                    onclick="window.print()"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                >
                    Cetak Daftar Belanja
                </button>

                <button
                    type="button"
                    data-motion-press
                    data-catat-cepat-trigger
                    data-catat-mode="global"
                    data-catat-tipe="masuk"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                >
                    + Catat Belanja Masuk
                </button>
            </div>
        </div>

        {{-- Kontrol Rentang N Hari + Ringkasan Total --}}
        <section class="okcek-no-print okcek-card rounded-2xl p-4 sm:p-5 space-y-3">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs sm:text-[13px] font-semibold text-[#1F3D0D]">
                        Rentang kebutuhan (hari ke depan):
                    </span>

                    <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/45 p-1">
                        @foreach ($presets as $presetHari => $presetLabel)
                            @php $isPresetActive = (int) $hari === $presetHari; @endphp
                            <a
                                href="{{ route('pemilik.daftar-belanja', ['hari' => $presetHari]) }}"
                                @if ($isPresetActive) aria-current="page" @endif
                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center justify-center rounded-lg px-3 text-xs okcek-tabular transition-colors {{ $isPresetActive ? 'bg-[#0B1405] font-bold text-[#EAFED6]' : 'font-semibold text-[#1F3D0D] hover:bg-[#C7F45B]/55' }}"
                            >
                                {{ $presetLabel }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('pemilik.daftar-belanja') }}" class="flex items-center gap-2">
                        <label for="input-rentang-hari" class="sr-only">Jumlah hari ke depan (1 sampai 90)</label>
                        <input
                            id="input-rentang-hari"
                            name="hari"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="90"
                            step="1"
                            value="{{ $hari }}"
                            aria-invalid="{{ $errors->has('hari') ? 'true' : 'false' }}"
                            class="w-20 min-h-[44px] rounded-xl border bg-white px-3 text-center text-sm font-bold text-[#0B1405] okcek-tabular {{ $errors->has('hari') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-4 text-xs sm:text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                        >
                            Terapkan
                        </button>
                    </form>
                </div>

                <div class="text-xs sm:text-[13px] font-bold text-[#0B1405] okcek-tabular">
                    {{ $ringkasanTotal['jumlah_supplier'] }} Pemasok · {{ $ringkasanTotal['jumlah_produk'] }} Produk · {{ $ringkasanTotal['total_unit_beli'] }} Unit
                </div>
            </div>

            @error('hari')
                <p role="alert" class="text-xs font-semibold text-[#0B1405]">
                    {{ $message }}
                </p>
            @enderror
        </section>

        {{-- Strip Rumus Berbahasa UMKM (tanpa rumus kode & tanpa border-l-*) --}}
        <p class="okcek-card rounded-2xl px-4 py-3 text-xs sm:text-[13px] leading-5 text-[#1F3D0D] okcek-tabular">
            <strong class="font-bold text-[#0B1405]">Cara hitung saran beli:</strong>
            Kebutuhan {{ $hari }} hari dikurangi stok saat ini. Produk baru tanpa riwayat mengikuti selisih batas stok minimum.
        </p>

        {{-- Daftar Kartu per Pemasok --}}
        @if (count($grupSupplier) === 0)
            <section class="okcek-card rounded-2xl px-6 py-12 text-center space-y-3">
                <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                </svg>
                <h2 class="text-base font-bold text-[#0B1405]">
                    Semua stok aman untuk {{ $hari }} hari ke depan
                </h2>
                <p class="mx-auto max-w-md text-xs leading-5 text-[#4A7C0E]">
                    Belum ada produk yang diperkirakan habis dalam {{ $hari }} hari ke depan maupun berada di bawah batas minimum.
                </p>
                <div class="okcek-no-print pt-1 flex flex-wrap items-center justify-center gap-2.5">
                    <a
                        href="{{ route('pemilik.dasbor') }}"
                        data-motion-press
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Kembali ke Dasbor
                    </a>
                    <a
                        href="{{ route('stok.index') }}"
                        data-motion-press
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                    >
                        Lihat Daftar Produk
                    </a>
                </div>
            </section>
        @else
            <div data-gsap="shopping-list" class="space-y-5">
                @foreach ($grupSupplier as $grup)
                    @php
                        $supplierInfo = $grup['supplier'] ?? ['nama' => 'Tanpa Pemasok', 'kontak' => null];
                    @endphp
                    <section
                        data-gsap="supplier-card"
                        class="okcek-card okcek-print-avoid-break rounded-2xl overflow-hidden"
                    >
                        {{-- Header Gelap Kartu Pemasok --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1405] px-5 py-3.5 text-[#EAFED6]">
                            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                                <h2 class="text-sm sm:text-base font-bold text-[#EAFED6] okcek-tabular">
                                    {{ $loop->iteration }}. {{ $supplierInfo['nama'] ?? 'Tanpa Pemasok' }}
                                </h2>
                                @if (! empty($supplierInfo['kontak']))
                                    <span class="text-xs text-[#EAFED6]/80 okcek-tabular">
                                        Kontak: {{ $supplierInfo['kontak'] }}
                                    </span>
                                @endif
                            </div>

                            <span class="text-xs font-bold text-[#C7F45B] okcek-tabular">
                                {{ $grup['jumlah_produk'] }} Produk · {{ $grup['subtotal_unit'] }} Unit
                            </span>
                        </div>

                        {{-- Tabel 5 Kolom (PRODUK dengan pr-4 lg:pr-6 sesuai audit morales) --}}
                        <div class="overflow-x-auto" data-lenis-prevent>
                            <table class="w-full min-w-[760px] text-left text-sm">
                                <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                                    <tr>
                                        <th scope="col" class="py-3.5 pl-5 pr-4 lg:pr-6">Produk</th>
                                        <th scope="col" class="px-4 py-3.5">Stok Kini / Min</th>
                                        <th scope="col" class="px-4 py-3.5">Estimasi Habis</th>
                                        <th scope="col" class="px-4 py-3.5">Dasar Hitungan</th>
                                        <th scope="col" class="pl-4 pr-5 py-3.5 text-right">Saran Beli ({{ $hari }} Hr)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#4A7C0E]/15">
                                    @foreach ($grup['items'] as $item)
                                        @php
                                            $hasOutlier = ! empty($item['outlier']['terdeteksi']);
                                            $statusPrediksi = (string) ($item['status_prediksi'] ?? 'normal');
                                            $urgensi = (string) ($item['status_urgensi'] ?? 'aman');
                                            $isDiBawahMin = ! empty($item['is_di_bawah_minimum']);
                                            $saranBeli = (int) ($item['saran_beli'] ?? 0);
                                            $stokKini = (int) ($item['stok_saat_ini'] ?? 0);
                                            $stokMin = (int) ($item['stok_minimum'] ?? 0);
                                            $satuan = (string) ($item['satuan'] ?? 'unit');

                                            $outlierTanggalShort = $hasOutlier ? $formatTglShort($item['outlier']['tanggal'] ?? null) : '';
                                            $sisaTanpaOutlier = $item['outlier']['sisa_hari_tanpa_outlier'] ?? null;

                                            if (in_array($statusPrediksi, ['data_belum_cukup', 'pemakaian_nol'], true)) {
                                                $dasarHitungan = "Sesuai batas minimum ({$stokMin} - {$stokKini} = {$saranBeli} {$satuan})";
                                            } else {
                                                $hariEfektif = max(1, (int) ($item['hari_efektif'] ?? 30));
                                                $totalKeluar30h = (int) ($item['total_keluar_30h'] ?? 0);
                                                $kebutuhanPeriode = (int) ceil(round(($totalKeluar30h * $hari) / $hariEfektif, 6));
                                                $dasarHitungan = "Butuh {$hari} hr ({$kebutuhanPeriode}) - stok ({$stokKini}) = {$saranBeli} {$satuan}";
                                                if ($hasOutlier) {
                                                    $dasarHitungan .= ' (opsional)';
                                                } elseif ($statusPrediksi === 'riwayat_kurang_30_hari') {
                                                    $dasarHitungan .= " (data {$hariEfektif} hr)";
                                                }
                                            }

                                            $estimasiLabel = match (true) {
                                                $statusPrediksi === 'data_belum_cukup' => 'Data belum cukup',
                                                $statusPrediksi === 'pemakaian_nol' => 'Tak terbatas · Di bawah min.',
                                                $hasOutlier => $item['label_sisa_hari'] . ' · Lonjakan sekali',
                                                $urgensi === 'kritis' => $item['label_sisa_hari'] . ' · Kritis',
                                                $isDiBawahMin => $item['label_sisa_hari'] . ' · Di bawah min.',
                                                default => $item['label_sisa_hari'] . ' · Waspada',
                                            };
                                        @endphp
                                        <tr data-motion-row class="transition-colors hover:bg-[#EAFED6]/35">
                                            <td class="py-3.5 pl-5 pr-4 lg:pr-6">
                                                <p class="font-semibold text-[#0B1405]">{{ $item['nama'] }}</p>
                                                <p class="text-xs text-[#4A7C0E] okcek-tabular">
                                                    @if ($hasOutlier)
                                                        Lonjakan sekali waktu{{ $outlierTanggalShort !== '' ? ' (' . $outlierTanggalShort . ')' : '' }} · Tanpa lonjakan {{ $sisaTanpaOutlier !== null ? '~' . number_format((float) $sisaTanpaOutlier, 1, ',', '.') . ' hari' : 'sangat kecil' }}
                                                    @elseif ($statusPrediksi === 'data_belum_cukup')
                                                        {{ $item['kategori']['nama'] ?? 'Produk' }} · Masuk daftar karena stok &lt;= min.
                                                    @elseif ($statusPrediksi === 'pemakaian_nol')
                                                        {{ $item['kategori']['nama'] ?? 'Produk' }} · Masuk daftar karena stok &lt;= min.
                                                    @elseif ($statusPrediksi === 'riwayat_kurang_30_hari')
                                                        {{ $item['kategori']['nama'] ?? 'Produk' }} · {{ $item['keterangan_basis'] }}
                                                    @else
                                                        {{ $item['kategori']['nama'] ?? 'Produk' }} · Rata keluar {{ number_format((float) ($item['rata_harian'] ?? 0), 1, ',', '.') }}/hari
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="px-4 py-3.5 font-bold text-[#0B1405] okcek-tabular whitespace-nowrap">
                                                {{ $stokKini }} / {{ $stokMin }} {{ $satuan }}
                                            </td>
                                            <td class="px-4 py-3.5 text-xs font-semibold text-[#0B1405] okcek-tabular whitespace-nowrap">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span
                                                        class="h-1.5 w-1.5 shrink-0 rounded-full {{ $urgensi === 'kritis' || $isDiBawahMin ? 'bg-[#0B1405]' : ($hasOutlier ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]') }}"
                                                        aria-hidden="true"
                                                    ></span>
                                                    <span>{{ $estimasiLabel }}</span>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3.5 text-xs text-[#1F3D0D] okcek-tabular">
                                                {{ $dasarHitungan }}
                                            </td>
                                            <td class="pl-4 pr-5 py-3.5 text-right okcek-tabular whitespace-nowrap">
                                                @if ($saranBeli > 0)
                                                    <span class="font-bold text-[#0B1405]">
                                                        +{{ $saranBeli }} {{ $satuan }}
                                                    </span>
                                                    @if ($hasOutlier)
                                                        <span class="text-xs font-medium text-[#4A7C0E]">(opsional)</span>
                                                    @endif
                                                @else
                                                    <span class="text-xs font-medium text-[#4A7C0E]">0 {{ $satuan }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Komponen Slide-Over Drawer Catat Cepat (Mode Masuk Belanja) --}}
    <x-catat-cepat-drawer
        :produk-options="$produkOptions"
        default-tipe="masuk"
    />
@endsection
