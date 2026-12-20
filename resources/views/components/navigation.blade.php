@props([
    'role' => null,       // 'pemilik' | 'staf' (otomatis baca auth() jika null)
    'userName' => null,
    'shopName' => null,
    'shoppingCount' => null,
    'activeMenu' => '',   // 'dasbor' | 'belanja' | 'master' | 'riwayat' | 'staf' | 'stok'
])

@php
    $user = auth()->user();
    $resolvedRole = strtolower($role ?? $user?->role ?? 'staf');
    $isOwner = $resolvedRole === 'pemilik';

    $displayName = $userName ?? $user?->nama ?? ($isOwner ? 'Sari Rahmawati' : 'Raka Pratama');
    $displayShopName = filled($shopName)
        ? $shopName
        : (filled($namaTokoAktif ?? null) ? $namaTokoAktif : 'Okcek Inventaris UMKM');
    $roleLabel = $isOwner ? 'PEMILIK TOKO' : 'STAF GUDANG';

    $trimmedName = trim((string) $displayName);
    $words = $trimmedName === '' ? [] : preg_split('/\s+/u', $trimmedName, -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) >= 2) {
        $initials = mb_strtoupper(
            mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr($words[1], 0, 1, 'UTF-8'),
            'UTF-8'
        );
    } elseif (count($words) === 1) {
        $initials = mb_strtoupper(mb_substr($words[0], 0, 2, 'UTF-8'), 'UTF-8');
    } else {
        $initials = 'OK';
    }

    $ownerMenus = [
        ['key' => 'dasbor',  'label' => 'Dasbor Pemilik',    'short' => 'Dasbor',  'href' => url('/pemilik/dasbor'),         'count' => null],
        ['key' => 'belanja', 'label' => 'Daftar Belanja',    'short' => 'Belanja', 'href' => url('/pemilik/daftar-belanja'), 'count' => $shoppingCount],
        ['key' => 'master',  'label' => 'Master Data',       'short' => 'Produk',  'href' => url('/pemilik/master-data'),    'count' => null],
        ['key' => 'riwayat', 'label' => 'Riwayat & Koreksi', 'short' => 'Riwayat', 'href' => url('/riwayat'),                'count' => null],
        ['key' => 'staf',    'label' => 'Akun Staf',         'short' => 'Staf',    'href' => url('/pemilik/staf'),           'count' => null],
    ];

    $staffMenus = [
        ['key' => 'stok',    'label' => 'Daftar Produk & Catat', 'short' => 'Stok & Catat',      'href' => url('/stok'),    'count' => null],
        ['key' => 'riwayat', 'label' => 'Riwayat Transaksi',     'short' => 'Riwayat Transaksi', 'href' => url('/riwayat'), 'count' => null],
    ];

    $menus = $isOwner ? $ownerMenus : $staffMenus;
    $bottomMenus = $isOwner ? array_slice($ownerMenus, 0, 4) : $staffMenus;
    $logoutAction = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#';
@endphp

{{-- 1. SIDEBAR DESKTOP (248px, >= 1024px) --}}
<aside
    aria-label="Navigasi utama"
    data-lenis-prevent
    class="okcek-dark-surface okcek-no-print hidden lg:flex lg:w-[248px] lg:shrink-0 lg:flex-col lg:justify-between lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto bg-[#0B1405] bg-cover bg-center border-r border-[#4A7C0E]/25 px-5 py-6 text-[#EAFED6]"
    style="background-image: url('{{ asset('assets/backgrounds/bg-dark-sidebar.png') }}');"
