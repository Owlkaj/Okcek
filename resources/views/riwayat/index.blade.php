@extends('layouts.app')

@section('title', 'Riwayat Transaksi dan Perubahan')

@section('content')
    @php
        $user = auth()->user();
        $isOwner = ($user?->isPemilik() ?? false) && $logPerubahanList !== null;

        $bulanId = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $formatTanggalId = static function (?\Illuminate\Support\Carbon $dt) use ($bulanId): string {
            if (! $dt) {
                return '-';
            }
            $local = $dt->copy()->timezone('Asia/Jakarta');

            return $local->format('d') . ' ' . ($bulanId[(int) $local->format('n')] ?? $local->format('M')) . ' ' . $local->format('Y');
        };
        $formatWaktuLog = static function (?\Illuminate\Support\Carbon $dt) use ($bulanId): string {
            if (! $dt) {
                return '-';
            }
            $local = $dt->copy()->timezone('Asia/Jakarta');

            return $local->format('d') . ' ' . ($bulanId[(int) $local->format('n')] ?? $local->format('M')) . ' ' . $local->format('H:i');
        };

        $rawSavedRowId = session('saved_row_id');
        $savedRowId = is_scalar($rawSavedRowId) && ! is_bool($rawSavedRowId) && ctype_digit((string) $rawSavedRowId)
            ? (int) $rawSavedRowId
            : null;

        $safeOldScalar = static function (string $key, mixed $fallback = ''): string {
            $raw = old($key);
            if (is_scalar($raw) && ! is_bool($raw)) {
                return (string) $raw;
            }

            return is_scalar($fallback) && ! is_bool($fallback) ? (string) $fallback : '';
        };

        $rawFormContext = old('_form_context');
        $rawEditId = old('_edit_id');
        $editId = is_scalar($rawEditId) && ! is_bool($rawEditId) && ctype_digit((string) $rawEditId)
            ? (string) $rawEditId
            : '';

        $isKoreksiError = $isOwner && $errors->any() && $rawFormContext === 'koreksi_transaksi' && $editId !== '';
        $isHapusError = $isOwner && $errors->any() && $rawFormContext === 'hapus_transaksi' && $editId !== '';

        $drawerProdukOptions = $produkList
            ->filter(fn ($produk): bool => (bool) ($produk->is_active ?? true))
            ->map(fn ($produk): array => [
                'id' => (int) $produk->id,
                'nama' => (string) $produk->nama,
                'satuan' => (string) $produk->satuan,
                'stok_saat_ini' => (int) $produk->stok_saat_ini,
                'kategori_nama' => '',
            ])->values()->all();

        $produkTerpilihAktif = $produkTerpilih !== null && (bool) ($produkTerpilih->is_active ?? true);
        $defaultDrawerProdukId = $produkTerpilihAktif
            ? (int) $produkTerpilih->id
            : (count($drawerProdukOptions) > 0 ? $drawerProdukOptions[0]['id'] : null);

        $satuanTerpilih = $produkTerpilih?->satuan ?? 'unit';
    @endphp

    <div class="space-y-6">
        {{-- Top Bar: Judul + Pilih Produk + Catat Transaksi --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">
                    {{ $isOwner ? 'Riwayat Transaksi & Perubahan' : 'Riwayat Transaksi Produk' }}
                </h1>
                <p class="text-sm text-[#1F3D0D]">
                    {{ $isOwner
                        ? 'Transaksi terbaru di atas beserta catatan koreksi khusus Pemilik Toko.'
                        : 'Catatan keluar-masuk barang per produk terurut terbaru di atas.' }}
                </p>
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                @if ($produkList->isNotEmpty())
                    <form method="GET" action="{{ route('riwayat.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tipe" value="{{ $tipe }}">
                        <label for="riwayat-produk-select" class="sr-only">Pilih produk</label>
                        <select
                            id="riwayat-produk-select"
                            name="produk_id"
                            data-lenis-prevent
                            onchange="this.form.submit()"
                            class="min-h-[44px] w-full sm:w-64 rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 text-sm font-semibold text-[#0B1405]"
                        >
                            @foreach ($produkList as $prod)
                                <option value="{{ $prod->id }}" @selected((int) $produkId === (int) $prod->id)>
                                    Produk: {{ $prod->nama }} ({{ $prod->satuan }}){{ (bool) ($prod->is_active ?? true) ? '' : ' (Diarsipkan)' }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if ($produkTerpilihAktif)
                        <button
                            type="button"
                            data-motion-press
                            data-catat-cepat-trigger
                            data-catat-mode="produk"
                            data-catat-tipe="masuk"
                            data-catat-produk-id="{{ $produkTerpilih->id }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                        >
                            + Catat Transaksi
                        </button>
                    @else
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            title="Produk diarsipkan tidak dapat menerima transaksi baru"
                            class="inline-flex min-h-[44px] shrink-0 cursor-not-allowed items-center justify-center rounded-xl border border-[#4A7C0E]/30 bg-[#EAFED6]/60 px-4 py-2.5 text-[13px] font-bold text-[#1F3D0D]/70"
                        >
                            + Catat Transaksi
                        </button>
                    @endif
                @endif
            </div>
        </div>

        @if ($produkTerpilih === null)
            {{-- Empty State Ketika Belum Ada Produk --}}
            <section class="okcek-card rounded-2xl px-6 py-12 text-center">
                <div class="mx-auto max-w-md space-y-3">
                    <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                    <h2 class="text-base font-bold text-[#0B1405]">Belum ada produk untuk ditampilkan riwayatnya</h2>
                    <p class="text-xs leading-5 text-[#4A7C0E]">
                        @if ($isOwner)
                            Tambahkan daftar produk di Master Data terlebih dahulu agar pencatatan dan riwayat transaksi dapat dipantau.
                        @else
                            Pemilik Toko belum menambahkan daftar produk. Hubungi Pemilik Toko untuk mulai mengisi data barang.
                        @endif
                    </p>
                    @if ($isOwner)
                        <div class="pt-1">
                            <a
                                href="{{ route('pemilik.master-data') }}"
                                data-motion-press
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                            >
                                + Buka Master Data Produk
                            </a>
                        </div>
                    @endif
                </div>
            </section>
        @else
            {{-- Strip Ringkas Produk Terpilih --}}
            @php
                $totalKeluar30h = (int) $produkTerpilih->getAttribute('total_keluar_30h');
                $saldoCocok = (bool) $produkTerpilih->getAttribute('saldo_cocok_ledger');
            @endphp
            <section class="okcek-card rounded-2xl px-5 py-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs sm:text-[13px] okcek-tabular">
                    @if (! $produkTerpilihAktif)
                        <span class="font-bold text-[#0B1405]">
                            (Diarsipkan)
                        </span>
                        <span class="text-xs font-medium text-[#1F3D0D]">
                            Produk diarsipkan, transaksi baru dinonaktifkan.
                        </span>
                    @endif
                    <span class="text-[#4A7C0E]">
                        Stok Saat Ini:
                        <strong class="ml-1 font-bold text-[#0B1405]">{{ $produkTerpilih->stok_saat_ini }} {{ $satuanTerpilih }}</strong>
                    </span>
                    <span class="text-[#4A7C0E]">
                        Stok Minimum:
                        <strong class="ml-1 font-bold text-[#0B1405]">{{ $produkTerpilih->stok_minimum }} {{ $satuanTerpilih }}</strong>
                    </span>
                    <span class="text-[#4A7C0E]">
                        Keluar 30 Hari:
                        <strong class="ml-1 font-bold text-[#0B1405]">{{ $totalKeluar30h }} {{ $satuanTerpilih }}</strong>
                    </span>
                </div>

                <div class="inline-flex items-center gap-2 text-xs font-semibold {{ $saldoCocok ? 'text-[#1F3D0D]' : 'text-[#0B1405]' }}">
                    <span
                        class="h-2 w-2 shrink-0 rounded-full {{ $saldoCocok ? 'bg-[#4A7C0E]' : 'bg-[#0B1405]' }}"
                        aria-hidden="true"
                    ></span>
                    <span>{{ $saldoCocok ? 'Saldo cocok dengan riwayat' : 'Saldo perlu dicek terhadap riwayat' }}</span>
                </div>
            </section>

            {{-- Konten Utama: Tabel Riwayat (+ Panel Riwayat Perubahan Khusus Pemilik) --}}
            <div class="grid gap-6 {{ $isOwner ? 'xl:grid-cols-12 items-start' : 'grid-cols-1' }}">
                {{-- Panel Kiri: Daftar Riwayat Transaksi Produk --}}
                <section
                    data-gsap="reveal"
                    class="{{ $isOwner ? 'xl:col-span-8' : '' }} okcek-card rounded-2xl overflow-hidden flex flex-col"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#4A7C0E]/20 px-5 py-4">
                        <h2 class="text-base font-bold text-[#0B1405]">Riwayat Transaksi Produk</h2>

                        <div class="flex items-center gap-2" role="group" aria-label="Filter tipe transaksi">
                            @foreach (['semua' => 'Semua', 'masuk' => 'Masuk', 'keluar' => 'Keluar'] as $tipeKey => $tipeLabel)
                                @php $isFilterActive = $tipe === $tipeKey; @endphp
                                <a
                                    href="{{ route('riwayat.index', ['produk_id' => $produkTerpilih->id, 'tipe' => $tipeKey]) }}"
                                    @if ($isFilterActive) aria-current="page" @endif
                                    class="inline-flex min-h-[44px] sm:min-h-[36px] items-center justify-center rounded-xl px-3.5 text-xs transition-colors {{ $isFilterActive ? 'bg-[#0B1405] font-bold text-[#EAFED6]' : 'border border-[#4A7C0E]/30 bg-white font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]' }}"
                                >
                                    {{ $tipeLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    @if ($transaksiList->isEmpty())
                        <div class="px-6 py-12 text-center space-y-3">
                            <svg class="mx-auto h-9 w-9 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                            </svg>
                            <p class="text-sm font-bold text-[#0B1405]">
                                {{ $tipe === 'semua' ? 'Belum ada transaksi untuk produk ini' : "Belum ada transaksi {$tipe} untuk produk ini" }}
                            </p>
                            <p class="text-xs text-[#4A7C0E]">
                                @if (! $produkTerpilihAktif)
                                    Produk ini sedang diarsipkan sehingga tidak dapat menerima transaksi baru.
                                @else
                                    {{ $tipe === 'semua' ? 'Mulai catat barang masuk atau keluar agar mutasi stok terekam rapi.' : 'Tampilkan semua tipe transaksi atau catat transaksi baru untuk produk ini.' }}
                                @endif
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                                @if ($tipe !== 'semua')
                                    <a
                                        href="{{ route('riwayat.index', ['produk_id' => $produkTerpilih->id, 'tipe' => 'semua']) }}"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                    >
                                        Tampilkan Semua
                                    </a>
                                @endif
                                @if ($produkTerpilihAktif)
                                    <button
                                        type="button"
                                        data-motion-press
                                        data-catat-cepat-trigger
                                        data-catat-mode="produk"
                                        data-catat-tipe="masuk"
                                        data-catat-produk-id="{{ $produkTerpilih->id }}"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                    >
                                        + Catat Transaksi
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        {{-- Tabel Desktop (>= 640px) --}}
                        <div class="hidden sm:block overflow-x-auto" data-lenis-prevent>
                            <table class="w-full min-w-[640px] text-left text-sm">
                                <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                                    <tr>
                                        <th scope="col" class="px-4 py-3.5">Tanggal</th>
                                        <th scope="col" class="px-4 py-3.5">Tipe</th>
                                        <th scope="col" class="px-4 py-3.5">Jumlah</th>
                                        <th scope="col" class="px-4 py-3.5">Pencatat &amp; Catatan</th>
                                        @if ($isOwner)
                                            <th scope="col" class="px-4 py-3.5 text-right">Aksi Pemilik</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#4A7C0E]/15">
                                    @foreach ($transaksiList as $tx)
                                        @php
                                            $isMasuk = $tx->tipe === 'masuk';
                                            $isSaved = $savedRowId !== null && $savedRowId === (int) $tx->id;
                                            $pencatat = $tx->pencatat;
                                            $pencatatNonaktif = $pencatat !== null && ! $pencatat->is_active;
                                            $sudahDikoreksi = (bool) $tx->getAttribute('sudah_dikoreksi');
                                            $tanggalLabel = $formatTanggalId($tx->tanggal);
                                        @endphp
                                        <tr
                                            data-motion-row
                                            @if ($isSaved) data-saved-row="true" @endif
                                            class="transition-colors hover:bg-[#EAFED6]/35"
                                        >
                                            <td class="px-4 py-3.5 whitespace-nowrap text-xs font-medium text-[#1F3D0D] okcek-tabular">
                                                {{ $tanggalLabel }}
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-xs font-semibold {{ $isMasuk ? 'text-[#4A7C0E]' : 'text-[#0B1405]' }}">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full {{ $isMasuk ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}"
                                                        aria-hidden="true"
                                                    ></span>
                                                    <span>{{ $isMasuk ? 'Masuk' : 'Keluar' }}</span>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap font-bold text-[#0B1405] okcek-tabular">
                                                {{ $isMasuk ? '+' : '−' }}{{ $tx->jumlah }} {{ $satuanTerpilih }}
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <p class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[13px] font-semibold text-[#0B1405]">
                                                    <span>{{ $pencatat?->nama ?? 'Pengguna' }}</span>
                                                    @if ($pencatatNonaktif)
                                                        <span class="text-xs font-medium text-[#4A7C0E]">(Nonaktif)</span>
                                                    @endif
                                                    @if ($sudahDikoreksi)
                                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-[#1F3D0D]">
                                                            <span class="h-1.5 w-1.5 rounded-full bg-[#4A7C0E]" aria-hidden="true"></span>
                                                            <span>Dikoreksi</span>
                                                        </span>
                                                    @endif
                                                </p>
                                                <p class="mt-0.5 text-xs text-[#4A7C0E]">
                                                    {{ $tx->catatan ?: 'Tanpa catatan tambahan' }}
                                                </p>
                                            </td>
                                            @if ($isOwner)
                                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            data-motion-press
                                                            data-koreksi-btn
                                                            data-update-url="{{ route('pemilik.transaksi.update', $tx) }}"
                                                            data-id="{{ $tx->id }}"
                                                            data-tipe="{{ $isMasuk ? 'Barang Masuk' : 'Barang Keluar' }}"
                                                            data-tanggal="{{ $tanggalLabel }}"
                                                            data-jumlah="{{ $tx->jumlah }}"
                                                            data-satuan="{{ $satuanTerpilih }}"
                                                            data-catatan="{{ $tx->catatan ?? '' }}"
                                                            class="inline-flex min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/30 bg-[#EAFED6] px-3 text-xs font-semibold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                                                        >
                                                            Koreksi
                                                        </button>

                                                        <button
                                                            type="button"
                                                            data-motion-press
                                                            data-hapus-btn
                                                            data-delete-url="{{ route('pemilik.transaksi.destroy', $tx) }}"
                                                            data-id="{{ $tx->id }}"
                                                            data-summary="{{ ($isMasuk ? '+' : '−') . $tx->jumlah . ' ' . $satuanTerpilih . ' pada ' . $tanggalLabel }}"
                                                            class="inline-flex min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/30 bg-white px-3 text-xs font-semibold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Kartu Mobile (< 640px) --}}
                        <div class="divide-y divide-[#4A7C0E]/15 sm:hidden">
                            @foreach ($transaksiList as $tx)
                                @php
                                    $isMasuk = $tx->tipe === 'masuk';
                                    $isSaved = $savedRowId !== null && $savedRowId === (int) $tx->id;
                                    $pencatat = $tx->pencatat;
                                    $pencatatNonaktif = $pencatat !== null && ! $pencatat->is_active;
                                    $sudahDikoreksi = (bool) $tx->getAttribute('sudah_dikoreksi');
                                    $tanggalLabel = $formatTanggalId($tx->tanggal);
                                @endphp
                                <article
                                    @if ($isSaved) data-saved-row="true" @endif
                                    class="p-4 space-y-2.5"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="space-y-0.5">
                                            <p class="text-xs font-medium text-[#4A7C0E] okcek-tabular">{{ $tanggalLabel }}</p>
                                            <p class="inline-flex items-center gap-1.5 text-xs font-bold {{ $isMasuk ? 'text-[#4A7C0E]' : 'text-[#0B1405]' }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $isMasuk ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}" aria-hidden="true"></span>
                                                <span>{{ $isMasuk ? 'Masuk' : 'Keluar' }}</span>
                                            </p>
                                        </div>

                                        <p class="text-base font-bold text-[#0B1405] okcek-tabular">
                                            {{ $isMasuk ? '+' : '−' }}{{ $tx->jumlah }} {{ $satuanTerpilih }}
                                        </p>
                                    </div>

                                    <div class="space-y-0.5">
                                        <p class="flex flex-wrap items-center gap-x-2 text-xs font-semibold text-[#0B1405]">
                                            <span>{{ $pencatat?->nama ?? 'Pengguna' }}</span>
                                            @if ($pencatatNonaktif)
                                                <span class="font-medium text-[#4A7C0E]">(Nonaktif)</span>
                                            @endif
                                            @if ($sudahDikoreksi)
                                                <span class="inline-flex items-center gap-1 font-bold text-[#1F3D0D]">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-[#4A7C0E]" aria-hidden="true"></span>
                                                    <span>Dikoreksi</span>
                                                </span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-[#4A7C0E]">
                                            {{ $tx->catatan ?: 'Tanpa catatan tambahan' }}
                                        </p>
                                    </div>

                                    @if ($isOwner)
                                        <div class="grid grid-cols-2 gap-2 pt-1">
                                            <button
                                                type="button"
                                                data-motion-press
                                                data-koreksi-btn
                                                data-update-url="{{ route('pemilik.transaksi.update', $tx) }}"
                                                data-id="{{ $tx->id }}"
                                                data-tipe="{{ $isMasuk ? 'Barang Masuk' : 'Barang Keluar' }}"
                                                data-tanggal="{{ $tanggalLabel }}"
                                                data-jumlah="{{ $tx->jumlah }}"
                                                data-satuan="{{ $satuanTerpilih }}"
                                                data-catatan="{{ $tx->catatan ?? '' }}"
                                                class="min-h-[44px] rounded-xl border border-[#4A7C0E]/30 bg-[#EAFED6] px-3 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                            >
                                                Koreksi
                                            </button>

                                            <button
                                                type="button"
                                                data-motion-press
                                                data-hapus-btn
                                                data-delete-url="{{ route('pemilik.transaksi.destroy', $tx) }}"
                                                data-id="{{ $tx->id }}"
                                                data-summary="{{ ($isMasuk ? '+' : '−') . $tx->jumlah . ' ' . $satuanTerpilih . ' pada ' . $tanggalLabel }}"
                                                class="min-h-[44px] rounded-xl border border-[#4A7C0E]/30 bg-white px-3 text-xs font-bold text-[#0B1405] hover:bg-[#EAFED6]"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($isOwner)
                        <div class="border-t border-[#4A7C0E]/15 px-5 py-4">
                            <p class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/55 px-4 py-3 text-xs leading-5 text-[#1F3D0D]">
                                Setiap koreksi atau hapus otomatis menghitung ulang saldo dan ditolak jika membuat stok menjadi negatif.
                            </p>
                        </div>
                    @endif
                </section>

                {{-- Panel Kanan: Riwayat Perubahan (KHUSUS PEMILIK, jangan dirender untuk Staf) --}}
                @if ($isOwner)
                    <aside
                        data-gsap="reveal"
                        aria-label="Riwayat perubahan transaksi khusus Pemilik Toko"
                        class="xl:col-span-4 okcek-card rounded-2xl overflow-hidden flex flex-col"
                    >
                        {{-- Header Gelap dengan Overlay Tipis agar Pola Kubus <= 0.14 dan Teks #EAFED6 Kontras Sempurna --}}
                        <div
                            class="okcek-bg-dark-header relative overflow-hidden bg-[#0B1405] bg-cover bg-center px-5 py-4 text-[#EAFED6]"
                        >
                            <div class="pointer-events-none absolute inset-0 bg-[#0B1405]/55" aria-hidden="true"></div>
                            <div class="relative z-10 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-base font-bold text-[#EAFED6]">Riwayat Perubahan</h2>
                                    <span class="text-[10.5px] font-bold uppercase tracking-[0.12em] text-[#C7F45B]">
                                        KHUSUS PEMILIK
                                    </span>
                                </div>
                                <p class="text-xs text-[#EAFED6]/80">
                                    Jejak perubahan permanen setiap koreksi/hapus transaksi
                                </p>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 space-y-3.5">
                            @forelse ($logPerubahanList as $log)
                                @php
                                    $sebelum = is_array($log->data_sebelum) ? $log->data_sebelum : [];
                                    $sesudah = is_array($log->data_sesudah) ? $log->data_sesudah : null;
                                    $isHapus = $log->aksi === 'hapus';

                                    $tipeTx = (string) ($sebelum['tipe'] ?? 'masuk');
                                    $tipePrefix = $tipeTx === 'masuk' ? 'Masuk' : 'Keluar';
                                    $tandaTx = $tipeTx === 'masuk' ? '+' : '−';

                                    $jumlahSebelum = (int) ($sebelum['jumlah'] ?? 0);
                                    $jumlahSesudah = $sesudah !== null ? (int) ($sesudah['jumlah'] ?? $jumlahSebelum) : null;
                                    $catatanSebelum = $sebelum['catatan'] ?? null;
                                    $catatanSesudah = $sesudah !== null ? ($sesudah['catatan'] ?? null) : null;

                                    $stokSebelum = isset($sebelum['stok_produk']) ? (int) $sebelum['stok_produk'] : null;
                                    $stokSesudah = ($sesudah !== null && isset($sesudah['stok_produk'])) ? (int) $sesudah['stok_produk'] : null;

                                    if ($isHapus) {
                                        $judulAksi = 'HAPUS TRANSAKSI';
                                        $selisihSaldo = $tipeTx === 'masuk' ? -$jumlahSebelum : $jumlahSebelum;
                                    } elseif ($jumlahSesudah !== null && $jumlahSesudah !== $jumlahSebelum) {
                                        $judulAksi = 'KOREKSI JUMLAH';
                                        $selisihSaldo = ($stokSebelum !== null && $stokSesudah !== null)
                                            ? ($stokSesudah - $stokSebelum)
                                            : 0;
                                    } else {
                                        $judulAksi = 'KOREKSI CATATAN';
                                        $selisihSaldo = 0;
                                    }

                                    $dampakSaldoLabel = match (true) {
                                        $selisihSaldo > 0 => "Saldo +{$selisihSaldo} {$satuanTerpilih}",
                                        $selisihSaldo < 0 => 'Saldo −' . abs($selisihSaldo) . " {$satuanTerpilih}",
                                        default => 'Saldo tetap',
                                    };
                                @endphp
                                <article class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/60 p-3.5 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 font-bold uppercase tracking-[0.06em] text-[#1F3D0D]">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $isHapus ? 'bg-[#0B1405]' : 'bg-[#8FD728]' }}" aria-hidden="true"></span>
                                            <span>{{ $judulAksi }}</span>
                                        </span>
                                        <span class="text-[11px] font-medium text-[#4A7C0E] okcek-tabular">
                                            {{ $formatWaktuLog($log->created_at) }}
                                        </span>
                                    </div>

                                    @if ($isHapus)
                                        <p class="font-bold text-[#0B1405] okcek-tabular">
                                            {{ $tipePrefix }} {{ $tandaTx }}{{ $jumlahSebelum }} {{ $satuanTerpilih }} → Dibatalkan
                                        </p>
                                    @elseif ($jumlahSesudah !== null && $jumlahSesudah !== $jumlahSebelum)
                                        <p class="font-bold text-[#0B1405] okcek-tabular">
                                            {{ $tipePrefix }} {{ $tandaTx }}{{ $jumlahSebelum }} {{ $satuanTerpilih }} → {{ $tandaTx }}{{ $jumlahSesudah }} {{ $satuanTerpilih }}
                                        </p>
                                        @if ($catatanSebelum !== $catatanSesudah)
                                            <p class="text-[11px] text-[#1F3D0D]">
                                                Catatan: "{{ $catatanSebelum ?? '' }}" → "{{ $catatanSesudah ?? '' }}"
                                            </p>
                                        @endif
                                    @else
                                        <p class="font-bold text-[#0B1405]">
                                            Catatan: "{{ $catatanSebelum ?? '' }}" → "{{ $catatanSesudah ?? '' }}"
                                        </p>
                                    @endif

                                    <p class="text-[#1F3D0D] okcek-tabular">
                                        Oleh: <strong class="font-semibold">{{ $log->pelaku?->nama ?? 'Pemilik' }}</strong> · {{ $dampakSaldoLabel }}
                                    </p>

                                    <p class="text-[#4A7C0E]">
                                        Alasan: {{ $log->alasan }}
                                    </p>
                                </article>
                            @empty
                                <div class="rounded-xl border border-[#4A7C0E]/20 bg-[#EAFED6]/35 px-4 py-6 text-center space-y-1.5">
                                    <p class="text-xs font-bold text-[#0B1405]">Belum ada riwayat perubahan</p>
                                    <p class="text-xs text-[#4A7C0E]">
                                        Koreksi atau penghapusan transaksi pada produk ini akan tercatat otomatis di sini.
                                    </p>
                                </div>
                            @endforelse

                            <div class="rounded-xl border border-[#4A7C0E]/30 bg-[#C7F45B]/40 px-4 py-3 text-xs leading-5 text-[#1F3D0D]">
                                Catatan perubahan bersifat permanen dan menyimpan kondisi sebelum serta sesudah koreksi untuk keamanan toko.
                            </div>
                        </div>
                    </aside>
                @endif
            </div>
        @endif
    </div>

    {{-- Drawer Catat Cepat --}}
    <x-catat-cepat-drawer
        :produk-options="$drawerProdukOptions"
        default-tipe="masuk"
        :default-produk-id="$defaultDrawerProdukId"
    />

    {{-- Modal Koreksi & Hapus Khusus Pemilik --}}
    @if ($isOwner && $produkTerpilih !== null)
        {{-- Modal Koreksi Transaksi (PATCH /pemilik/transaksi/{id}) --}}
        <x-modal
            id="modal-koreksi-transaksi"
            title="Koreksi Transaksi Stok"
            subtitle="Perbarui jumlah atau catatan transaksi. Saldo produk akan dihitung ulang secara otomatis."
            maxWidth="max-w-md"
            :open="$isKoreksiError"
        >
            <form
                id="form-koreksi-transaksi"
                method="POST"
                action="{{ $isKoreksiError ? url('/pemilik/transaksi/' . $editId) : '#' }}"
                class="space-y-4"
            >
                @csrf
                @method('PATCH')
                <input type="hidden" name="_form_context" value="koreksi_transaksi">
                <input type="hidden" id="koreksi-edit-id" name="_edit_id" value="{{ $isKoreksiError ? $editId : '' }}">
                <input type="hidden" id="koreksi-info-hidden" name="_tx_info" value="{{ $isKoreksiError ? $safeOldScalar('_tx_info') : '' }}">

                <p id="koreksi-info-label" class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/65 px-3.5 py-2.5 text-xs font-semibold text-[#1F3D0D] okcek-tabular">
                    {{ $isKoreksiError ? $safeOldScalar('_tx_info', 'Transaksi terpilih') : 'Transaksi terpilih' }}
                </p>

                <div class="space-y-1">
                    <label for="koreksi-jumlah" class="block text-xs font-semibold text-[#1F3D0D]">
                        Jumlah Baru (<span id="koreksi-satuan">{{ $satuanTerpilih }}</span>)
                    </label>
                    <input
                        id="koreksi-jumlah"
                        name="jumlah"
                        type="number"
                        min="1"
                        step="1"
                        required
                        data-modal-focus
                        value="{{ $isKoreksiError ? $safeOldScalar('jumlah') : '' }}"
                        aria-invalid="{{ $isKoreksiError && $errors->has('jumlah') ? 'true' : 'false' }}"
                        class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm font-bold text-[#0B1405] okcek-tabular {{ $isKoreksiError && $errors->has('jumlah') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >
                    @if ($isKoreksiError)
                        @error('jumlah')
                            <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div class="space-y-1">
                    <label for="koreksi-catatan" class="block text-xs font-semibold text-[#1F3D0D]">
                        Catatan Transaksi (Opsional)
                    </label>
                    <textarea
                        id="koreksi-catatan"
                        name="catatan"
                        rows="2"
                        maxlength="500"
                        aria-invalid="{{ $isKoreksiError && $errors->has('catatan') ? 'true' : 'false' }}"
                        class="w-full rounded-xl border bg-white px-3.5 py-2 text-sm text-[#0B1405] {{ $isKoreksiError && $errors->has('catatan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >{{ $isKoreksiError ? $safeOldScalar('catatan') : '' }}</textarea>
                    @if ($isKoreksiError)
                        @error('catatan')
                            <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div class="space-y-1">
                    <label for="koreksi-alasan" class="block text-xs font-semibold text-[#1F3D0D]">
                        Alasan Koreksi (Wajib untuk Riwayat Perubahan)
                    </label>
                    <textarea
                        id="koreksi-alasan"
                        name="alasan"
                        rows="2"
                        maxlength="500"
                        required
                        placeholder="Contoh: Salah hitung fisik saat terima faktur"
                        aria-invalid="{{ $isKoreksiError && $errors->has('alasan') ? 'true' : 'false' }}"
                        class="w-full rounded-xl border bg-white px-3.5 py-2 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isKoreksiError && $errors->has('alasan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >{{ $isKoreksiError ? $safeOldScalar('alasan') : '' }}</textarea>
                    @if ($isKoreksiError)
                        @error('alasan')
                            <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                    <button
                        type="button"
                        data-modal-close="modal-koreksi-transaksi"
                        class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        data-motion-press
                        data-modal-submit-btn
                        class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                    >
                        Simpan Koreksi
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Konfirmasi Hapus Transaksi (DELETE /pemilik/transaksi/{id}) --}}
        <x-modal
            id="modal-hapus-transaksi"
            title="Hapus Transaksi Stok"
            subtitle="Penghapusan akan menghitung ulang saldo stok dan dicatat permanen pada Riwayat Perubahan."
            maxWidth="max-w-md"
            :open="$isHapusError"
        >
            <form
                id="form-hapus-transaksi"
                method="POST"
                action="{{ $isHapusError ? url('/pemilik/transaksi/' . $editId) : '#' }}"
                class="space-y-4"
            >
                @csrf
                @method('DELETE')
                <input type="hidden" name="_form_context" value="hapus_transaksi">
                <input type="hidden" id="hapus-edit-id" name="_edit_id" value="{{ $isHapusError ? $editId : '' }}">
                <input type="hidden" id="hapus-summary-hidden" name="_tx_summary" value="{{ $isHapusError ? $safeOldScalar('_tx_summary') : '' }}">

                <div class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405]/30 bg-[#EAFED6]/45 p-3.5">
                    <span
                        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                        aria-hidden="true"
                    >!</span>
                    <p id="hapus-tx-summary" class="text-xs leading-5 text-[#1F3D0D] okcek-tabular">
                        {{ $isHapusError ? $safeOldScalar('_tx_summary', 'Apakah Anda yakin ingin menghapus transaksi ini?') : 'Apakah Anda yakin ingin menghapus transaksi ini?' }}
                    </p>
                </div>

                <div class="space-y-1">
                    <label for="hapus-alasan" class="block text-xs font-semibold text-[#1F3D0D]">
                        Alasan Penghapusan (Wajib untuk Riwayat Perubahan)
                    </label>
                    <textarea
                        id="hapus-alasan"
                        name="alasan"
                        rows="2"
                        maxlength="500"
                        required
                        data-modal-focus
                        placeholder="Contoh: Entri ganda oleh staf saat toko ramai"
                        aria-invalid="{{ $isHapusError && $errors->has('alasan') ? 'true' : 'false' }}"
                        class="w-full rounded-xl border bg-white px-3.5 py-2 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isHapusError && $errors->has('alasan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >{{ $isHapusError ? $safeOldScalar('alasan') : '' }}</textarea>
                    @if ($isHapusError)
                        @error('alasan')
                            <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                    <button
                        type="button"
                        data-modal-close="modal-hapus-transaksi"
                        class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        data-motion-press
                        data-modal-submit-btn
                        class="min-h-[44px] rounded-xl border-[1.5px] border-[#0B1405] bg-[#0B1405] px-5 text-xs font-bold text-[#EAFED6] transition-colors hover:bg-[#1F3D0D]"
                    >
                        Ya, Hapus Transaksi
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection

@if ($isOwner && $produkTerpilih !== null)
    @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const clearModalErrors = (form) => {
                form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
                    field.setAttribute('aria-invalid', 'false');
                    field.classList.remove('border-[1.5px]', 'border-[#0B1405]');
                    field.classList.add('border-[#4A7C0E]/35');
                });

                form.querySelectorAll('[data-modal-error]').forEach((errorEl) => {
                    errorEl.classList.add('hidden');
                });
            };

            const formKoreksi = document.getElementById('form-koreksi-transaksi');
            const koreksiEditId = document.getElementById('koreksi-edit-id');
            const koreksiInfoHidden = document.getElementById('koreksi-info-hidden');
            const koreksiInfoLabel = document.getElementById('koreksi-info-label');
            const koreksiJumlah = document.getElementById('koreksi-jumlah');
            const koreksiSatuan = document.getElementById('koreksi-satuan');
            const koreksiCatatan = document.getElementById('koreksi-catatan');
            const koreksiAlasan = document.getElementById('koreksi-alasan');

            document.querySelectorAll('[data-koreksi-btn]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formKoreksi) return;
                    clearModalErrors(formKoreksi);

                    const infoText = `${btn.dataset.tipe || 'Transaksi'} · ${btn.dataset.tanggal || ''}`;
                    formKoreksi.setAttribute('action', btn.dataset.updateUrl || '#');
                    if (koreksiEditId) koreksiEditId.value = btn.dataset.id || '';
                    if (koreksiInfoHidden) koreksiInfoHidden.value = infoText;
                    if (koreksiInfoLabel) koreksiInfoLabel.textContent = infoText;
                    if (koreksiJumlah) koreksiJumlah.value = btn.dataset.jumlah || '';
                    if (koreksiSatuan) koreksiSatuan.textContent = btn.dataset.satuan || 'unit';
                    if (koreksiCatatan) koreksiCatatan.value = btn.dataset.catatan || '';
                    if (koreksiAlasan) koreksiAlasan.value = '';

                    window.openOkcekModal?.('modal-koreksi-transaksi', btn);
                });
            });

            const formHapus = document.getElementById('form-hapus-transaksi');
            const hapusEditId = document.getElementById('hapus-edit-id');
            const hapusSummaryHidden = document.getElementById('hapus-summary-hidden');
            const hapusSummaryEl = document.getElementById('hapus-tx-summary');
            const hapusAlasan = document.getElementById('hapus-alasan');

            document.querySelectorAll('[data-hapus-btn]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formHapus) return;
                    clearModalErrors(formHapus);

                    const summaryText = `Hapus transaksi ${btn.dataset.summary || ''}? Saldo produk akan dihitung ulang otomatis.`;
                    formHapus.setAttribute('action', btn.dataset.deleteUrl || '#');
                    if (hapusEditId) hapusEditId.value = btn.dataset.id || '';
                    if (hapusSummaryHidden) hapusSummaryHidden.value = summaryText;
                    if (hapusSummaryEl) hapusSummaryEl.textContent = summaryText;
                    if (hapusAlasan) hapusAlasan.value = '';

                    window.openOkcekModal?.('modal-hapus-transaksi', btn);
                });
            });

            [formKoreksi, formHapus].forEach((modalForm) => {
                if (!modalForm) return;
                const btn = modalForm.querySelector('[data-modal-submit-btn]');
                const defaultText = btn?.textContent?.trim() || 'Simpan';
                modalForm.addEventListener('submit', () => {
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = 'Menyimpan...';
                    }
                });
                window.addEventListener('pageshow', (event) => {
                    if (event.persisted && btn) {
                        btn.disabled = false;
                        btn.textContent = defaultText;
                    }
                });
            });
        });
    </script>
@endpush
@endif
