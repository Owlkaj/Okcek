@extends('layouts.app')

@section('title', 'Daftar Produk dan Stok')

@section('content')
    @php
        $user = auth()->user();
        $isOwner = $user?->isPemilik() ?? false;

        $resolvedProdukList = $produkList ?? collect();
        $resolvedKategoriList = $kategoriList ?? collect();
        $resolvedTotalProduk = (int) ($totalProduk ?? $resolvedProdukList->count());
        $resolvedQ = is_string($q ?? null) ? $q : '';
        $resolvedKategoriId = isset($kategoriId) && $kategoriId !== null ? (int) $kategoriId : null;
        $hasServerFilter = $resolvedQ !== '' || $resolvedKategoriId !== null;
        $totalDiBawahMin = $resolvedProdukList->filter(fn ($item) => $item->isDiBawahMinimum())->count();
    @endphp

    <div class="space-y-6">
        {{-- Header & Aksi Kontekstual Peran --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">Daftar Produk Toko</h1>
                <p class="text-sm text-[#1F3D0D]">
                    @if ($isOwner)
                        Pantau saldo terkini seluruh barang toko sebelum mencatat stok atau mengelola data produk.
                    @else
                        Pantau daftar produk, kategori, dan saldo stok terkini di gudang secara langsung.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($isOwner)
                    <a
                        href="{{ route('pemilik.master-data') }}"
                        data-motion-press
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                    >
                        Kelola Master Data
                    </a>
                @else
                    <a
                        href="{{ route('riwayat.index') }}"
                        data-motion-press
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#1F3D0D]/30 bg-white px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                    >
                        Lihat Riwayat Transaksi
                    </a>
                @endif
            </div>
        </div>

        {{-- Strip Ringkasan Stok Singkat + Pencarian Instan --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-5 text-xs font-semibold text-[#1F3D0D] okcek-tabular">
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-[#4A7C0E]" aria-hidden="true"></span>
                    <span>Total Produk: <strong class="text-[#0B1405]">{{ $resolvedTotalProduk }}</strong></span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                    <span>Di Bawah Minimum: <strong class="text-[#0B1405]">{{ $totalDiBawahMin }}</strong></span>
                </span>
            </div>

            <div class="relative w-full lg:w-80">
                <label for="stok-search" class="sr-only">Cari nama produk atau pemasok</label>
                <input
                    id="stok-search"
                    type="search"
                    value="{{ $resolvedQ }}"
                    data-stok-search
                    placeholder="Cari nama produk atau pemasok..."
                    class="w-full min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white pl-4 pr-10 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/70"
                >
            </div>
        </div>

        {{-- Tab Garis Bawah Kategori (teks #1F3D0D di atas kanvas redup, tanpa pill box) --}}
        <div class="overflow-x-auto" data-lenis-prevent>
            <nav
                role="tablist"
                aria-label="Filter kategori produk"
                data-motion-tabs
                class="relative flex min-w-max gap-6 border-b border-[#1F3D0D]/20"
            >
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $resolvedKategoriId === null ? 'true' : 'false' }}"
                    data-motion-tab
                    data-stok-tab="semua"
                    class="pb-3 min-h-[44px] inline-flex items-center text-sm okcek-tabular transition-colors {{ $resolvedKategoriId === null ? 'font-bold text-[#0B1405]' : 'font-medium text-[#1F3D0D] hover:text-[#0B1405]' }}"
                >
                    Semua ({{ $resolvedTotalProduk }})
                </button>

                @foreach ($resolvedKategoriList as $kategori)
                    @php
                        $katCount = (int) ($kategori->produk_count ?? 0);
                        $isSelectedKategori = $resolvedKategoriId === (int) $kategori->id;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $isSelectedKategori ? 'true' : 'false' }}"
                        data-motion-tab
                        data-stok-tab="{{ $kategori->id }}"
                        class="pb-3 min-h-[44px] inline-flex items-center text-sm okcek-tabular transition-colors {{ $isSelectedKategori ? 'font-bold text-[#0B1405]' : 'font-medium text-[#1F3D0D] hover:text-[#0B1405]' }}"
                    >
                        {{ $kategori->nama }} ({{ $katCount }})
                    </button>
                @endforeach

                <span class="okcek-tab-indicator" data-motion-tab-indicator aria-hidden="true"></span>
            </nav>
        </div>

        @if ($resolvedTotalProduk === 0)
            {{-- Empty State Awal Saat Belum Ada Produk di Database --}}
            <section class="okcek-card rounded-2xl px-6 py-12 text-center">
                <div class="mx-auto max-w-md space-y-3">
                    <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                    <h2 class="text-base font-bold text-[#0B1405]">Belum ada produk terdaftar</h2>
                    <p class="text-xs leading-5 text-[#4A7C0E]">
                        @if ($isOwner)
                            Tambahkan daftar produk di Master Data agar Anda dan staf gudang dapat memantau stok dan mencatat keluar-masuk barang.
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
            {{-- Tabel Desktop (>= 640px) --}}
            <div data-stok-desktop-wrap class="{{ $resolvedProdukList->isEmpty() ? 'hidden' : '' }}">
                <section data-gsap="reveal" class="hidden sm:block okcek-card rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto" data-lenis-prevent>
                        <table class="w-full min-w-[660px] text-left text-sm">
                            <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                                <tr>
                                    <th scope="col" class="px-4 py-3.5">Produk &amp; Kategori</th>
                                    <th scope="col" class="px-4 py-3.5">Pemasok</th>
                                    <th scope="col" class="px-4 py-3.5">Stok Kini / Min</th>
                                    <th scope="col" class="px-4 py-3.5">Status</th>
                                    <th scope="col" class="px-4 py-3.5 text-right">Riwayat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#4A7C0E]/15">
                                @foreach ($resolvedProdukList as $produk)
                                    @php
                                        $isLow = $produk->isDiBawahMinimum();
                                        $searchHaystack = mb_strtolower(
                                            trim($produk->nama . ' ' . ($produk->kategori?->nama ?? '') . ' ' . ($produk->supplier?->nama ?? ''))
                                        );
                                    @endphp
                                    <tr
                                        data-motion-row
                                        data-stok-item
                                        data-kategori-id="{{ $produk->kategori_id }}"
                                        data-search="{{ $searchHaystack }}"
                                        class="transition-colors hover:bg-[#EAFED6]/35"
                                    >
                                        <td class="px-4 py-3.5">
                                            <p class="font-semibold text-[#0B1405]">{{ $produk->nama }}</p>
                                            <p class="text-xs text-[#4A7C0E]">{{ $produk->kategori?->nama ?? 'Tanpa kategori' }}</p>
                                        </td>
                                        <td class="px-4 py-3.5 text-[#1F3D0D]">
                                            {{ $produk->supplier?->nama ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3.5 okcek-tabular">
                                            <span class="font-bold text-[#0B1405]">
                                                {{ $produk->stok_saat_ini }} {{ $produk->satuan }}
                                            </span>
                                            <span class="block text-xs text-[#4A7C0E]">
                                                Min. {{ $produk->stok_minimum }} {{ $produk->satuan }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs font-semibold {{ $isLow ? 'text-[#0B1405]' : 'text-[#1F3D0D]' }}">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $isLow ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}"
                                                    aria-hidden="true"
                                                ></span>
                                                <span>{{ $isLow ? 'Di bawah min.' : 'Aman' }}</span>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right">
                                            <a
                                                href="{{ route('riwayat.index', ['produk_id' => $produk->id]) }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[38px] items-center rounded-lg border border-[#4A7C0E]/30 bg-white px-3 text-xs font-semibold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Lihat Riwayat
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Daftar Kartu Mobile (< 640px, tap target >= 44px) --}}
            <div data-stok-mobile-wrap class="{{ $resolvedProdukList->isEmpty() ? 'hidden' : '' }}">
                <section class="grid gap-3 sm:hidden" aria-label="Daftar produk mobile">
                    @foreach ($resolvedProdukList as $produk)
                        @php
                            $isLow = $produk->isDiBawahMinimum();
                            $searchHaystack = mb_strtolower(
                                trim($produk->nama . ' ' . ($produk->kategori?->nama ?? '') . ' ' . ($produk->supplier?->nama ?? ''))
                            );
                        @endphp
                        <article
                            data-stok-item
                            data-kategori-id="{{ $produk->kategori_id }}"
                            data-search="{{ $searchHaystack }}"
                            class="okcek-card rounded-2xl p-4 space-y-3"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-sm font-bold text-[#0B1405]">{{ $produk->nama }}</h2>
                                    <p class="text-xs text-[#4A7C0E]">
                                        {{ $produk->kategori?->nama ?? '-' }} · {{ $produk->supplier?->nama ?? '-' }}
                                    </p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold {{ $isLow ? 'text-[#0B1405]' : 'text-[#1F3D0D]' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isLow ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}" aria-hidden="true"></span>
                                    <span>{{ $isLow ? 'Di bawah min.' : 'Aman' }}</span>
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-3 border-t border-[#4A7C0E]/15 pt-3">
                                <div class="okcek-tabular">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#4A7C0E]">Stok Kini</p>
                                    <p class="text-base font-bold text-[#0B1405]">
                                        {{ $produk->stok_saat_ini }} {{ $produk->satuan }}
                                        <span class="text-xs font-normal text-[#4A7C0E]">(min. {{ $produk->stok_minimum }})</span>
                                    </p>
                                </div>

                                <a
                                    href="{{ route('riwayat.index', ['produk_id' => $produk->id]) }}"
                                    data-motion-press
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                >
                                    Lihat Riwayat
                                </a>
                            </div>
                        </article>
                    @endforeach
                </section>
            </div>

            {{-- Empty State Hasil Filter / Pencarian --}}
            <section
                data-stok-empty-filter
                class="{{ $resolvedProdukList->isEmpty() ? '' : 'hidden' }} okcek-card rounded-2xl px-6 py-10 text-center space-y-3"
            >
                <svg class="mx-auto h-9 w-9 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                </svg>
                <p class="text-sm font-bold text-[#0B1405]">Produk tidak ditemukan</p>
                <p class="text-xs text-[#4A7C0E]">
                    Tidak ada barang yang cocok dengan pencarian atau kategori yang dipilih.
                </p>
                <div>
                    <button
                        type="button"
                        data-motion-press
                        data-stok-reset
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Reset Filter
                    </button>
                </div>
            </section>
        @endif

        {{-- Catatan Operasional Gudang (tanpa border-l-4) --}}
        <div class="okcek-card rounded-2xl p-4 sm:p-5 text-xs leading-5 text-[#1F3D0D]">
            <p class="font-bold text-[#0B1405]">Informasi pencatatan stok</p>
            <p class="mt-1 text-[#4A7C0E]">
                @if ($isOwner)
                    Menu pencatatan barang masuk dan keluar cepat akan terhubung di halaman ini pada tahap berikutnya. Perubahan data produk, kategori, dan pemasok tersedia di menu Master Data.
                @else
                    Halaman ini menampilkan daftar produk dan saldo stok terkini sesuai hak akses Staf Gudang. Fitur catat barang masuk dan keluar cepat akan aktif pada tahap berikutnya.
                @endif
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.querySelector('[data-stok-search]');
            const tabButtons = Array.from(document.querySelectorAll('[data-stok-tab]'));
            const items = Array.from(document.querySelectorAll('[data-stok-item]'));
            const desktopWrap = document.querySelector('[data-stok-desktop-wrap]');
            const mobileWrap = document.querySelector('[data-stok-mobile-wrap]');
            const emptyState = document.querySelector('[data-stok-empty-filter]');
            const resetBtn = document.querySelector('[data-stok-reset]');

            const stokIndexUrl = @json(route('stok.index'));
            const hasServerFilter = @json($hasServerFilter);
            let activeCategory = @json($resolvedKategoriId !== null ? (string) $resolvedKategoriId : 'semua');

            const buildStokUrl = (category, keyword) => {
                const params = new URLSearchParams();
                if (keyword !== '') params.set('q', keyword);
                if (category !== 'semua') params.set('kategori_id', category);
                const query = params.toString();
                return query ? `${stokIndexUrl}?${query}` : stokIndexUrl;
            };

            const applyFilters = () => {
                if (!items.length) {
                    desktopWrap?.classList.add('hidden');
                    mobileWrap?.classList.add('hidden');
                    emptyState?.classList.remove('hidden');
                    return;
                }

                const keyword = (searchInput?.value || '').trim().toLowerCase();
                let visibleDesktopOrMobileCount = 0;

                items.forEach((item) => {
                    const itemCategory = item.getAttribute('data-kategori-id') || '';
                    const haystack = item.getAttribute('data-search') || '';
                    const matchCategory = activeCategory === 'semua' || itemCategory === activeCategory;
                    const matchKeyword = keyword === '' || haystack.includes(keyword);
                    const shouldShow = matchCategory && matchKeyword;

                    item.classList.toggle('hidden', !shouldShow);
                    if (shouldShow) {
                        visibleDesktopOrMobileCount += 1;
                    }
                });

                desktopWrap?.classList.toggle('hidden', visibleDesktopOrMobileCount === 0);
                mobileWrap?.classList.toggle('hidden', visibleDesktopOrMobileCount === 0);
                emptyState?.classList.toggle('hidden', visibleDesktopOrMobileCount > 0);
            };

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const nextCategory = btn.getAttribute('data-stok-tab') || 'semua';
                    if (hasServerFilter) {
                        const keyword = (searchInput?.value || '').trim();
                        window.location.assign(buildStokUrl(nextCategory, keyword));
                        return;
                    }

                    activeCategory = nextCategory;
                    tabButtons.forEach((tab) => {
                        const isSelected = tab === btn;
                        tab.setAttribute('aria-selected', String(isSelected));
                        tab.classList.toggle('font-bold', isSelected);
                        tab.classList.toggle('text-[#0B1405]', isSelected);
                        tab.classList.toggle('font-medium', !isSelected);
                        tab.classList.toggle('text-[#1F3D0D]', !isSelected);
                    });
                    applyFilters();
                });
            });

            searchInput?.addEventListener('input', applyFilters);

            searchInput?.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && hasServerFilter) {
                    event.preventDefault();
                    window.location.assign(buildStokUrl(activeCategory, searchInput.value.trim()));
                }
            });

            searchInput?.addEventListener('search', () => {
                if (hasServerFilter) {
                    window.location.assign(buildStokUrl(activeCategory, searchInput.value.trim()));
                } else {
                    applyFilters();
                }
            });

            resetBtn?.addEventListener('click', () => {
                if (hasServerFilter) {
                    window.location.assign(stokIndexUrl);
                    return;
                }
                if (searchInput) searchInput.value = '';
                const defaultTab = tabButtons[0];
                defaultTab?.click();
                applyFilters();
            });
        });
    </script>
@endpush
