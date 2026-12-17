@props([
    'produkOptions' => [],
    'defaultTipe' => 'masuk',
    'defaultProdukId' => null,
    'autoOpen' => false,
    'formContext' => 'catat_cepat',
])

@php
    $user = auth()->user();
    $pencatatNama = $user?->nama ?? 'Petugas Gudang';
    $isOwner = $user?->isPemilik() ?? false;

    $bulanId = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $nowJakarta = now('Asia/Jakarta');
    $todayIso = $nowJakarta->toDateString();
    $todayLabel = $nowJakarta->format('d') . ' ' . ($bulanId[(int) $nowJakarta->format('n')] ?? $nowJakarta->format('M')) . ' ' . $nowJakarta->format('Y');

    $normalizedOptions = [];
    foreach ($produkOptions as $item) {
        if (is_array($item)) {
            $id = (int) ($item['id'] ?? $item['produk_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $normalizedOptions[] = [
                'id' => $id,
                'nama' => (string) ($item['nama'] ?? ''),
                'satuan' => (string) ($item['satuan'] ?? 'unit'),
                'stok_saat_ini' => (int) ($item['stok_saat_ini'] ?? 0),
                'kategori_nama' => isset($item['kategori_nama'])
                    ? (string) $item['kategori_nama']
                    : (isset($item['kategori']['nama']) ? (string) $item['kategori']['nama'] : ''),
            ];
        } elseif (is_object($item)) {
            $id = (int) ($item->id ?? 0);
            if ($id <= 0) {
                continue;
            }
            $katNama = '';
            if (method_exists($item, 'relationLoaded') && $item->relationLoaded('kategori') && $item->kategori) {
                $katNama = (string) $item->kategori->nama;
            }
            $normalizedOptions[] = [
                'id' => $id,
                'nama' => (string) ($item->nama ?? ''),
                'satuan' => (string) ($item->satuan ?? 'unit'),
                'stok_saat_ini' => (int) ($item->stok_saat_ini ?? 0),
                'kategori_nama' => $katNama,
            ];
        }
    }

    $safeOldScalar = static function (string $key, mixed $fallback = ''): string {
        $raw = old($key);
        if (is_scalar($raw) && ! is_bool($raw)) {
            return (string) $raw;
        }

        return is_scalar($fallback) && ! is_bool($fallback) ? (string) $fallback : '';
    };

    $rawContext = old('_form_context');
    $hasDrawerServerErrors = isset($errors) && $errors->any() && (
        $rawContext === $formContext
        || ($rawContext === null && $errors->hasAny(['produk_id', 'tipe', 'jumlah', 'tanggal', 'catatan']))
    );

    $resolvedTipe = $hasDrawerServerErrors
        ? $safeOldScalar('tipe', $defaultTipe)
        : $defaultTipe;
    if (! in_array($resolvedTipe, ['masuk', 'keluar'], true)) {
        $resolvedTipe = 'masuk';
    }

    $firstOptionId = count($normalizedOptions) > 0 ? (string) $normalizedOptions[0]['id'] : '';
    $fallbackProdukId = $defaultProdukId !== null ? (string) $defaultProdukId : $firstOptionId;
    $resolvedProdukId = $hasDrawerServerErrors
        ? $safeOldScalar('produk_id', $fallbackProdukId)
        : $fallbackProdukId;

    $selectedProduk = null;
    foreach ($normalizedOptions as $opt) {
        if ((string) $opt['id'] === $resolvedProdukId) {
            $selectedProduk = $opt;
            break;
        }
    }
    if ($selectedProduk === null && count($normalizedOptions) > 0) {
        $selectedProduk = $normalizedOptions[0];
        $resolvedProdukId = (string) $selectedProduk['id'];
    }

    $resolvedJumlah = $hasDrawerServerErrors
        ? $safeOldScalar('jumlah', '1')
        : '1';
    $resolvedTanggal = $hasDrawerServerErrors
        ? $safeOldScalar('tanggal', $todayIso)
        : $todayIso;
    $resolvedCatatan = $hasDrawerServerErrors
        ? $safeOldScalar('catatan', '')
        : '';
    $resolvedMode = $hasDrawerServerErrors
        ? $safeOldScalar('_drawer_mode', 'global')
        : ($defaultProdukId !== null ? 'produk' : 'global');
    if (! in_array($resolvedMode, ['global', 'produk'], true)) {
        $resolvedMode = 'global';
    }

    $resolvedPreset = '';
    $trimmedCatatan = trim($resolvedCatatan);
    foreach (['Penjualan', 'Dipakai Sendiri', 'Rusak / Susut', 'Lainnya'] as $presetName) {
        if ($trimmedCatatan === $presetName || str_starts_with($trimmedCatatan, $presetName . ' -') || str_starts_with($trimmedCatatan, $presetName . ':')) {
            $resolvedPreset = $presetName;
            break;
        }
    }

    $shouldAutoOpen = ($hasDrawerServerErrors || ($autoOpen && count($normalizedOptions) > 0));
    $isKeluar = $resolvedTipe === 'keluar';
@endphp

{{-- Backdrop Slide-Over Drawer Catat Cepat --}}
<div
    data-gsap-backdrop
    aria-hidden="true"
    class="okcek-no-print hidden fixed inset-0 z-40 bg-[#0B1405]/60"
></div>

{{-- Panel Slide-Over Drawer Catat Cepat (<= 3 Langkah) --}}
<aside
    id="catat-cepat-drawer"
    data-gsap-drawer
    data-lenis-prevent
    data-auto-open="{{ $shouldAutoOpen ? 'true' : 'false' }}"
    data-has-server-errors="{{ $hasDrawerServerErrors ? 'true' : 'false' }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="drawer-catat-title"
    aria-hidden="true"
    class="okcek-no-print hidden fixed z-50 inset-x-0 bottom-0 max-h-[92vh] w-full flex-col bg-white border border-[#4A7C0E]/30 rounded-t-2xl shadow-2xl sm:inset-y-0 sm:right-0 sm:left-auto sm:top-0 sm:max-h-none sm:h-full sm:w-[440px] sm:rounded-none sm:rounded-l-2xl overflow-hidden"
>
    {{-- Header Drawer --}}
    <div class="flex items-start justify-between gap-3 border-b border-[#4A7C0E]/20 bg-white px-5 pt-5 pb-4 sm:px-6">
        <div class="space-y-1">
            <p class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#1F3D0D]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                <span>LANGKAH 2 DARI 3 · CATAT TRANSAKSI</span>
            </p>
            <h2 id="drawer-catat-title" class="text-[22px] leading-[28px] font-bold text-[#0B1405]">
                {{ $isKeluar ? 'Catat Barang Keluar' : 'Catat Barang Masuk' }}
            </h2>
        </div>

        <button
            type="button"
            data-drawer-close
            aria-label="Tutup panel catat transaksi"
            class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#4A7C0E]/30 bg-white px-3 text-xs font-bold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
        >
            Tutup
        </button>
    </div>

    {{-- Form Transaksi Stok (POST /transaksi-stok) --}}
    <form
        id="form-catat-cepat"
        method="POST"
        action="{{ route('transaksi-stok.store') }}"
        class="flex flex-1 flex-col overflow-hidden"
        novalidate
    >
        @csrf
        <input type="hidden" name="_form_context" value="{{ $formContext }}">
        <input type="hidden" id="drawer-mode-input" name="_drawer_mode" value="{{ $resolvedMode }}">
        <input type="hidden" id="drawer-tipe-input" name="tipe" value="{{ $resolvedTipe }}">
        <input type="hidden" id="drawer-produk-id" name="produk_id" value="{{ $resolvedProdukId }}">
        <input type="hidden" id="drawer-tanggal-input" name="tanggal" value="{{ $resolvedTanggal }}">

        <div class="flex-1 overflow-y-auto px-5 py-5 space-y-5 sm:px-6" data-lenis-prevent>
            {{-- Switch Tipe Masuk / Keluar --}}
            <div class="space-y-1.5">
                <div class="grid grid-cols-2 gap-2.5" role="group" aria-label="Jenis transaksi">
                    <button
                        type="button"
                        data-motion-press
                        data-drawer-tipe-btn="masuk"
                        aria-pressed="{{ ! $isKeluar ? 'true' : 'false' }}"
                        class="min-h-[44px] rounded-xl px-3.5 text-[13px] transition-colors {{ ! $isKeluar ? 'border-[1.5px] border-[#0B1405] bg-[#0B1405] font-bold text-[#EAFED6]' : 'border border-[#4A7C0E]/30 bg-[#EAFED6] font-semibold text-[#1F3D0D] hover:bg-[#C7F45B]/55' }}"
                    >
                        + Barang Masuk
                    </button>
                    <button
                        type="button"
                        data-motion-press
                        data-drawer-tipe-btn="keluar"
                        aria-pressed="{{ $isKeluar ? 'true' : 'false' }}"
                        class="min-h-[44px] rounded-xl px-3.5 text-[13px] transition-colors {{ $isKeluar ? 'border-[1.5px] border-[#0B1405] bg-[#0B1405] font-bold text-[#EAFED6]' : 'border border-[#4A7C0E]/30 bg-[#EAFED6] font-semibold text-[#1F3D0D] hover:bg-[#C7F45B]/55' }}"
                    >
                        - Barang Keluar
                    </button>
                </div>
                @if ($hasDrawerServerErrors)
                    @error('tipe')
                        <p data-drawer-server-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            {{-- Kartu Produk Terpilih / Dropdown Pilih Produk --}}
            @if (count($normalizedOptions) > 0)
                <div class="rounded-xl border border-[#4A7C0E]/30 bg-[#EAFED6]/80 p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-[#4A7C0E]">
                            PRODUK TERPILIH
                        </p>
                        <button
                            type="button"
                            id="drawer-switch-produk-btn"
                            class="{{ $resolvedMode === 'produk' && count($normalizedOptions) > 1 ? '' : 'hidden' }} min-h-[32px] px-2 text-xs font-bold text-[#1F3D0D] underline underline-offset-2 hover:text-[#0B1405]"
                        >
                            Ganti produk
                        </button>
                    </div>

                    {{-- Mode Pilih Produk Global --}}
                    <div id="drawer-select-wrap" class="{{ $resolvedMode === 'global' ? '' : 'hidden' }}">
                        <label for="drawer-produk-select" class="sr-only">Pilih produk</label>
                        <select
                            id="drawer-produk-select"
                            data-lenis-prevent
                            class="w-full min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 text-sm font-bold text-[#0B1405]"
                        >
                            @foreach ($normalizedOptions as $opt)
                                <option
                                    value="{{ $opt['id'] }}"
                                    @selected((string) $opt['id'] === $resolvedProdukId)
                                >
                                    {{ $opt['nama'] }} (Stok: {{ $opt['stok_saat_ini'] }} {{ $opt['satuan'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Mode Produk Terpilih Langsung --}}
                    <div id="drawer-card-wrap" class="{{ $resolvedMode === 'produk' ? '' : 'hidden' }}">
                        <p id="drawer-produk-nama" class="text-base font-bold text-[#0B1405]">
                            {{ $selectedProduk['nama'] ?? '-' }}
                        </p>
                    </div>

                    <p id="drawer-saldo-text" class="text-xs font-medium text-[#1F3D0D] okcek-tabular">
                        Saldo saat ini: <strong class="font-bold text-[#0B1405]">{{ $selectedProduk['stok_saat_ini'] ?? 0 }} {{ $selectedProduk['satuan'] ?? 'unit' }}</strong>@if (! empty($selectedProduk['kategori_nama'])) ({{ $selectedProduk['kategori_nama'] }})@endif
                    </p>

                    @if ($hasDrawerServerErrors)
                        @error('produk_id')
                            <p data-drawer-server-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-[#4A7C0E]/30 bg-[#EAFED6]/70 p-4 space-y-2 text-xs leading-5 text-[#1F3D0D]">
                    <p class="font-bold text-[#0B1405]">Belum ada produk terdaftar</p>
                    <p>
                        @if ($isOwner)
                            Tambahkan produk terlebih dahulu di halaman Master Data sebelum mencatat barang masuk atau keluar.
                        @else
                            Hubungi Pemilik Toko untuk menambahkan produk sebelum mencatat stok.
                        @endif
                    </p>
                </div>
            @endif

            {{-- Stepper & Input Jumlah (Fokus Otomatis + Tabular Nums) --}}
            <div class="space-y-2">
                <label for="input-jumlah" id="drawer-jumlah-label" class="block text-xs font-bold text-[#0B1405]">
                    {{ $isKeluar ? 'Jumlah Keluar (Fokus Otomatis)' : 'Jumlah Masuk (Fokus Otomatis)' }}
                </label>

                <div class="flex items-center gap-2 rounded-xl border-[1.5px] border-[#0B1405] bg-white p-1.5">
                    <button
                        type="button"
                        id="drawer-qty-minus"
                        data-motion-press
                        aria-label="Kurangi jumlah barang"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg bg-[#EAFED6] text-lg font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                    >
                        −
                    </button>

                    <div class="flex flex-1 items-center justify-center gap-1.5 px-2">
                        <input
                            id="input-jumlah"
                            name="jumlah"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            step="1"
                            required
                            autofocus
                            value="{{ $resolvedJumlah }}"
                            aria-invalid="{{ $hasDrawerServerErrors && $errors->has('jumlah') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] border-0 bg-transparent text-center text-2xl font-bold text-[#0B1405] okcek-tabular focus:outline-none"
                        >
                        <span id="drawer-satuan-label" class="shrink-0 text-xs font-medium text-[#4A7C0E]">
                            {{ $selectedProduk['satuan'] ?? 'unit' }}
                        </span>
                    </div>

                    <button
                        type="button"
                        id="drawer-qty-plus"
                        data-motion-press
                        aria-label="Tambah jumlah barang"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg bg-[#8FD728] text-lg font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                    >
                        +
                    </button>
                </div>

                {{-- Peringatan Real-Time Stok Tidak Mencukupi / Jumlah <= 0 --}}
                <div
                    id="drawer-client-alert"
                    role="alert"
                    aria-live="assertive"
                    class="hidden flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405] bg-[#EAFED6]/75 px-3.5 py-3 text-xs leading-5"
                >
                    <span
                        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                        aria-hidden="true"
                    >!</span>
                    <div class="space-y-0.5">
                        <p id="drawer-client-alert-title" class="font-bold text-[#0B1405]">Stok tidak mencukupi</p>
                        <p id="drawer-client-alert-msg" class="text-[#1F3D0D] okcek-tabular"></p>
                    </div>
                </div>

                @if ($hasDrawerServerErrors)
                    @error('jumlah')
                        <div
                            data-drawer-server-error
                            role="alert"
                            class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405] bg-[#EAFED6]/75 px-3.5 py-3 text-xs leading-5"
                        >
                            <span
                                class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                                aria-hidden="true"
                            >!</span>
                            <p class="font-semibold text-[#0B1405]">{{ $message }}</p>
                        </div>
                    @enderror
                @endif
            </div>

            {{-- 4 Pilihan Cepat Catatan (Wajib Keterangan untuk 3 Pilihan Non-Penjualan) --}}
            <div class="space-y-2.5">
                <p class="text-xs font-bold text-[#0B1405]">
                    Pilih Cepat Keterangan / Catatan
                </p>

                <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan cepat catatan transaksi">
                    @foreach (['Penjualan', 'Dipakai Sendiri', 'Rusak / Susut', 'Lainnya'] as $preset)
                        @php $isPresetActive = $resolvedPreset === $preset; @endphp
                        <button
                            type="button"
                            data-motion-press
                            data-drawer-preset="{{ $preset }}"
                            aria-pressed="{{ $isPresetActive ? 'true' : 'false' }}"
                            class="min-h-[44px] sm:min-h-[38px] rounded-xl px-3.5 text-xs transition-colors {{ $isPresetActive ? 'border-[1.5px] border-[#0B1405] bg-[#0B1405] font-bold text-[#EAFED6]' : 'border border-[#4A7C0E]/30 bg-white font-medium text-[#1F3D0D] hover:bg-[#EAFED6]' }}"
                        >
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>

                <div>
                    <label for="drawer-catatan" class="sr-only">Catatan transaksi</label>
                    <textarea
                        id="drawer-catatan"
                        name="catatan"
                        rows="3"
                        maxlength="500"
                        placeholder="Opsional untuk Penjualan atau Barang Masuk. Wajib tulis alasan singkat bila memilih Dipakai Sendiri, Rusak / Susut, atau Lainnya."
                        aria-invalid="{{ $hasDrawerServerErrors && $errors->has('catatan') ? 'true' : 'false' }}"
                        class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/65 {{ $hasDrawerServerErrors && $errors->has('catatan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >{{ $resolvedCatatan }}</textarea>
                </div>

                <p
                    id="drawer-catatan-required-msg"
                    role="alert"
                    class="hidden text-xs font-semibold text-[#0B1405]"
                >
                    Keterangan singkat wajib diisi untuk pilihan non-penjualan sebelum menyimpan transaksi.
                </p>

                @if ($hasDrawerServerErrors)
                    @error('catatan')
                        <p data-drawer-server-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                    @error('tanggal')
                        <p data-drawer-server-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            {{-- Info Pencatat & Tanggal Hari Ini --}}
            <p class="text-xs text-[#4A7C0E] okcek-tabular">
                Pencatat: <strong class="font-semibold text-[#1F3D0D]">{{ $pencatatNama }}</strong> · Tanggal: {{ $todayLabel }}
            </p>
        </div>

        {{-- Footer Aksi Langkah 3 --}}
        <div class="border-t border-[#4A7C0E]/20 bg-white px-5 py-4 sm:px-6">
            <div class="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    data-drawer-close
                    data-motion-press
                    class="min-h-[46px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-sm font-bold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                >
                    Batal
                </button>

                <button
                    id="drawer-submit-btn"
                    type="submit"
                    data-motion-press
                    @disabled(count($normalizedOptions) === 0)
                    class="inline-flex min-h-[46px] items-center justify-center gap-2 rounded-xl border px-4 text-sm font-bold transition-colors {{ count($normalizedOptions) === 0 ? 'border-[#4A7C0E] bg-[#EAFED6] text-[#4A7C0E] cursor-not-allowed' : 'border-[#8FD728] bg-[#8FD728] text-[#0B1405] hover:bg-[#C7F45B] cursor-pointer' }}"
                >
                    <span id="drawer-submit-label">Simpan Transaksi</span>
                    <svg id="drawer-submit-arrow" class="{{ count($normalizedOptions) === 0 ? 'hidden' : '' }} h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </div>
    </form>
</aside>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const drawer = document.getElementById('catat-cepat-drawer');
                const form = document.getElementById('form-catat-cepat');
                if (!drawer || !form) return;

                const products = @json(array_values($normalizedOptions));
                const productMap = new Map(products.map((item) => [String(item.id), item]));

                const titleEl = document.getElementById('drawer-catat-title');
                const modeInput = document.getElementById('drawer-mode-input');
                const tipeInput = document.getElementById('drawer-tipe-input');
                const produkIdInput = document.getElementById('drawer-produk-id');
                const produkSelect = document.getElementById('drawer-produk-select');
                const selectWrap = document.getElementById('drawer-select-wrap');
                const cardWrap = document.getElementById('drawer-card-wrap');
                const switchProdukBtn = document.getElementById('drawer-switch-produk-btn');
                const produkNamaEl = document.getElementById('drawer-produk-nama');
                const saldoTextEl = document.getElementById('drawer-saldo-text');
                const jumlahLabelEl = document.getElementById('drawer-jumlah-label');
                const qtyInput = document.getElementById('input-jumlah');
                const satuanLabelEl = document.getElementById('drawer-satuan-label');
                const qtyMinusBtn = document.getElementById('drawer-qty-minus');
                const qtyPlusBtn = document.getElementById('drawer-qty-plus');
                const clientAlertEl = document.getElementById('drawer-client-alert');
                const clientAlertTitleEl = document.getElementById('drawer-client-alert-title');
                const clientAlertMsgEl = document.getElementById('drawer-client-alert-msg');
                const catatanInput = document.getElementById('drawer-catatan');
                const catatanReqMsg = document.getElementById('drawer-catatan-required-msg');
                const submitBtn = document.getElementById('drawer-submit-btn');
                const submitLabel = document.getElementById('drawer-submit-label');
                const submitArrow = document.getElementById('drawer-submit-arrow');
                const tipeButtons = Array.from(document.querySelectorAll('[data-drawer-tipe-btn]'));
                const presetButtons = Array.from(document.querySelectorAll('[data-drawer-preset]'));

                const NON_SALES_PRESETS = ['Dipakai Sendiri', 'Rusak / Susut', 'Lainnya'];
                const ALL_PRESETS = ['Penjualan', ...NON_SALES_PRESETS];

                let activeTipe = tipeInput?.value === 'keluar' ? 'keluar' : 'masuk';
                let activeMode = modeInput?.value === 'produk' ? 'produk' : 'global';
                let activePreset = @json($resolvedPreset);
                let isSubmitting = false;

                const getCurrentProduct = () => {
                    const id = String(produkIdInput?.value || '');
                    return productMap.get(id) || products[0] || null;
                };

                const hasNonSalesExplanation = () => {
                    if (!NON_SALES_PRESETS.includes(activePreset)) return true;
                    const text = (catatanInput?.value || '').trim();
                    if (!text) return false;

                    for (const label of NON_SALES_PRESETS) {
                        if (text === label || text === `${label} -` || text === `${label}:`) {
                            return false;
                        }
                        const prefixDash = `${label} - `;
                        const prefixColon = `${label}: `;
                        if (text.startsWith(prefixDash)) {
                            return text.slice(prefixDash.length).trim().length > 0;
                        }
                        if (text.startsWith(prefixColon)) {
                            return text.slice(prefixColon.length).trim().length > 0;
                        }
                        if (text.startsWith(label)) {
                            return text.slice(label.length).replace(/^[\s\-:]+/, '').trim().length > 0;
                        }
                    }

                    return text.length > 0;
                };

                const setSubmitEnabled = (enabled) => {
                    if (!submitBtn) return;
                    submitBtn.disabled = !enabled || isSubmitting;

                    if (enabled && !isSubmitting) {
                        submitBtn.className = 'inline-flex min-h-[46px] items-center justify-center gap-2 rounded-xl border border-[#8FD728] bg-[#8FD728] px-4 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B] cursor-pointer';
                        submitArrow?.classList.remove('hidden');
                    } else {
                        submitBtn.className = 'inline-flex min-h-[46px] items-center justify-center gap-2 rounded-xl border border-[#4A7C0E] bg-[#EAFED6] px-4 text-sm font-bold text-[#4A7C0E] transition-colors cursor-not-allowed';
                        submitArrow?.classList.add('hidden');
                    }
                };

                const syncTipeUi = () => {
                    if (tipeInput) tipeInput.value = activeTipe;
                    const isKeluar = activeTipe === 'keluar';

                    if (titleEl) {
                        titleEl.textContent = isKeluar ? 'Catat Barang Keluar' : 'Catat Barang Masuk';
                    }
                    if (jumlahLabelEl) {
                        jumlahLabelEl.textContent = isKeluar
                            ? 'Jumlah Keluar (Fokus Otomatis)'
                            : 'Jumlah Masuk (Fokus Otomatis)';
                    }

                    tipeButtons.forEach((btn) => {
                        const isActive = btn.getAttribute('data-drawer-tipe-btn') === activeTipe;
                        btn.setAttribute('aria-pressed', String(isActive));
                        btn.className = isActive
                            ? 'min-h-[44px] rounded-xl border-[1.5px] border-[#0B1405] bg-[#0B1405] px-3.5 text-[13px] font-bold text-[#EAFED6] transition-colors'
                            : 'min-h-[44px] rounded-xl border border-[#4A7C0E]/30 bg-[#EAFED6] px-3.5 text-[13px] font-semibold text-[#1F3D0D] transition-colors hover:bg-[#C7F45B]/55';
                    });
                };

                const syncProductUi = () => {
                    const product = getCurrentProduct();
                    if (!product) {
                        setSubmitEnabled(false);
                        return;
                    }

                    if (produkIdInput) produkIdInput.value = String(product.id);
                    if (produkSelect && produkSelect.value !== String(product.id)) {
                        produkSelect.value = String(product.id);
                    }
                    if (modeInput) modeInput.value = activeMode;

                    if (selectWrap && cardWrap) {
                        const showSelect = activeMode === 'global';
                        selectWrap.classList.toggle('hidden', !showSelect);
                        cardWrap.classList.toggle('hidden', showSelect);
                        switchProdukBtn?.classList.toggle('hidden', showSelect || products.length <= 1);
                    }

                    if (produkNamaEl) produkNamaEl.textContent = product.nama;
                    if (satuanLabelEl) satuanLabelEl.textContent = product.satuan;

                    if (saldoTextEl) {
                        saldoTextEl.replaceChildren();
                        saldoTextEl.append('Saldo saat ini: ');
                        const strong = document.createElement('strong');
                        strong.className = 'font-bold text-[#0B1405]';
                        strong.textContent = `${product.stok_saat_ini} ${product.satuan}`;
                        saldoTextEl.append(strong);
                        if (product.kategori_nama) {
                            saldoTextEl.append(` (${product.kategori_nama})`);
                        }
                    }
                };

                const syncPresetUi = () => {
                    presetButtons.forEach((btn) => {
                        const isActive = btn.getAttribute('data-drawer-preset') === activePreset;
                        btn.setAttribute('aria-pressed', String(isActive));
                        btn.className = isActive
                            ? 'min-h-[44px] sm:min-h-[38px] rounded-xl border-[1.5px] border-[#0B1405] bg-[#0B1405] px-3.5 text-xs font-bold text-[#EAFED6] transition-colors'
                            : 'min-h-[44px] sm:min-h-[38px] rounded-xl border border-[#4A7C0E]/30 bg-white px-3.5 text-xs font-medium text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]';
                    });
                };

                const validateClient = ({ suppressAlertIfServerError = false } = {}) => {
                    const product = getCurrentProduct();
                    if (!product) {
                        clientAlertEl?.classList.add('hidden');
                        catatanReqMsg?.classList.add('hidden');
                        setSubmitEnabled(false);
                        return false;
                    }

                    const rawQty = (qtyInput?.value || '').trim();
                    const parsedQty = Number(rawQty);
                    const isIntQty = rawQty !== '' && Number.isInteger(parsedQty);
                    const stok = Number(product.stok_saat_ini || 0);

                    let qtyValid = true;
                    let alertTitle = '';
                    let alertMsg = '';

                    if (!isIntQty || parsedQty <= 0) {
                        qtyValid = false;
                        alertTitle = activeTipe === 'keluar' ? 'Stok tidak mencukupi' : 'Jumlah belum valid';
                        alertMsg = 'Jumlah barang harus bilangan bulat lebih dari 0.';
                    } else if (activeTipe === 'keluar' && parsedQty > stok) {
                        qtyValid = false;
                        alertTitle = 'Stok tidak mencukupi';
                        alertMsg = stok === 0
                            ? `Saldo ${product.nama} saat ini 0 ${product.satuan}. Catat barang masuk terlebih dahulu.`
                            : `Jumlah keluar (${parsedQty} ${product.satuan}) melebihi saldo saat ini (${stok} ${product.satuan}). Ubah menjadi <= ${stok} agar saldo tidak negatif.`;
                    }

                    const hasVisibleServerError = Boolean(drawer.querySelector('[data-drawer-server-error]:not(.hidden)'));

                    if (!qtyValid && !(suppressAlertIfServerError && hasVisibleServerError) && clientAlertEl && clientAlertTitleEl && clientAlertMsgEl) {
                        clientAlertTitleEl.textContent = alertTitle;
                        clientAlertMsgEl.textContent = alertMsg;
                        clientAlertEl.classList.remove('hidden');
                    } else {
                        clientAlertEl?.classList.add('hidden');
                    }

                    const noteValid = hasNonSalesExplanation();
                    if (catatanReqMsg) {
                        if (!noteValid) {
                            catatanReqMsg.textContent = `Keterangan singkat wajib diisi untuk pilihan "${activePreset}" sebelum menyimpan transaksi.`;
                            catatanReqMsg.classList.remove('hidden');
                        } else {
                            catatanReqMsg.classList.add('hidden');
                        }
                    }

                    const overallValid = qtyValid && noteValid;
                    setSubmitEnabled(overallValid);
                    return overallValid;
                };

                const clearServerErrorMessages = () => {
                    drawer.querySelectorAll('[data-drawer-server-error]').forEach((el) => {
                        el.classList.add('hidden');
                    });
                    if (qtyInput) qtyInput.setAttribute('aria-invalid', 'false');
                    if (catatanInput) {
                        catatanInput.setAttribute('aria-invalid', 'false');
                        catatanInput.classList.remove('border-[1.5px]', 'border-[#0B1405]');
                        catatanInput.classList.add('border-[#4A7C0E]/35');
                    }
                };

                window.openCatatCepatDrawer = ({
                    produkId = null,
                    tipe = 'masuk',
                    mode = 'produk',
                    triggerEl = null,
                } = {}) => {
                    clearServerErrorMessages();

                    const tabletDrawer = document.getElementById('tablet-nav-drawer');
                    if (tabletDrawer && !tabletDrawer.classList.contains('hidden')) {
                        document.querySelector('[data-tablet-nav-close]')?.click();
                    }

                    activeTipe = tipe === 'keluar' ? 'keluar' : 'masuk';
                    activeMode = mode === 'global' || !produkId ? 'global' : 'produk';

                    if (produkId && productMap.has(String(produkId))) {
                        if (produkIdInput) produkIdInput.value = String(produkId);
                    } else if (products.length > 0 && produkIdInput) {
                        produkIdInput.value = String(products[0].id);
                    }

                    if (qtyInput) qtyInput.value = '1';
                    activePreset = '';
                    if (catatanInput) catatanInput.value = '';
                    isSubmitting = false;
                    if (submitLabel) submitLabel.textContent = 'Simpan Transaksi';

                    syncTipeUi();
                    syncProductUi();
                    syncPresetUi();
                    validateClient();

                    window.__okcekDrawer?.open(triggerEl);
                };

                document.addEventListener('click', (event) => {
                    const trigger = event.target.closest('[data-catat-cepat-trigger]');
                    if (!trigger) return;

                    if (!products.length && trigger.tagName === 'A') {
                        return;
                    }

                    event.preventDefault();
                    window.openCatatCepatDrawer({
                        produkId: trigger.getAttribute('data-catat-produk-id') || null,
                        tipe: trigger.getAttribute('data-catat-tipe') || 'masuk',
                        mode: trigger.getAttribute('data-catat-mode') || 'global',
                        triggerEl: trigger,
                    });
                });

                tipeButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        clearServerErrorMessages();
                        activeTipe = btn.getAttribute('data-drawer-tipe-btn') === 'keluar' ? 'keluar' : 'masuk';
                        syncTipeUi();
                        validateClient();
                    });
                });

                produkSelect?.addEventListener('change', () => {
                    clearServerErrorMessages();
                    if (produkIdInput) produkIdInput.value = produkSelect.value;
                    syncProductUi();
                    validateClient();
                });

                switchProdukBtn?.addEventListener('click', () => {
                    activeMode = 'global';
                    syncProductUi();
                    produkSelect?.focus();
                });

                qtyMinusBtn?.addEventListener('click', () => {
                    clearServerErrorMessages();
                    const current = parseInt(qtyInput?.value || '1', 10);
                    const nextVal = Number.isNaN(current) || current <= 1 ? 1 : current - 1;
                    if (qtyInput) qtyInput.value = String(nextVal);
                    validateClient();
                });

                qtyPlusBtn?.addEventListener('click', () => {
                    clearServerErrorMessages();
                    const current = parseInt(qtyInput?.value || '0', 10);
                    const nextVal = Number.isNaN(current) || current < 0 ? 1 : current + 1;
                    if (qtyInput) qtyInput.value = String(nextVal);
                    validateClient();
                });

                qtyInput?.addEventListener('input', () => {
                    clearServerErrorMessages();
                    validateClient();
                });

                presetButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const preset = btn.getAttribute('data-drawer-preset') || '';
                        if (activePreset === preset) {
                            activePreset = '';
                        } else {
                            activePreset = preset;
                            if (catatanInput) {
                                const current = catatanInput.value.trim();
                                const isOnlyPresetText = current === '' || ALL_PRESETS.some((p) => (
                                    current === p || current === `${p} -` || current === `${p}:`
                                ));

                                if (NON_SALES_PRESETS.includes(preset)) {
                                    if (isOnlyPresetText) {
                                        catatanInput.value = `${preset} - `;
                                    } else if (!current.startsWith(preset)) {
                                        const cleaned = ALL_PRESETS.reduce((acc, p) => {
                                            if (acc.startsWith(`${p} - `)) return acc.slice(p.length + 3);
                                            if (acc.startsWith(`${p}: `)) return acc.slice(p.length + 2);
                                            return acc;
                                        }, current);
                                        catatanInput.value = `${preset} - ${cleaned}`;
                                    }
                                    catatanInput.focus();
                                    const len = catatanInput.value.length;
                                    catatanInput.setSelectionRange?.(len, len);
                                } else if (preset === 'Penjualan' && isOnlyPresetText) {
                                    catatanInput.value = 'Penjualan';
                                }
                            }
                        }

                        syncPresetUi();
                        validateClient();
                    });
                });

                catatanInput?.addEventListener('input', validateClient);

                form.addEventListener('submit', (event) => {
                    if (isSubmitting || !validateClient()) {
                        event.preventDefault();
                        if (!hasNonSalesExplanation()) {
                            catatanInput?.focus();
                        } else {
                            qtyInput?.focus();
                        }
                        return;
                    }

                    isSubmitting = true;
                    setSubmitEnabled(false);
                    if (submitLabel) submitLabel.textContent = 'Menyimpan...';
                });

                window.addEventListener('pageshow', (event) => {
                    if (event.persisted || isSubmitting) {
                        isSubmitting = false;
                        if (submitLabel) submitLabel.textContent = 'Simpan Transaksi';
                        validateClient();
                    }
                });

                // Sinkronisasi awal saat halaman dimuat (termasuk pemulihan error validasi server)
                syncTipeUi();
                syncProductUi();
                syncPresetUi();
                validateClient({ suppressAlertIfServerError: true });
            });
        </script>
    @endpush
@endonce