>
    <div class="space-y-6">
        {{-- Logo + Peran (tanpa pill box) --}}
        <div class="space-y-1.5">
            <a href="{{ $isOwner ? url('/pemilik/dasbor') : url('/stok') }}" class="inline-flex">
                <x-okcek-logo variant="dark" size="md" />
            </a>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#C7F45B]">
                {{ $roleLabel }}
            </p>
        </div>

        {{-- Daftar Menu Utama --}}
        <nav class="space-y-1" aria-label="Menu aplikasi">
            @foreach ($menus as $item)
                @php $isActive = $activeMenu === $item['key']; @endphp
                <a
                    href="{{ $item['href'] }}"
                    @if ($isActive) aria-current="page" @endif
                    class="flex min-h-[42px] items-center justify-between rounded-xl px-3.5 py-2.5 text-[13px] transition-colors {{ $isActive ? 'border border-[#C7F45B]/45 bg-[#1F3D0D]/80 font-bold text-[#EAFED6]' : 'border border-transparent font-medium text-[#EAFED6]/80 hover:bg-[#1F3D0D]/45 hover:text-[#EAFED6]' }}"
                >
                    <span class="flex items-center gap-2.5">
                        <span
                            class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-[#C7F45B]' : 'bg-[#8FD728]/35' }}"
                            aria-hidden="true"
                        ></span>
                        <span>{{ $item['label'] }}</span>
                    </span>

                    @if (!is_null($item['count']))
                        <span class="text-xs font-bold tabular-nums {{ $isActive ? 'text-[#C7F45B]' : 'text-[#8FD728]' }}">
                            {{ $item['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Tombol Pintas Pemilik / Kotak Info Akses Staf --}}
        @if ($isOwner)
            <a
                href="{{ route('stok.index', ['catat' => 1]) }}"
                data-motion-press
                data-catat-cepat-trigger
                data-catat-mode="global"
                data-catat-tipe="masuk"
                class="flex w-full min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
            >
                + Catat Stok Cepat
            </a>
        @else
            <div class="rounded-xl border border-[#C7F45B]/25 bg-[#0B1405]/65 p-3.5 text-xs leading-5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-[#C7F45B]">
                    AKSES STAF GUDANG
                </p>
                <p class="mt-1 text-[#EAFED6]/85">
                    Hanya menampilkan menu operasional gudang.
                </p>
            </div>
        @endif
    </div>

    {{-- Kartu Profil Bawah + Tombol Keluar --}}
    <div class="mt-6 flex items-center justify-between gap-2 rounded-xl border border-[#C7F45B]/20 bg-[#0B1405]/70 p-3">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#1F3D0D] text-xs font-bold text-[#C7F45B]">
                {{ $initials }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-[#EAFED6]">{{ $displayName }}</p>
                <p class="truncate text-[11px] text-[#EAFED6]/75">{{ $displayShopName }}</p>
            </div>
        </div>

        <form method="POST" action="{{ $logoutAction }}">
            @csrf
            <button
                type="submit"
                @if ($logoutAction === '#') onclick="event.preventDefault()" @endif
                class="min-h-[36px] rounded-lg px-2.5 text-xs font-semibold text-[#EAFED6] hover:bg-[#1F3D0D] hover:text-[#C7F45B]"
            >
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- 2. HEADER MOBILE & TABLET (< 1024px, tap target >= 44x44px) --}}
<header
    class="okcek-dark-surface okcek-no-print sticky top-0 z-30 flex items-center justify-between bg-[#0B1405] bg-cover bg-center px-4 py-3 text-[#EAFED6] lg:hidden"
    style="background-image: url('{{ asset('assets/backgrounds/bg-dark-header.png') }}');"
>
    <div class="flex items-center gap-3">
        {{-- Tombol Menu Drawer Khusus Tablet (640px-1023px) --}}
        <button
            type="button"
            data-tablet-nav-open
            aria-expanded="false"
            aria-controls="tablet-nav-drawer"
            aria-label="Buka menu navigasi"
            class="hidden sm:inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-[#C7F45B]/30 text-[#EAFED6] hover:bg-[#1F3D0D]"
        >
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 5H17M3 10H17M3 15H17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </button>

        <div>
            <x-okcek-logo variant="dark" size="sm" />
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-[#C7F45B]">
                {{ $roleLabel }}
            </p>
        </div>
    </div>

    {{-- Avatar Dropdown (>= 44x44px sesuai catatan audit morales) --}}
    <div class="relative">
        <button
            id="mobile-avatar-btn"
            type="button"
            aria-expanded="false"
            aria-controls="mobile-avatar-menu"
            aria-label="Menu profil {{ $displayName }}"
            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#C7F45B]/30 bg-[#1F3D0D]/75 px-3 text-xs font-bold text-[#EAFED6]"
        >
            <span>{{ $initials }}</span>
            <svg class="h-3.5 w-3.5 text-[#C7F45B]" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>

        <div
            id="mobile-avatar-menu"
            class="hidden absolute right-0 mt-2 w-56 rounded-xl border border-[#C7F45B]/30 bg-[#0B1405] p-2 shadow-xl"
        >
            <div class="border-b border-[#C7F45B]/20 px-3 py-2">
                <p class="text-xs font-bold text-[#EAFED6]">{{ $displayName }}</p>
                <p class="text-[11px] text-[#C7F45B]">{{ $displayShopName }}</p>
            </div>

            @if ($isOwner)
                <a
                    href="{{ url('/pemilik/staf') }}"
                    class="mt-1 flex min-h-[44px] min-w-[44px] items-center rounded-lg px-3 text-xs font-semibold text-[#EAFED6] hover:bg-[#1F3D0D]"
                >
                    Akun Staf
                </a>
            @endif

            <form method="POST" action="{{ $logoutAction }}" class="mt-1">
                @csrf
                <button
                    type="submit"
                    @if ($logoutAction === '#') onclick="event.preventDefault()" @endif
                    class="flex w-full min-h-[44px] min-w-[44px] items-center rounded-lg px-3 text-left text-xs font-semibold text-[#C7F45B] hover:bg-[#1F3D0D]"
                >
                    Keluar
                </button>
            </form>
        </div>
    </div>
</header>

{{-- 3. DRAWER MENU TABLET (640px-1023px) --}}
<div
    id="tablet-nav-backdrop"
    aria-hidden="true"
    class="okcek-no-print hidden fixed inset-0 z-40 bg-[#0B1405]/60 lg:hidden"
></div>
<aside
    id="tablet-nav-drawer"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    data-lenis-prevent
    aria-label="Menu navigasi tablet"
    class="okcek-dark-surface okcek-no-print hidden fixed inset-y-0 left-0 z-50 w-[260px] flex-col justify-between overflow-y-auto bg-[#0B1405] p-5 text-[#EAFED6] lg:hidden"
>
    <div class="space-y-5">
        <div class="flex items-center justify-between">
            <x-okcek-logo variant="dark" size="sm" />
            <button
                type="button"
                data-tablet-nav-close
                aria-label="Tutup menu navigasi"
                class="min-h-[44px] min-w-[44px] rounded-xl text-xs font-semibold text-[#C7F45B] hover:bg-[#1F3D0D]"
            >
                Tutup
            </button>
        </div>

        <nav class="space-y-1" aria-label="Menu aplikasi tablet">
            @foreach ($menus as $item)
                @php $isActive = $activeMenu === $item['key']; @endphp
                <a
                    href="{{ $item['href'] }}"
                    @if ($isActive) aria-current="page" @endif
                    class="flex min-h-[44px] items-center justify-between rounded-xl px-3.5 text-sm {{ $isActive ? 'border border-[#C7F45B]/45 bg-[#1F3D0D] font-bold text-[#EAFED6]' : 'text-[#EAFED6]/85 hover:bg-[#1F3D0D]/50' }}"
                >
                    <span>{{ $item['label'] }}</span>
                    @if (!is_null($item['count']))
                        <span class="text-xs font-bold tabular-nums text-[#C7F45B]">{{ $item['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if ($isOwner)
            <a
                href="{{ route('stok.index', ['catat' => 1]) }}"
                data-motion-press
                data-catat-cepat-trigger
                data-catat-mode="global"
                data-catat-tipe="masuk"
                class="flex w-full min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
            >
                + Catat Stok Cepat
            </a>
        @endif
    </div>
</aside>

{{-- 4. BOTTOM NAVIGATION MOBILE (< 640px: 4 Menu Pemilik / 2 Menu Staf) --}}
<nav
    aria-label="Navigasi bawah mobile"
    class="okcek-dark-surface okcek-no-print fixed inset-x-0 bottom-0 z-30 border-t border-[#4A7C0E]/35 bg-[#0B1405] sm:hidden"
>
    <div class="grid {{ $isOwner ? 'grid-cols-4' : 'grid-cols-2' }}">
        @foreach ($bottomMenus as $item)
            @php $isActive = $activeMenu === $item['key']; @endphp
            <a
                href="{{ $item['href'] }}"
                @if ($isActive) aria-current="page" @endif
                class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-2 text-center text-[11px] {{ $isActive ? 'font-bold text-[#C7F45B]' : 'font-medium text-[#EAFED6]/80' }}"
            >
                <span class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-[#C7F45B]' : 'bg-transparent' }}" aria-hidden="true"></span>
                <span class="tabular-nums">
                    {{ $item['short'] }}@if (!is_null($item['count'])) ({{ $item['count'] }})@endif
                </span>
            </a>
        @endforeach
    </div>
</nav>