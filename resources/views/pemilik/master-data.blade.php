@extends('layouts.app')

@section('title', 'Master Data Toko')

@section('content')
    @php
        $rawModal = old('_modal');
        $activeModal = $errors->any() && is_string($rawModal) ? $rawModal : null;
        $rawEditId = old('_edit_id');
        $editId = is_scalar($rawEditId) && ! is_bool($rawEditId) && ctype_digit((string) $rawEditId)
            ? (string) $rawEditId
            : '';

        $isTambahProdukError = $activeModal === 'modal-produk-tambah' || ($errors->any() && $tab === 'produk' && ! $activeModal);
        $isUbahProdukError = $activeModal === 'modal-produk-ubah';
        $isTambahKategoriError = $activeModal === 'modal-kategori-tambah' || ($errors->any() && $tab === 'kategori' && ! $activeModal);
        $isUbahKategoriError = $activeModal === 'modal-kategori-ubah';
        $isTambahSupplierError = $activeModal === 'modal-supplier-tambah' || ($errors->any() && $tab === 'pemasok' && ! $activeModal);
        $isUbahSupplierError = $activeModal === 'modal-supplier-ubah';

        $produkStatus = isset($status) && in_array($status, ['aktif', 'arsip', 'semua'], true) ? $status : 'aktif';
        $arsipCount = (int) ($counts['produk_arsip'] ?? 0);

        $savedRowId = session('saved_row_id');

        $tabs = [
            ['key' => 'produk', 'label' => 'Produk', 'count' => $counts['produk']],
            ['key' => 'kategori', 'label' => 'Kategori', 'count' => $counts['kategori']],
            ['key' => 'pemasok', 'label' => 'Pemasok', 'count' => $counts['supplier']],
        ];

        $primaryActionModal = match ($tab) {
            'kategori' => 'modal-kategori-tambah',
            'pemasok' => 'modal-supplier-tambah',
            default => 'modal-produk-tambah',
        };
        $primaryActionLabel = match ($tab) {
            'kategori' => '+ Tambah Kategori',
            'pemasok' => '+ Tambah Pemasok',
            default => '+ Tambah Produk',
        };
    @endphp

    <div class="space-y-6">
        {{-- Header & Aksi Utama --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">Master Data Toko</h1>
                <p class="text-sm text-[#1F3D0D]">
                    Kelola daftar produk, kategori, dan pemasok yang menjadi acuan pencatatan gudang.
                </p>
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <form method="GET" action="{{ route('pemilik.master-data') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if ($tab === 'produk')
                        <input type="hidden" name="status" value="{{ $produkStatus }}">
                    @endif
                    <label for="master-search" class="sr-only">Cari data master toko</label>
                    <input
                        id="master-search"
                        type="search"
                        name="q"
                        value="{{ $q }}"
                        placeholder="Cari produk, kategori, pemasok..."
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
                            href="{{ route('pemilik.master-data', $tab === 'produk' ? ['tab' => $tab, 'status' => $produkStatus] : ['tab' => $tab]) }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-[#4A7C0E]/25 bg-white px-3 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Reset
                        </a>
                    @endif
                </form>

                <button
                    type="button"
                    data-motion-press
                    data-modal-open="{{ $primaryActionModal }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                >
                    {{ $primaryActionLabel }}
                </button>
            </div>
        </div>

        {{-- Tab Navigasi Master Data (highlight Cyber Lime tegas, tanpa pill) --}}
        <nav
            role="tablist"
            aria-label="Tab master data"
            data-motion-tabs
            class="relative grid grid-cols-3 gap-2 rounded-2xl border border-[#4A7C0E]/30 bg-[#EAFED6]/85 p-2 sm:inline-flex sm:flex-wrap sm:gap-2.5"
        >
            @foreach ($tabs as $item)
                @php $isCurrent = $tab === $item['key']; @endphp
                <a
                    role="tab"
                    aria-selected="{{ $isCurrent ? 'true' : 'false' }}"
                    data-motion-tab
                    href="{{ route('pemilik.master-data', ['tab' => $item['key'], 'q' => $q !== '' ? $q : null]) }}"
                    class="inline-flex min-h-[52px] sm:min-h-[48px] flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2.5 rounded-xl px-2 sm:px-5 py-2 sm:py-2.5 text-center transition-colors {{ $isCurrent ? 'bg-[#8FD728] text-[#0B1405] border border-[#0B1405]/25 font-bold shadow-xs hover:bg-[#C7F45B]' : 'bg-white text-[#1F3D0D] border border-[#4A7C0E]/25 font-semibold hover:bg-[#C7F45B]/35 hover:text-[#0B1405]' }}"
                >
                    <span class="text-[14px] sm:text-base leading-tight tracking-tight">{{ $item['label'] }}</span>
                    <span class="inline-flex min-w-[26px] items-center justify-center rounded-md px-1.5 py-0.5 text-xs font-bold leading-none okcek-tabular {{ $isCurrent ? 'bg-[#0B1405] text-[#C7F45B]' : 'bg-[#EAFED6] text-[#1F3D0D] border border-[#4A7C0E]/20' }}">
                        {{ $item['count'] }}
                    </span>
                </a>
            @endforeach
            <span class="okcek-tab-indicator hidden" data-motion-tab-indicator aria-hidden="true"></span>
        </nav>

        {{-- ================================================================= --}}
        {{-- TAB 1: PRODUK (FR-02)                                             --}}
        {{-- ================================================================= --}}
        @if ($tab === 'produk')
            {{-- Filter Status Produk (Aktif / Arsip / Semua) --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                @php
                    $produkStatusFilters = [
                        ['key' => 'aktif', 'label' => 'Aktif', 'count' => (int) $counts['produk']],
                        ['key' => 'arsip', 'label' => 'Arsip', 'count' => $arsipCount],
                        ['key' => 'semua', 'label' => 'Semua', 'count' => null],
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status produk">
                    @foreach ($produkStatusFilters as $filter)
                        @php $isStatusActive = $produkStatus === $filter['key']; @endphp
                        <a
                            href="{{ route('pemilik.master-data', ['tab' => 'produk', 'status' => $filter['key'], 'q' => $q !== '' ? $q : null]) }}"
                            @if ($isStatusActive) aria-current="page" @endif
                            class="inline-flex min-h-[44px] sm:min-h-[36px] items-center justify-center gap-1.5 rounded-xl px-3.5 text-xs okcek-tabular transition-colors {{ $isStatusActive ? 'border border-[#0B1405] bg-[#0B1405] font-bold text-[#C7F45B]' : 'border border-[#4A7C0E]/30 bg-white font-semibold text-[#1F3D0D] hover:bg-[#EAFED6] hover:text-[#0B1405]' }}"
                        >
                            <span>{{ $filter['label'] }}</span>
                            @if ($filter['count'] !== null)
                                <span class="font-bold">({{ $filter['count'] }})</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if ($produkStatus === 'arsip')
                    <p class="text-xs font-medium text-[#1F3D0D]">
                        Produk arsip disembunyikan dari halaman stok, dasbor, dan daftar belanja; riwayat transaksi tetap aman.
                    </p>
                @endif
            </div>

            <section data-gsap="reveal" class="okcek-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto" data-lenis-prevent>
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                            <tr>
                                <th scope="col" class="px-4 py-3.5">Produk</th>
                                <th scope="col" class="px-4 py-3.5">Satuan</th>
                                <th scope="col" class="px-4 py-3.5">Kategori</th>
                                <th scope="col" class="px-4 py-3.5">Pemasok</th>
                                <th scope="col" class="px-4 py-3.5">Stok / Min</th>
                                <th scope="col" class="px-4 py-3.5">Status</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#4A7C0E]/15">
                            @forelse ($produkList as $produk)
                                @php
                                    $isActive = (bool) ($produk->is_active ?? true);
                                    $isLow = (bool) $produk->getAttribute('is_di_bawah_minimum');
                                    $bisaDihapus = (bool) $produk->getAttribute('bisa_dihapus');
                                    $isSaved = $savedRowId !== null && (int) $savedRowId === (int) $produk->id;
                                @endphp
                                <tr
                                    data-motion-row
                                    @if ($isSaved) data-saved-row="true" @endif
                                    class="transition-colors {{ $isActive ? 'hover:bg-[#EAFED6]/35' : 'bg-[#EAFED6]/25 hover:bg-[#EAFED6]/50' }}"
                                >
                                    <td class="px-4 py-3.5 font-semibold {{ $isActive ? 'text-[#0B1405]' : 'text-[#1F3D0D]' }}">
                                        {{ $produk->nama }}
                                    </td>
                                    <td class="px-4 py-3.5 text-[#1F3D0D]">
                                        {{ $produk->satuan }}
                                    </td>
                                    <td class="px-4 py-3.5 text-[#1F3D0D]">
                                        {{ $produk->kategori?->nama ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-[#1F3D0D]">
                                        {{ $produk->supplier?->nama ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 font-bold okcek-tabular {{ $isActive ? 'text-[#0B1405]' : 'text-[#1F3D0D]' }}">
                                        {{ $produk->stok_saat_ini }} / {{ $produk->stok_minimum }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-semibold {{ ! $isActive || $isLow ? 'text-[#0B1405]' : 'text-[#1F3D0D]' }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ ! $isActive ? 'bg-[#0B1405]' : ($isLow ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]') }}"
                                                aria-hidden="true"
                                            ></span>
                                            <span>{{ ! $isActive ? 'Diarsipkan' : ($isLow ? 'Di bawah min.' : 'Aman') }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                data-motion-press
                                                data-edit-produk
                                                data-update-url="{{ route('pemilik.produk.update', $produk) }}"
                                                data-id="{{ $produk->id }}"
                                                data-nama="{{ $produk->nama }}"
                                                data-satuan="{{ $produk->satuan }}"
                                                data-kategori-id="{{ $produk->kategori_id }}"
                                                data-supplier-id="{{ $produk->supplier_id }}"
                                                data-stok-minimum="{{ $produk->stok_minimum }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/35 bg-white px-3 text-xs font-semibold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Ubah
                                            </button>

                                            <button
                                                type="button"
                                                data-motion-press
                                                data-confirm-toggle-produk
                                                data-toggle-url="{{ url('/pemilik/produk/' . $produk->id . '/status') }}"
                                                data-toggle-title="{{ $isActive ? 'Arsipkan Produk' : 'Pulihkan Produk' }}"
                                                data-toggle-message="{{ $isActive ? "Arsipkan produk \"{$produk->nama}\"? Produk ini akan disembunyikan dari daftar aktif, halaman stok, dasbor, dan daftar belanja, tetapi histori transaksi tetap aman. Anda dapat memulihkannya kapan saja." : "Pulihkan produk \"{$produk->nama}\" ke daftar produk aktif? Produk akan kembali tampil di halaman stok, dasbor, dan daftar belanja." }}"
                                                data-toggle-submit="{{ $isActive ? 'Ya, Arsipkan' : 'Ya, Pulihkan' }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border px-3 text-xs transition-colors {{ $isActive ? 'border-[#4A7C0E]/35 bg-[#EAFED6]/60 font-semibold text-[#0B1405] hover:bg-[#C7F45B]' : 'border-[#0B1405]/25 bg-[#8FD728] font-bold text-[#0B1405] hover:bg-[#C7F45B]' }}"
                                            >
                                                {{ $isActive ? 'Arsipkan' : 'Pulihkan' }}
                                            </button>

                                            @if ($bisaDihapus)
                                                <button
                                                    type="button"
                                                    data-motion-press
                                                    data-confirm-delete
                                                    data-delete-url="{{ route('pemilik.produk.destroy', $produk) }}"
                                                    data-delete-title="Hapus Produk"
                                                    data-delete-message="Apakah Anda yakin ingin menghapus produk &quot;{{ $produk->nama }}&quot;? Tindakan ini tidak dapat dibatalkan."
                                                    data-delete-submit="Ya, Hapus Produk"
                                                    class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/30 bg-white px-3 text-xs font-semibold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                                                >
                                                    Hapus
                                                </button>
                                            @endif

                                            <a
                                                href="{{ route('riwayat.index', ['produk_id' => $produk->id]) }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/25 px-3 text-xs font-medium text-[#4A7C0E] transition-colors hover:bg-[#EAFED6] hover:text-[#0B1405]"
                                            >
                                                Riwayat
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm space-y-3">
                                            <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                                <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                            </svg>
                                            <p class="text-sm font-semibold text-[#0B1405]">
                                                @if ($q !== '')
                                                    Produk tidak ditemukan untuk pencarian ini.
                                                @elseif ($produkStatus === 'arsip')
                                                    Belum ada produk yang diarsipkan.
                                                @else
                                                    Belum ada produk terdaftar di toko.
                                                @endif
                                            </p>
                                            <p class="text-xs text-[#4A7C0E]">
                                                @if ($q !== '')
                                                    Periksa kata kunci lain atau tampilkan semua produk kembali.
                                                @elseif ($produkStatus === 'arsip')
                                                    Produk yang diarsipkan akan tampil di sini dan tetap bisa dipulihkan kapan saja.
                                                @else
                                                    Tambahkan produk pertama agar staf gudang bisa mulai mencatat barang masuk dan keluar.
                                                @endif
                                            </p>
                                            <div class="pt-1">
                                                @if ($q !== '')
                                                    <a
                                                        href="{{ route('pemilik.master-data', ['tab' => 'produk', 'status' => $produkStatus]) }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                                    >
                                                        Tampilkan Semua Produk
                                                    </a>
                                                @elseif ($produkStatus === 'arsip')
                                                    <a
                                                        href="{{ route('pemilik.master-data', ['tab' => 'produk', 'status' => 'aktif']) }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                                    >
                                                        Lihat Produk Aktif
                                                    </a>
                                                @else
                                                    <button
                                                        type="button"
                                                        data-motion-press
                                                        data-modal-open="modal-produk-tambah"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                                    >
                                                        + Tambah Produk Pertama
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Modal Konfirmasi Arsipkan / Pulihkan Produk --}}
            <x-modal
                id="modal-produk-toggle-status"
                title="Konfirmasi Status Produk"
                maxWidth="max-w-md"
            >
                <div class="space-y-4">
                    <div class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405]/30 bg-[#EAFED6]/45 p-3.5">
                        <span
                            class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                            aria-hidden="true"
                        >!</span>
                        <p id="produk-toggle-pesan" class="text-xs leading-5 text-[#1F3D0D]">
                            Apakah Anda yakin ingin mengubah status produk ini?
                        </p>
                    </div>

                    <form id="form-produk-toggle-status" method="POST" action="#">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $produkStatus }}">
                        <div class="flex flex-wrap items-center justify-end gap-2.5">
                            <button
                                type="button"
                                data-modal-close="modal-produk-toggle-status"
                                data-modal-focus
                                class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                            >
                                Batal
                            </button>
                            <button
                                id="produk-toggle-submit"
                                type="submit"
                                data-motion-press
                                class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                            >
                                Ya, Lanjutkan
                            </button>
                        </div>
                    </form>
                </div>
            </x-modal>

            {{-- Modal Tambah Produk --}}
            <x-modal
                id="modal-produk-tambah"
                title="Tambah Produk Baru"
                subtitle="Lengkapi satuan, kategori, pemasok, serta batas stok minimum produk."
                :open="$isTambahProdukError"
            >
                <form method="POST" action="{{ route('pemilik.produk.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-produk-tambah">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2 space-y-1">
                            <label for="tambah-produk-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                                Nama Produk
                            </label>
                            <input
                                id="tambah-produk-nama"
                                name="nama"
                                type="text"
                                value="{{ $isTambahProdukError ? old('nama') : '' }}"
                                required
                                data-modal-focus
                                placeholder="Contoh: Materai 10.000"
                                aria-invalid="{{ $isTambahProdukError && $errors->has('nama') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahProdukError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isTambahProdukError)
                                @error('nama')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="tambah-produk-satuan" class="block text-xs font-semibold text-[#1F3D0D]">
                                Satuan
                            </label>
                            <input
                                id="tambah-produk-satuan"
                                name="satuan"
                                type="text"
                                value="{{ $isTambahProdukError ? old('satuan') : '' }}"
                                required
                                placeholder="lembar, rim, pak, pcs"
                                aria-invalid="{{ $isTambahProdukError && $errors->has('satuan') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahProdukError && $errors->has('satuan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isTambahProdukError)
                                @error('satuan')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="tambah-produk-stok-min" class="block text-xs font-semibold text-[#1F3D0D]">
                                Batas Stok Minimum
                            </label>
                            <input
                                id="tambah-produk-stok-min"
                                name="stok_minimum"
                                type="number"
                                min="0"
                                step="1"
                                value="{{ $isTambahProdukError ? old('stok_minimum', 5) : 5 }}"
                                required
                                aria-invalid="{{ $isTambahProdukError && $errors->has('stok_minimum') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] okcek-tabular {{ $isTambahProdukError && $errors->has('stok_minimum') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isTambahProdukError)
                                @error('stok_minimum')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="tambah-produk-kategori" class="block text-xs font-semibold text-[#1F3D0D]">
                                Kategori
                            </label>
                            <select
                                id="tambah-produk-kategori"
                                name="kategori_id"
                                required
                                aria-invalid="{{ $isTambahProdukError && $errors->has('kategori_id') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isTambahProdukError && $errors->has('kategori_id') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                                <option value="">Pilih kategori</option>
                                @foreach ($allKategori as $kat)
                                    <option value="{{ $kat->id }}" @selected($isTambahProdukError && (string) old('kategori_id') === (string) $kat->id)>
                                        {{ $kat->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($isTambahProdukError)
                                @error('kategori_id')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="tambah-produk-supplier" class="block text-xs font-semibold text-[#1F3D0D]">
                                Pemasok
                            </label>
                            <select
                                id="tambah-produk-supplier"
                                name="supplier_id"
                                required
                                aria-invalid="{{ $isTambahProdukError && $errors->has('supplier_id') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isTambahProdukError && $errors->has('supplier_id') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                                <option value="">Pilih pemasok</option>
                                @foreach ($allSupplier as $sup)
                                    <option value="{{ $sup->id }}" @selected($isTambahProdukError && (string) old('supplier_id') === (string) $sup->id)>
                                        {{ $sup->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($isTambahProdukError)
                                @error('supplier_id')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="sm:col-span-2 space-y-1">
                            <label for="tambah-produk-stok-awal" class="block text-xs font-semibold text-[#1F3D0D]">
                                Stok Awal (Opsional)
                            </label>
                            <input
                                id="tambah-produk-stok-awal"
                                name="stok_awal"
                                type="number"
                                min="0"
                                step="1"
                                value="{{ $isTambahProdukError ? old('stok_awal', 0) : 0 }}"
                                aria-invalid="{{ $isTambahProdukError && $errors->has('stok_awal') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] okcek-tabular {{ $isTambahProdukError && $errors->has('stok_awal') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            <p class="text-[11px] text-[#4A7C0E]">
                                Jika diisi lebih dari 0, sistem otomatis mencatatnya sebagai barang masuk awal di riwayat.
                            </p>
                            @if ($isTambahProdukError)
                                @error('stok_awal')
                                    <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-produk-tambah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Produk
                        </button>
                    </div>
                </form>
            </x-modal>

            {{-- Modal Ubah Produk (PATCH) --}}
            <x-modal
                id="modal-produk-ubah"
                title="Ubah Data Produk"
                subtitle="Perbarui nama, satuan, kategori, pemasok, atau batas stok minimum. Saldo stok diubah lewat pencatatan barang masuk/keluar."
                :open="$isUbahProdukError"
            >
                <form
                    id="form-produk-ubah"
                    method="POST"
                    action="{{ $isUbahProdukError && $editId !== '' ? url('/pemilik/produk/' . $editId) : '#' }}"
                    class="space-y-4"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_modal" value="modal-produk-ubah">
                    <input type="hidden" id="ubah-produk-id" name="_edit_id" value="{{ $isUbahProdukError ? $editId : '' }}">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2 space-y-1">
                            <label for="ubah-produk-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                                Nama Produk
                            </label>
                            <input
                                id="ubah-produk-nama"
                                name="nama"
                                type="text"
                                value="{{ $isUbahProdukError ? old('nama') : '' }}"
                                required
                                data-modal-focus
                                aria-invalid="{{ $isUbahProdukError && $errors->has('nama') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahProdukError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isUbahProdukError)
                                @error('nama')
                                    <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="ubah-produk-satuan" class="block text-xs font-semibold text-[#1F3D0D]">
                                Satuan
                            </label>
                            <input
                                id="ubah-produk-satuan"
                                name="satuan"
                                type="text"
                                value="{{ $isUbahProdukError ? old('satuan') : '' }}"
                                required
                                aria-invalid="{{ $isUbahProdukError && $errors->has('satuan') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahProdukError && $errors->has('satuan') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isUbahProdukError)
                                @error('satuan')
                                    <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="ubah-produk-stok-min" class="block text-xs font-semibold text-[#1F3D0D]">
                                Batas Stok Minimum
                            </label>
                            <input
                                id="ubah-produk-stok-min"
                                name="stok_minimum"
                                type="number"
                                min="0"
                                step="1"
                                value="{{ $isUbahProdukError ? old('stok_minimum') : '' }}"
                                required
                                aria-invalid="{{ $isUbahProdukError && $errors->has('stok_minimum') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] okcek-tabular {{ $isUbahProdukError && $errors->has('stok_minimum') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                            @if ($isUbahProdukError)
                                @error('stok_minimum')
                                    <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="ubah-produk-kategori" class="block text-xs font-semibold text-[#1F3D0D]">
                                Kategori
                            </label>
                            <select
                                id="ubah-produk-kategori"
                                name="kategori_id"
                                required
                                aria-invalid="{{ $isUbahProdukError && $errors->has('kategori_id') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahProdukError && $errors->has('kategori_id') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                                <option value="">Pilih kategori</option>
                                @foreach ($allKategori as $kat)
                                    <option value="{{ $kat->id }}" @selected($isUbahProdukError && (string) old('kategori_id') === (string) $kat->id)>
                                        {{ $kat->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($isUbahProdukError)
                                @error('kategori_id')
                                    <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="space-y-1">
                            <label for="ubah-produk-supplier" class="block text-xs font-semibold text-[#1F3D0D]">
                                Pemasok
                            </label>
                            <select
                                id="ubah-produk-supplier"
                                name="supplier_id"
                                required
                                aria-invalid="{{ $isUbahProdukError && $errors->has('supplier_id') ? 'true' : 'false' }}"
                                class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahProdukError && $errors->has('supplier_id') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                            >
                                <option value="">Pilih pemasok</option>
                                @foreach ($allSupplier as $sup)
                                    <option value="{{ $sup->id }}" @selected($isUbahProdukError && (string) old('supplier_id') === (string) $sup->id)>
                                        {{ $sup->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($isUbahProdukError)
                                @error('supplier_id')
                                    <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-produk-ubah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </x-modal>

        {{-- ================================================================= --}}
        {{-- TAB 2: KATEGORI (FR-03)                                           --}}
        {{-- ================================================================= --}}
        @elseif ($tab === 'kategori')
            <section data-gsap="reveal" class="okcek-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto" data-lenis-prevent>
                    <table class="w-full min-w-[540px] text-left text-sm">
                        <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                            <tr>
                                <th scope="col" class="px-4 py-3.5">Nama Kategori</th>
                                <th scope="col" class="px-4 py-3.5">Pemakaian Produk</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#4A7C0E]/15">
                            @forelse ($kategoriList as $kategori)
                                @php
                                    $isLocked = $kategori->produk_count > 0;
                                    $isSaved = $savedRowId !== null && (int) $savedRowId === (int) $kategori->id;
                                @endphp
                                <tr
                                    data-motion-row
                                    @if ($isSaved) data-saved-row="true" @endif
                                    class="transition-colors hover:bg-[#EAFED6]/35"
                                >
                                    <td class="px-4 py-3.5 font-semibold text-[#0B1405]">
                                        {{ $kategori->nama }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-semibold okcek-tabular {{ $isLocked ? 'text-[#0B1405]' : 'text-[#4A7C0E]' }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $isLocked ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}" aria-hidden="true"></span>
                                            <span>{{ $isLocked ? "Dipakai {$kategori->produk_count} produk (Terkunci)" : 'Belum dipakai produk' }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                data-motion-press
                                                data-edit-kategori
                                                data-update-url="{{ route('pemilik.kategori.update', $kategori) }}"
                                                data-id="{{ $kategori->id }}"
                                                data-nama="{{ $kategori->nama }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/35 bg-white px-3 text-xs font-semibold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Ubah
                                            </button>

                                            <button
                                                type="button"
                                                data-motion-press
                                                data-confirm-delete
                                                data-delete-url="{{ route('pemilik.kategori.destroy', $kategori) }}"
                                                data-delete-title="Hapus Kategori"
                                                data-delete-message="{{ $isLocked ? "Kategori \"{$kategori->nama}\" masih dipakai oleh {$kategori->produk_count} produk. Sistem akan menolak penghapusan sebelum produk terkait dipindahkan." : "Apakah Anda yakin ingin menghapus kategori \"{$kategori->nama}\"?" }}"
                                                data-delete-submit="Hapus Kategori"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/30 bg-white px-3 text-xs font-semibold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Hapus Kategori
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm space-y-3">
                                            <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                                <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                            </svg>
                                            <p class="text-sm font-semibold text-[#0B1405]">
                                                {{ $q !== '' ? 'Kategori tidak ditemukan untuk pencarian ini.' : 'Belum ada kategori produk.' }}
                                            </p>
                                            <p class="text-xs text-[#4A7C0E]">
                                                {{ $q !== '' ? 'Periksa kata kunci lain atau tampilkan semua kategori kembali.' : 'Tambahkan kategori untuk mengelompokkan barang toko agar mudah disaring.' }}
                                            </p>
                                            <div class="pt-1">
                                                @if ($q !== '')
                                                    <a
                                                        href="{{ route('pemilik.master-data', ['tab' => 'kategori']) }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                                    >
                                                        Tampilkan Semua Kategori
                                                    </a>
                                                @else
                                                    <button
                                                        type="button"
                                                        data-motion-press
                                                        data-modal-open="modal-kategori-tambah"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                                    >
                                                        + Tambah Kategori
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Modal Tambah Kategori --}}
            <x-modal
                id="modal-kategori-tambah"
                title="Tambah Kategori Baru"
                subtitle="Buat kelompok barang baru agar produk toko lebih mudah disaring."
                maxWidth="max-w-md"
                :open="$isTambahKategoriError"
            >
                <form method="POST" action="{{ route('pemilik.kategori.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-kategori-tambah">

                    <div class="space-y-1">
                        <label for="tambah-kategori-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Kategori
                        </label>
                        <input
                            id="tambah-kategori-nama"
                            name="nama"
                            type="text"
                            value="{{ $isTambahKategoriError ? old('nama') : '' }}"
                            required
                            data-modal-focus
                            placeholder="Contoh: Kemasan"
                            aria-invalid="{{ $isTambahKategoriError && $errors->has('nama') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahKategoriError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isTambahKategoriError)
                            @error('nama')
                                <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-kategori-tambah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </x-modal>

            {{-- Modal Ubah Kategori (PATCH) --}}
            <x-modal
                id="modal-kategori-ubah"
                title="Ubah Nama Kategori"
                subtitle="Perubahan nama kategori akan langsung memperbarui tampilan semua produk di dalamnya."
                maxWidth="max-w-md"
                :open="$isUbahKategoriError"
            >
                <form
                    id="form-kategori-ubah"
                    method="POST"
                    action="{{ $isUbahKategoriError && $editId !== '' ? url('/pemilik/kategori/' . $editId) : '#' }}"
                    class="space-y-4"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_modal" value="modal-kategori-ubah">
                    <input type="hidden" id="ubah-kategori-id" name="_edit_id" value="{{ $isUbahKategoriError ? $editId : '' }}">

                    <div class="space-y-1">
                        <label for="ubah-kategori-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Kategori
                        </label>
                        <input
                            id="ubah-kategori-nama"
                            name="nama"
                            type="text"
                            value="{{ $isUbahKategoriError ? old('nama') : '' }}"
                            required
                            data-modal-focus
                            aria-invalid="{{ $isUbahKategoriError && $errors->has('nama') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahKategoriError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isUbahKategoriError)
                            @error('nama')
                                <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-kategori-ubah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </x-modal>

        {{-- ================================================================= --}}
        {{-- TAB 3: PEMASOK / SUPPLIER (FR-03)                                 --}}
        {{-- ================================================================= --}}
        @else
            <section data-gsap="reveal" class="okcek-card rounded-2xl overflow-hidden">
                <div class="overflow-x-auto" data-lenis-prevent>
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                            <tr>
                                <th scope="col" class="px-4 py-3.5">Nama Pemasok</th>
                                <th scope="col" class="px-4 py-3.5">Kontak</th>
                                <th scope="col" class="px-4 py-3.5">Produk Dipasok</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#4A7C0E]/15">
                            @forelse ($supplierList as $supplier)
                                @php
                                    $isLocked = $supplier->produk_count > 0;
                                    $isSaved = $savedRowId !== null && (int) $savedRowId === (int) $supplier->id;
                                @endphp
                                <tr
                                    data-motion-row
                                    @if ($isSaved) data-saved-row="true" @endif
                                    class="transition-colors hover:bg-[#EAFED6]/35"
                                >
                                    <td class="px-4 py-3.5 font-semibold text-[#0B1405]">
                                        {{ $supplier->nama }}
                                    </td>
                                    <td class="px-4 py-3.5 text-[#1F3D0D] okcek-tabular">
                                        {{ $supplier->kontak ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-semibold okcek-tabular {{ $isLocked ? 'text-[#0B1405]' : 'text-[#4A7C0E]' }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $isLocked ? 'bg-[#8FD728]' : 'bg-[#4A7C0E]' }}" aria-hidden="true"></span>
                                            <span>{{ $isLocked ? "Dipakai {$supplier->produk_count} produk (Terkunci)" : 'Belum memasok produk' }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                data-motion-press
                                                data-edit-supplier
                                                data-update-url="{{ route('pemilik.supplier.update', $supplier) }}"
                                                data-id="{{ $supplier->id }}"
                                                data-nama="{{ $supplier->nama }}"
                                                data-kontak="{{ $supplier->kontak ?? '' }}"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/35 bg-white px-3 text-xs font-semibold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Ubah
                                            </button>

                                            <button
                                                type="button"
                                                data-motion-press
                                                data-confirm-delete
                                                data-delete-url="{{ route('pemilik.supplier.destroy', $supplier) }}"
                                                data-delete-title="Hapus Pemasok"
                                                data-delete-message="{{ $isLocked ? "Pemasok \"{$supplier->nama}\" masih dipakai oleh {$supplier->produk_count} produk. Sistem akan menolak penghapusan sebelum produk terkait dipindahkan." : "Apakah Anda yakin ingin menghapus pemasok \"{$supplier->nama}\"?" }}"
                                                data-delete-submit="Hapus Pemasok"
                                                class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-lg border border-[#4A7C0E]/30 bg-white px-3 text-xs font-semibold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                                            >
                                                Hapus Pemasok
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center">
                                        <div class="mx-auto max-w-sm space-y-3">
                                            <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                                <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                            </svg>
                                            <p class="text-sm font-semibold text-[#0B1405]">
                                                {{ $q !== '' ? 'Pemasok tidak ditemukan untuk pencarian ini.' : 'Belum ada data pemasok.' }}
                                            </p>
                                            <p class="text-xs text-[#4A7C0E]">
                                                {{ $q !== '' ? 'Periksa kata kunci lain atau tampilkan semua pemasok kembali.' : 'Tambahkan data agen atau toko pemasok agar daftar belanja dapat dikelompokkan otomatis.' }}
                                            </p>
                                            <div class="pt-1">
                                                @if ($q !== '')
                                                    <a
                                                        href="{{ route('pemilik.master-data', ['tab' => 'pemasok']) }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                                                    >
                                                        Tampilkan Semua Pemasok
                                                    </a>
                                                @else
                                                    <button
                                                        type="button"
                                                        data-motion-press
                                                        data-modal-open="modal-supplier-tambah"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                                    >
                                                        + Tambah Pemasok
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Modal Tambah Pemasok --}}
            <x-modal
                id="modal-supplier-tambah"
                title="Tambah Pemasok Baru"
                subtitle="Catat nama agen atau toko grosir beserta kontak yang bisa dihubungi saat belanja."
                maxWidth="max-w-md"
                :open="$isTambahSupplierError"
            >
                <form method="POST" action="{{ route('pemilik.supplier.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="modal-supplier-tambah">

                    <div class="space-y-1">
                        <label for="tambah-supplier-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Pemasok
                        </label>
                        <input
                            id="tambah-supplier-nama"
                            name="nama"
                            type="text"
                            value="{{ $isTambahSupplierError ? old('nama') : '' }}"
                            required
                            data-modal-focus
                            placeholder="Contoh: CV Sumber Kertas"
                            aria-invalid="{{ $isTambahSupplierError && $errors->has('nama') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahSupplierError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isTambahSupplierError)
                            @error('nama')
                                <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label for="tambah-supplier-kontak" class="block text-xs font-semibold text-[#1F3D0D]">
                            Kontak (Opsional)
                        </label>
                        <input
                            id="tambah-supplier-kontak"
                            name="kontak"
                            type="text"
                            value="{{ $isTambahSupplierError ? old('kontak') : '' }}"
                            placeholder="No. telepon / WhatsApp / alamat singkat"
                            aria-invalid="{{ $isTambahSupplierError && $errors->has('kontak') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahSupplierError && $errors->has('kontak') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isTambahSupplierError)
                            @error('kontak')
                                <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-supplier-tambah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Pemasok
                        </button>
                    </div>
                </form>
            </x-modal>

            {{-- Modal Ubah Pemasok (PATCH) --}}
            <x-modal
                id="modal-supplier-ubah"
                title="Ubah Data Pemasok"
                subtitle="Perbarui nama atau informasi kontak pemasok."
                maxWidth="max-w-md"
                :open="$isUbahSupplierError"
            >
                <form
                    id="form-supplier-ubah"
                    method="POST"
                    action="{{ $isUbahSupplierError && $editId !== '' ? url('/pemilik/supplier/' . $editId) : '#' }}"
                    class="space-y-4"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_modal" value="modal-supplier-ubah">
                    <input type="hidden" id="ubah-supplier-id" name="_edit_id" value="{{ $isUbahSupplierError ? $editId : '' }}">

                    <div class="space-y-1">
                        <label for="ubah-supplier-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Pemasok
                        </label>
                        <input
                            id="ubah-supplier-nama"
                            name="nama"
                            type="text"
                            value="{{ $isUbahSupplierError ? old('nama') : '' }}"
                            required
                            data-modal-focus
                            aria-invalid="{{ $isUbahSupplierError && $errors->has('nama') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahSupplierError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isUbahSupplierError)
                            @error('nama')
                                <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label for="ubah-supplier-kontak" class="block text-xs font-semibold text-[#1F3D0D]">
                            Kontak (Opsional)
                        </label>
                        <input
                            id="ubah-supplier-kontak"
                            name="kontak"
                            type="text"
                            value="{{ $isUbahSupplierError ? old('kontak') : '' }}"
                            aria-invalid="{{ $isUbahSupplierError && $errors->has('kontak') ? 'true' : 'false' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] {{ $isUbahSupplierError && $errors->has('kontak') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @if ($isUbahSupplierError)
                            @error('kontak')
                                <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                        <button
                            type="button"
                            data-modal-close="modal-supplier-ubah"
                            class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            data-motion-press
                            class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus Bersama (Produk / Kategori / Pemasok) --}}
    <x-modal
        id="modal-konfirmasi-hapus"
        title="Konfirmasi Hapus Data"
        maxWidth="max-w-md"
    >
        <div class="space-y-4">
            <div class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405]/30 bg-[#EAFED6]/45 p-3.5">
                <span
                    class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                    aria-hidden="true"
                >!</span>
                <p id="hapus-modal-pesan" class="text-xs leading-5 text-[#1F3D0D]">
                    Apakah Anda yakin ingin menghapus data ini?
                </p>
            </div>

            <form id="form-konfirmasi-hapus" method="POST" action="#">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-center justify-end gap-2.5">
                    <button
                        type="button"
                        data-modal-close="modal-konfirmasi-hapus"
                        data-modal-focus
                        class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Batal
                    </button>
                    <button
                        id="hapus-modal-submit"
                        type="submit"
                        data-motion-press
                        class="min-h-[44px] rounded-xl border-[1.5px] border-[#0B1405] bg-[#0B1405] px-5 text-xs font-bold text-[#EAFED6] transition-colors hover:bg-[#1F3D0D]"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
@endsection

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

            // Handler Modal Ubah Produk
            const formProdukUbah = document.getElementById('form-produk-ubah');
            document.querySelectorAll('[data-edit-produk]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formProdukUbah) return;
                    clearModalErrors(formProdukUbah);
                    formProdukUbah.setAttribute('action', btn.dataset.updateUrl || '#');
                    document.getElementById('ubah-produk-id').value = btn.dataset.id || '';
                    document.getElementById('ubah-produk-nama').value = btn.dataset.nama || '';
                    document.getElementById('ubah-produk-satuan').value = btn.dataset.satuan || '';
                    document.getElementById('ubah-produk-kategori').value = btn.dataset.kategoriId || '';
                    document.getElementById('ubah-produk-supplier').value = btn.dataset.supplierId || '';
                    document.getElementById('ubah-produk-stok-min').value = btn.dataset.stokMinimum ?? '0';
                    window.openOkcekModal?.('modal-produk-ubah', btn);
                });
            });

            // Handler Modal Ubah Kategori
            const formKategoriUbah = document.getElementById('form-kategori-ubah');
            document.querySelectorAll('[data-edit-kategori]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formKategoriUbah) return;
                    clearModalErrors(formKategoriUbah);
                    formKategoriUbah.setAttribute('action', btn.dataset.updateUrl || '#');
                    document.getElementById('ubah-kategori-id').value = btn.dataset.id || '';
                    document.getElementById('ubah-kategori-nama').value = btn.dataset.nama || '';
                    window.openOkcekModal?.('modal-kategori-ubah', btn);
                });
            });

            // Handler Modal Ubah Pemasok
            const formSupplierUbah = document.getElementById('form-supplier-ubah');
            document.querySelectorAll('[data-edit-supplier]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formSupplierUbah) return;
                    clearModalErrors(formSupplierUbah);
                    formSupplierUbah.setAttribute('action', btn.dataset.updateUrl || '#');
                    document.getElementById('ubah-supplier-id').value = btn.dataset.id || '';
                    document.getElementById('ubah-supplier-nama').value = btn.dataset.nama || '';
                    document.getElementById('ubah-supplier-kontak').value = btn.dataset.kontak || '';
                    window.openOkcekModal?.('modal-supplier-ubah', btn);
                });
            });

            // Handler Modal Konfirmasi Arsipkan / Pulihkan Produk
            const formToggleProduk = document.getElementById('form-produk-toggle-status');
            const toggleProdukTitle = document.getElementById('modal-produk-toggle-status-title');
            const toggleProdukPesan = document.getElementById('produk-toggle-pesan');
            const toggleProdukSubmit = document.getElementById('produk-toggle-submit');
            document.querySelectorAll('[data-confirm-toggle-produk]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formToggleProduk) return;
                    formToggleProduk.setAttribute('action', btn.dataset.toggleUrl || '#');
                    if (toggleProdukTitle) toggleProdukTitle.textContent = btn.dataset.toggleTitle || 'Konfirmasi Status Produk';
                    if (toggleProdukPesan) toggleProdukPesan.textContent = btn.dataset.toggleMessage || 'Apakah Anda yakin ingin mengubah status produk ini?';
                    if (toggleProdukSubmit) toggleProdukSubmit.textContent = btn.dataset.toggleSubmit || 'Ya, Lanjutkan';
                    window.openOkcekModal?.('modal-produk-toggle-status', btn);
                });
            });

            // Handler Modal Konfirmasi Hapus
            const formHapus = document.getElementById('form-konfirmasi-hapus');
            const hapusTitle = document.getElementById('modal-konfirmasi-hapus-title');
            const hapusPesan = document.getElementById('hapus-modal-pesan');
            const hapusSubmit = document.getElementById('hapus-modal-submit');
            document.querySelectorAll('[data-confirm-delete]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formHapus) return;
                    formHapus.setAttribute('action', btn.dataset.deleteUrl || '#');
                    if (hapusTitle) hapusTitle.textContent = btn.dataset.deleteTitle || 'Konfirmasi Hapus Data';
                    if (hapusPesan) hapusPesan.textContent = btn.dataset.deleteMessage || 'Apakah Anda yakin ingin menghapus data ini?';
                    if (hapusSubmit) hapusSubmit.textContent = btn.dataset.deleteSubmit || 'Ya, Hapus';
                    window.openOkcekModal?.('modal-konfirmasi-hapus', btn);
                });
            });
        });
    </script>
@endpush
