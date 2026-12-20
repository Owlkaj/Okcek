@extends('layouts.app')

@section('title', 'Dasbor Pemilik')

@section('content')
    @php
        $bulanId = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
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

        $maxGrafik = 0;
        $totalGrafik = 0;
        $outlierBars = [];
        foreach ($grafikKeluar30Hari as $bar) {
            $val = (int) ($bar['total_keluar'] ?? 0);
            $totalGrafik += $val;
            if ($val > $maxGrafik) {
                $maxGrafik = $val;
            }
            if (! empty($bar['is_outlier'])) {
                $outlierBars[] = $bar;
            }
        }
        $chartScaleMax = $maxGrafik > 0 ? $maxGrafik : 10;
        $chartScaleMid = (int) ceil($chartScaleMax / 2);
        $topOutlierBar = null;
        foreach ($outlierBars as $ob) {
            if ($topOutlierBar === null || (int) $ob['total_keluar'] > (int) $topOutlierBar['total_keluar']) {
                $topOutlierBar = $ob;
            }
        }

        $grafikCount = count($grafikKeluar30Hari);
        $tickIndices = $grafikCount >= 30 ? [0, 7, 14, 21, 29] : array_keys($grafikKeluar30Hari);
        foreach ($grafikKeluar30Hari as $idx => $bar) {
            if (! empty($bar['is_outlier']) && ! in_array($idx, $tickIndices, true)) {
                $tickIndices[] = $idx;
            }
        }
        sort($tickIndices);
    @endphp

    <div class="space-y-6">
        {{-- Top Bar: Judul, Pencarian Cepat & + Catat Stok --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">Dasbor Pemilik</h1>
                <p class="text-sm text-[#1F3D0D]">
                    {{ filled($namaTokoAktif ?? null) ? $namaTokoAktif : 'Okcek Inventaris UMKM' }} · Prediksi stok aktif 30 hari terakhir
                </p>
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <form method="GET" action="{{ route('pemilik.dasbor') }}" class="flex items-center gap-2">
                    <label for="dasbor-search" class="sr-only">Cari nama produk atau pemasok</label>
                    <input
                        id="dasbor-search"
                        type="search"
                        name="q"
                        value="{{ $q }}"
                        placeholder="Cari nama produk atau pemasok..."
                        class="min-h-[44px] w-full sm:w-64 rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/70"
                    >
                    <button
                        type="submit"
                        data-motion-press
                        class="min-h-[44px] shrink-0 rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                    >
                        Cari
                    </button>
                    @if ($q !== '')
                        <a
                            href="{{ route('pemilik.dasbor') }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-[#4A7C0E]/25 bg-white px-3 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Reset
                        </a>
                    @endif
                </form>

                <button
                    type="button"
                    data-motion-press
                    data-catat-cepat-trigger
                    data-catat-mode="global"
                    data-catat-tipe="masuk"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                >
                    + Catat Stok
                </button>
            </div>
        </div>

        {{-- Baris 4 Kartu KPI (grid-cols-2 lg:grid-cols-4, angka tabular-nums) --}}
        <section aria-label="Ringkasan indikator stok toko" class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">
            {{-- KPI 1: Total Produk Aktif --}}
            <article data-gsap="kpi-card" class="okcek-card rounded-2xl p-4 sm:p-5 space-y-1.5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-[#4A7C0E]">
                    TOTAL PRODUK AKTIF
                </p>
                <p class="text-2xl sm:text-[28px] sm:leading-[34px] font-bold text-[#0B1405] okcek-tabular">
                    {{ $kpi['total_produk_aktif'] }}
                </p>
                <p class="text-xs text-[#4A7C0E] okcek-tabular">
                    {{ $kpi['total_kategori'] }} kategori · {{ $kpi['total_supplier'] }} pemasok aktif
                </p>
            </article>

            {{-- KPI 2: Di Bawah Minimum --}}
            <article data-gsap="kpi-card" class="okcek-card rounded-2xl p-4 sm:p-5 space-y-1.5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-[#4A7C0E]">
                    DI BAWAH MINIMUM
                </p>
                <p class="text-2xl sm:text-[28px] sm:leading-[34px] font-bold text-[#0B1405] okcek-tabular">
                    {{ $kpi['jumlah_di_bawah_minimum'] }}
                </p>
                <p class="inline-flex items-center gap-1.5 text-xs font-medium text-[#1F3D0D]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#0B1405]" aria-hidden="true"></span>
                    <span>Stok &lt;= stok minimum</span>
                </p>
            </article>

            {{-- KPI 3: Habis <= 7 Hari --}}
            <article data-gsap="kpi-card" class="okcek-card rounded-2xl p-4 sm:p-5 space-y-1.5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-[#4A7C0E]">
                    HABIS &lt;= 7 HARI
                </p>
                <p class="text-2xl sm:text-[28px] sm:leading-[34px] font-bold text-[#0B1405] okcek-tabular">
                    {{ $kpi['jumlah_habis_segera'] }}
                </p>
                <p class="inline-flex items-center gap-1.5 text-xs font-medium text-[#1F3D0D] okcek-tabular">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                    <span>{{ $kpi['jumlah_kritis'] }} kritis · {{ $kpi['jumlah_waspada'] }} waspada</span>
                </p>
            </article>

            {{-- KPI 4: Perlu Belanja Minggu Ini (Kartu Gelap bg-dark-header) --}}
            <article
                data-gsap="kpi-card"
                class="relative overflow-hidden rounded-2xl border border-[#1F3D0D] bg-[#0B1405] bg-cover bg-center p-4 sm:p-5 space-y-1.5 text-[#EAFED6]"
                style="background-image: url('{{ asset('assets/backgrounds/bg-dark-header.png') }}');"
            >
                <div class="pointer-events-none absolute inset-0 bg-[#0B1405]/35" aria-hidden="true"></div>
                <div class="relative z-10 space-y-1.5">
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-[#EAFED6]/80">
                        PERLU BELANJA MINGGU INI
                    </p>
                    <p class="text-2xl sm:text-[28px] sm:leading-[34px] font-bold text-[#C7F45B] okcek-tabular">
                        {{ $kpi['total_unit_perlu_belanja'] }} unit
                    </p>
                    <p class="text-xs text-[#EAFED6]/85 okcek-tabular">
                        {{ $kpi['total_produk_perlu_belanja'] }} produk di {{ $kpi['jumlah_pemasok_perlu_belanja'] }} pemasok (7 hari)
                    </p>
                </div>
            </article>
        </section>

        {{-- Banner Sorotan Pistachio atau Status Aman --}}
        @if ($sorotanUtama !== null)
            <section
                data-gsap="highlight-banner"
                class="rounded-2xl border border-[#4A7C0E]/35 p-5 sm:p-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
                style="background-color: #EAFED6; background-image: linear-gradient(rgba(199, 244, 91, 0.52), rgba(199, 244, 91, 0.52));"
            >
                <div class="space-y-1.5">
                    <p class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#1F3D0D]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#0B1405]" aria-hidden="true"></span>
                        <span>
                            {{ $sorotanUtama['sisa_hari'] !== null
                                ? 'BUTUH TINDAKAN HARI INI · BASIS 30 HARI'
                                : 'PERLU RESTOK SEGERA · DI BAWAH MINIMUM' }}
                        </span>
                    </p>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0B1405] okcek-tabular">
                        @if ($sorotanUtama['sisa_hari'] !== null)
                            {{ $sorotanUtama['nama'] }} — Sisa {{ $sorotanUtama['label_sisa_hari'] }} (stok kini {{ $sorotanUtama['stok_saat_ini'] }} {{ $sorotanUtama['satuan'] }})
                        @else
                            {{ $sorotanUtama['nama'] }} — Di bawah batas minimum (stok kini {{ $sorotanUtama['stok_saat_ini'] }} {{ $sorotanUtama['satuan'] }})
                        @endif
                    </h2>
                    <p class="text-xs sm:text-[13px] leading-5 text-[#1F3D0D] okcek-tabular">
                        {{ $sorotanUtama['keterangan_basis'] }} (batas min. {{ $sorotanUtama['stok_minimum'] }} {{ $sorotanUtama['satuan'] }}).
                        @if ($sorotanUtama['saran_beli'] > 0)
                            Disarankan pesan +{{ $sorotanUtama['saran_beli'] }} {{ $sorotanUtama['satuan'] }}{{ ! empty($sorotanUtama['outlier']['terdeteksi']) ? ' (opsional)' : '' }} ke {{ $sorotanUtama['supplier']['nama'] ?? 'pemasok terkait' }}.
                        @endif
                    </p>
                </div>

                <a
                    href="{{ route('pemilik.daftar-belanja') }}"
                    data-motion-press
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-xl bg-[#0B1405] px-5 py-2.5 text-xs sm:text-sm font-bold text-[#EAFED6] transition-colors hover:bg-[#1F3D0D]"
                >
                    <span>Buka Daftar Belanja</span>
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </section>
        @else
            <section
                data-gsap="highlight-banner"
                class="okcek-card rounded-2xl p-5 sm:p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <p class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#4A7C0E]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#4A7C0E]" aria-hidden="true"></span>
                        <span>SEMUA STOK AMAN</span>
                    </p>
                    <h2 class="text-base sm:text-lg font-bold text-[#0B1405]">
                        {{ $kpi['total_produk_aktif'] > 0
                            ? 'Belum ada barang yang mendesak untuk dibeli hari ini'
                            : 'Belum ada data produk untuk diprediksi' }}
                    </h2>
                    <p class="text-xs sm:text-[13px] text-[#4A7C0E]">
                        {{ $kpi['total_produk_aktif'] > 0
                            ? 'Seluruh produk berada di atas batas minimum dan estimasi aman untuk 7 hari ke depan.'
                            : 'Tambahkan produk di Master Data lalu catat barang masuk/keluar agar prediksi 30 hari mulai berjalan.' }}
                    </p>
                </div>

                <a
                    href="{{ $kpi['total_produk_aktif'] > 0 ? route('pemilik.daftar-belanja') : route('pemilik.master-data') }}"
                    data-motion-press
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                >
                    {{ $kpi['total_produk_aktif'] > 0 ? 'Buka Daftar Belanja' : '+ Kelola Master Data' }}
                </a>
            </section>
        @endif

        {{-- Grid Analitik 2 Kolom: Grafik Keluar 30 Hari + Ringkasan Daftar Belanja --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-stretch">
            {{-- Kiri: Grafik Pergerakan Barang Keluar 30 Hari Terakhir --}}
            <section class="lg:col-span-7 okcek-card rounded-2xl p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="space-y-0.5">
                        <h2 class="text-base font-bold text-[#0B1405]">
                            Pergerakan Barang Keluar 30 Hari Terakhir
                        </h2>
                        <p class="text-xs text-[#4A7C0E] okcek-tabular">
                            Total barang keluar harian (30 hari)
                            @if (count($outlierBars) > 0)
                                · {{ count($outlierBars) }} hari lonjakan terdeteksi
                            @endif
                        </p>
                    </div>

                    @if ($topOutlierBar !== null)
                        <p class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1F3D0D] okcek-tabular">
                            <span class="h-2 w-2 rounded-full bg-[#8FD728] border border-[#0B1405]" aria-hidden="true"></span>
                            <span>
                                {{ $formatTglShort($topOutlierBar['tanggal']) }}: {{ $topOutlierBar['total_keluar'] }} unit (Lonjakan)
                            </span>
                        </p>
                    @endif
                </div>

                {{-- Area Batang Vertikal Murni Cyber Lime --}}
                <div class="space-y-2 pt-2">
                    <div class="flex items-stretch gap-3">
                        {{-- Sumbu Y --}}
                        <div class="flex h-[180px] flex-col justify-between text-right text-[11px] font-medium text-[#4A7C0E] okcek-tabular select-none">
                            <span>{{ $chartScaleMax }}</span>
                            <span>{{ $chartScaleMid }}</span>
                            <span>0</span>
                        </div>

                        {{-- 30 Batang Harian --}}
                        <div
                            class="flex-1 grid h-[180px] items-end gap-1 border-b border-[#4A7C0E]/25 pb-0.5"
                            style="grid-template-columns: repeat({{ max(1, $grafikCount) }}, minmax(0, 1fr));"
                            role="img"
                            aria-label="Grafik pergerakan barang keluar selama 30 hari terakhir"
                        >
                            @foreach ($grafikKeluar30Hari as $idx => $bar)
                                @php
                                    $val = (int) ($bar['total_keluar'] ?? 0);
                                    $isLonjakan = ! empty($bar['is_outlier']);
                                    $pct = $val > 0 ? max(8, (int) round(($val / $chartScaleMax) * 100)) : 2;
                                    if ($isLonjakan) {
                                        $barColorClass = 'bg-[#C7F45B] border border-[#0B1405]';
                                    } elseif ($val === 0) {
                                        $barColorClass = 'bg-[#4A7C0E]/20';
                                    } elseif ($idx % 3 === 0) {
                                        $barColorClass = 'bg-[#8FD728]';
                                    } elseif ($idx % 3 === 1) {
                                        $barColorClass = 'bg-[#4A7C0E]';
                                    } else {
                                        $barColorClass = 'bg-[#1F3D0D]';
                                    }
                                @endphp
                                <div class="flex h-full items-end">
                                    <div
                                        data-gsap="chart-bar"
                                        title="{{ $bar['label_tanggal'] }}: {{ $val }} unit{{ $isLonjakan ? ' (Lonjakan)' : '' }}"
                                        style="height: {{ $pct }}%;"
                                        class="w-full rounded-t-sm {{ $barColorClass }}"
                                    ></div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Sumbu X (Label Tanggal Terpilih + Penanda Lonjakan *) --}}
                    <div class="pl-8 flex items-center justify-between gap-2 text-[10.5px] font-medium text-[#4A7C0E] okcek-tabular">
                        @foreach ($tickIndices as $tickIdx)
                            @php $tickBar = $grafikKeluar30Hari[$tickIdx] ?? null; @endphp
                            @if ($tickBar)
                                <span class="{{ ! empty($tickBar['is_outlier']) ? 'font-bold text-[#0B1405]' : '' }}">
                                    {{ $tickBar['label_tanggal'] }}{{ ! empty($tickBar['is_outlier']) ? '*' : '' }}
                                </span>
                            @endif
                        @endforeach
                    </div>

                    @if ($totalGrafik === 0)
                        <p class="text-center text-xs text-[#4A7C0E] pt-1">
                            Belum ada transaksi barang keluar tercatat dalam 30 hari terakhir.
                        </p>
                    @endif
                </div>
            </section>

            {{-- Kanan: Ringkasan Daftar Belanja per Pemasok (Maks 3 Pemasok) --}}
            <section class="lg:col-span-5 okcek-card rounded-2xl p-5 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="space-y-0.5">
                        <h2 class="text-base font-bold text-[#0B1405]">
                            Ringkasan Daftar Belanja per Pemasok
                        </h2>
                        <p class="text-xs text-[#4A7C0E]">
                            Untuk kebutuhan 7 hari ke depan
                        </p>
                    </div>

                    @if (count($ringkasanBelanja) > 0)
                        <div class="space-y-2.5">
                            @foreach ($ringkasanBelanja as $grup)
                                <article class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/75 p-3.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-[13px] font-bold text-[#0B1405]">
                                            {{ $grup['supplier']['nama'] ?? 'Tanpa Pemasok' }}
                                        </h3>
                                        <span class="text-[11px] font-semibold text-[#4A7C0E] okcek-tabular">
                                            {{ $grup['jumlah_produk'] }} produk
                                        </span>
                                    </div>

                                    <div class="space-y-1">
                                        @foreach (array_slice($grup['items'], 0, 3) as $item)
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <span class="min-w-0 truncate text-[#1F3D0D] okcek-tabular">
                                                    {{ $item['nama'] }} · Stok {{ $item['stok_saat_ini'] }} ·
                                                    {{ $item['status_prediksi'] === 'data_belum_cukup' ? 'Batas min.' : $item['label_sisa_hari'] }}{{ ! empty($item['outlier']['terdeteksi']) ? ' (Lonjakan)' : '' }}
                                                </span>
                                                <span class="shrink-0 font-bold text-[#0B1405] okcek-tabular">
                                                    +{{ $item['saran_beli'] }} {{ $item['satuan'] }}
                                                </span>
                                            </div>
                                        @endforeach

                                        @if (count($grup['items']) > 3)
                                            <p class="text-[11px] font-medium text-[#4A7C0E] okcek-tabular">
                                                +{{ count($grup['items']) - 3 }} produk lainnya di pemasok ini
                                            </p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-[#4A7C0E]/20 bg-[#EAFED6]/45 px-4 py-8 text-center space-y-1.5">
                            <p class="text-xs font-bold text-[#0B1405]">Semua stok aman untuk 7 hari</p>
                            <p class="text-xs text-[#4A7C0E]">
                                Belum ada produk yang perlu dipesan ke pemasok dalam 7 hari ke depan.
                            </p>
                        </div>
                    @endif
                </div>

                <a
                    href="{{ route('pemilik.daftar-belanja') }}"
                    data-motion-press
                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-[#8FD728] px-4 text-xs sm:text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                >
                    <span>Lihat Semua Daftar Belanja</span>
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </section>
        </div>

        {{-- Tabel Prediksi Stok Habis (30 Hari Terakhir) Desktop + Kartu Ringkas Mobile --}}
        <section data-gsap="reveal" class="space-y-3">
            {{-- Header Mobile (Layar 08) --}}
            <div class="flex items-center justify-between gap-2 sm:hidden">
                <h2 class="text-base font-bold text-[#0B1405]">Prediksi Habis Terdekat</h2>
                <a
                    href="{{ route('stok.index') }}"
                    class="inline-flex min-h-[44px] items-center gap-1.5 px-2 text-xs font-bold text-[#1F3D0D] hover:text-[#0B1405] okcek-tabular"
                >
                    <span>{{ $kpi['total_produk_aktif'] }} Produk</span>
                    <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>

            {{-- Desktop Table (>= 640px) --}}
            <div class="hidden sm:block okcek-card rounded-2xl overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#4A7C0E]/20 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-[#0B1405]">
                            Prediksi Stok Habis (30 Hari Terakhir)
                        </h2>
                        <p class="text-xs text-[#4A7C0E]">
                            Diperbarui otomatis setiap ada transaksi barang masuk atau keluar
                            @if ($q !== '')
                                · Hasil pencarian "{{ $q }}" ({{ count($prediksiList) }} produk)
                            @endif
                        </p>
                    </div>
                </div>

                @if (count($prediksiList) === 0)
                    <div class="px-6 py-12 text-center space-y-3">
                        <svg class="mx-auto h-9 w-9 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                            <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        </svg>
                        <p class="text-sm font-bold text-[#0B1405]">
                            {{ $q !== '' ? 'Produk tidak ditemukan' : 'Belum ada produk terdaftar' }}
                        </p>
                        <p class="text-xs text-[#4A7C0E]">
                            {{ $q !== ''
                                ? 'Tidak ada nama produk, kategori, atau pemasok yang cocok dengan kata kunci pencarian Anda.'
                                : 'Tambahkan produk terlebih dahulu di Master Data untuk melihat prediksi stok.' }}
                        </p>
                        <div>
                            <a
                                href="{{ $q !== '' ? route('pemilik.dasbor') : route('pemilik.master-data') }}"
                                data-motion-press
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                            >
                                {{ $q !== '' ? 'Reset Pencarian' : '+ Buka Master Data' }}
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto" data-lenis-prevent>
                        <table class="w-full min-w-[820px] text-left text-sm">
                            <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                                <tr>
                                    <th scope="col" class="px-4 py-3.5">Produk &amp; Pemasok</th>
                                    <th scope="col" class="px-4 py-3.5">Stok / Min</th>
                                    <th scope="col" class="px-4 py-3.5">Rata Keluar</th>
                                    <th scope="col" class="px-4 py-3.5">Estimasi Sisa Hari &amp; Keterangan</th>
                                    <th scope="col" class="px-4 py-3.5">Status</th>
                                    <th scope="col" class="px-4 py-3.5 text-right">Saran Beli (7 Hr)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#4A7C0E]/15">
                                @foreach ($prediksiList as $item)
                                    @php
                                        $hasOutlier = ! empty($item['outlier']['terdeteksi']);
                                        $urgensi = (string) ($item['status_urgensi'] ?? 'aman');
                                        $statusPrediksi = (string) ($item['status_prediksi'] ?? 'normal');
                                        $isDiBawahMin = ! empty($item['is_di_bawah_minimum']);

                                        if ($urgensi === 'kritis') {
                                            $statusUtama = 'Kritis';
                                            $dotColor = 'bg-[#0B1405]';
                                            $statusTextClass = 'text-[#0B1405] font-bold';
                                        } elseif ($hasOutlier) {
                                            $statusUtama = 'Lonjakan sekali';
                                            $dotColor = 'bg-[#8FD728]';
                                            $statusTextClass = 'text-[#1F3D0D] font-semibold';
                                        } elseif ($urgensi === 'waspada') {
                                            $statusUtama = 'Waspada';
                                            $dotColor = 'bg-[#8FD728]';
                                            $statusTextClass = 'text-[#1F3D0D] font-semibold';
                                        } elseif ($urgensi === 'di_bawah_min') {
                                            $statusUtama = 'Di bawah min.';
                                            $dotColor = 'bg-[#0B1405]';
                                            $statusTextClass = 'text-[#0B1405] font-bold';
                                        } else {
                                            $statusUtama = 'Aman';
                                            $dotColor = 'bg-[#4A7C0E]';
                                            $statusTextClass = 'text-[#4A7C0E] font-semibold';
                                        }

                                        $outlierTanggalShort = $hasOutlier ? $formatTglShort($item['outlier']['tanggal'] ?? null) : '';
                                        $sisaTanpaOutlier = $item['outlier']['sisa_hari_tanpa_outlier'] ?? null;
                                    @endphp
                                    <tr data-motion-row class="transition-colors hover:bg-[#EAFED6]/35">
                                        <td class="px-4 py-3.5">
                                            <p class="font-semibold text-[#0B1405]">{{ $item['nama'] }}</p>
                                            <p class="text-xs text-[#4A7C0E]">
                                                {{ $item['supplier']['nama'] ?? '-' }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-3.5 font-bold text-[#0B1405] okcek-tabular whitespace-nowrap">
                                            {{ $item['stok_saat_ini'] }} / {{ $item['stok_minimum'] }} {{ $item['satuan'] }}
                                        </td>
                                        <td class="px-4 py-3.5 text-[#1F3D0D] okcek-tabular whitespace-nowrap">
                                            @if ($item['rata_harian'] === null)
                                                —
                                            @else
                                                {{ number_format((float) $item['rata_harian'], 1, ',', '.') }} / hr
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 okcek-tabular">
                                            <p class="font-bold {{ $statusPrediksi === 'pemakaian_nol' ? 'text-[#4A7C0E]' : 'text-[#0B1405]' }}">
                                                {{ $item['label_sisa_hari'] }}
                                            </p>
                                            @if ($hasOutlier)
                                                <p class="text-xs text-[#4A7C0E]">
                                                    Tanpa lonjakan{{ $outlierTanggalShort !== '' ? ' ' . $outlierTanggalShort : '' }}:
                                                    {{ $sisaTanpaOutlier !== null ? '~' . number_format((float) $sisaTanpaOutlier, 1, ',', '.') . ' hari' : 'pemakaian sangat kecil' }}
                                                </p>
                                            @else
                                                <p class="text-xs text-[#4A7C0E]">
                                                    {{ $item['keterangan_basis'] }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-xs">
                                            <span class="inline-flex items-center gap-1.5 {{ $statusTextClass }}">
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
                                                <span>{{ $statusUtama }}</span>
                                            </span>
                                            @if ($isDiBawahMin && $statusUtama !== 'Di bawah min.')
                                                <span class="block pl-3 text-[11px] font-semibold text-[#0B1405]">
                                                    Di bawah min.
                                                </span>
                                            @elseif ($urgensi === 'waspada' && $hasOutlier)
                                                <span class="block pl-3 text-[11px] text-[#4A7C0E]">
                                                    Habis &lt;= 7 hr
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-right okcek-tabular whitespace-nowrap">
                                            @if ((int) $item['saran_beli'] > 0)
                                                <span class="font-bold text-[#0B1405]">
                                                    {{ $item['saran_beli'] }} {{ $item['satuan'] }}
                                                </span>
                                                @if (in_array($statusPrediksi, ['data_belum_cukup', 'pemakaian_nol'], true))
                                                    <span class="text-xs font-medium text-[#4A7C0E]">(min.)</span>
                                                @elseif ($hasOutlier)
                                                    <span class="text-xs font-medium text-[#4A7C0E]">(opsional)</span>
                                                @endif
                                            @else
                                                <span class="text-xs font-medium text-[#4A7C0E]">0 (tidak perlu)</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Kartu Ringkas Mobile (< 640px, Layar 08) --}}
            <div class="grid gap-3 sm:hidden">
                @forelse ($prediksiList as $item)
                    @php
                        $hasOutlier = ! empty($item['outlier']['terdeteksi']);
                        $urgensi = (string) ($item['status_urgensi'] ?? 'aman');
                        $statusPrediksi = (string) ($item['status_prediksi'] ?? 'normal');
                        $isDiBawahMin = ! empty($item['is_di_bawah_minimum']);
                        $outlierTanggalShort = $hasOutlier ? $formatTglShort($item['outlier']['tanggal'] ?? null) : '';
                        $sisaTanpaOutlier = $item['outlier']['sisa_hari_tanpa_outlier'] ?? null;
                    @endphp
                    <article class="okcek-card rounded-2xl p-4 space-y-1.5">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-bold text-[#0B1405]">
                                {{ $item['nama'] }}{{ $hasOutlier ? ' · Lonjakan sekali' : '' }}
                            </h3>
                            <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-bold okcek-tabular {{ $statusPrediksi === 'data_belum_cukup' || $statusPrediksi === 'pemakaian_nol' ? 'text-[#4A7C0E]' : 'text-[#0B1405]' }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $urgensi === 'kritis' || $isDiBawahMin ? 'bg-[#0B1405]' : ($urgensi === 'waspada' || $hasOutlier ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]') }}"
                                    aria-hidden="true"
                                ></span>
                                <span>{{ $item['label_sisa_hari'] }}</span>
                            </span>
                        </div>

                        <p class="text-xs text-[#4A7C0E] okcek-tabular">
                            @if ($hasOutlier)
                                Lonjakan sekali{{ $outlierTanggalShort !== '' ? ' (' . $outlierTanggalShort . ')' : '' }} · Tanpa lonjakan {{ $sisaTanpaOutlier !== null ? '~' . number_format((float) $sisaTanpaOutlier, 1, ',', '.') . ' hr' : 'sangat kecil' }}
                            @elseif ($statusPrediksi === 'riwayat_kurang_30_hari')
                                {{ $item['keterangan_basis'] }} · Stok {{ $item['stok_saat_ini'] }}/{{ $item['stok_minimum'] }}
                            @elseif ($statusPrediksi === 'data_belum_cukup')
                                Stok {{ $item['stok_saat_ini'] }} / Min {{ $item['stok_minimum'] }} · Pakai batas min.
                            @else
                                Stok {{ $item['stok_saat_ini'] }} / Min {{ $item['stok_minimum'] }} · {{ $item['supplier']['nama'] ?? '-' }}
                            @endif
                        </p>

                        @if ($isDiBawahMin || (int) $item['saran_beli'] > 0)
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs okcek-tabular">
                                <span class="font-semibold {{ $isDiBawahMin ? 'text-[#0B1405]' : 'text-[#4A7C0E]' }}">
                                    {{ $isDiBawahMin ? 'Di bawah min.' : ucfirst($urgensi) }}
                                </span>
                                @if ((int) $item['saran_beli'] > 0)
                                    <span class="font-bold text-[#0B1405]">
                                        Saran beli: {{ $item['saran_beli'] }} {{ $item['satuan'] }}{{ $hasOutlier ? ' (opsional)' : (in_array($statusPrediksi, ['data_belum_cukup', 'pemakaian_nol'], true) ? ' (min.)' : '') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="okcek-card rounded-2xl px-5 py-8 text-center space-y-2">
                        <p class="text-sm font-bold text-[#0B1405]">
                            {{ $q !== '' ? 'Produk tidak ditemukan' : 'Belum ada produk terdaftar' }}
                        </p>
                        <p class="text-xs text-[#4A7C0E]">
                            {{ $q !== '' ? 'Ubah kata kunci pencarian Anda atau tampilkan semua produk.' : 'Tambahkan produk di Master Data untuk melihat prediksi stok.' }}
                        </p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Komponen Slide-Over Drawer Catat Cepat --}}
    <x-catat-cepat-drawer
        :produk-options="$produkOptions"
        default-tipe="masuk"
    />
@endsection
