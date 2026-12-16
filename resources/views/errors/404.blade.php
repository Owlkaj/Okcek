<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan — Okcek</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/okcek-icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="okcek-surface-light min-h-screen flex items-center justify-center px-4 py-10 antialiased">
    @php
        $user = auth()->user();
        $homeUrl = $user
            ? ($user->isPemilik() ? url('/pemilik/dasbor') : url('/stok'))
            : url('/login');
        $homeLabel = $user ? 'Kembali ke Beranda' : 'Ke Halaman Masuk';
    @endphp

    <main class="okcek-card w-full max-w-lg rounded-2xl border border-[#4A7C0E]/35 p-8 space-y-6">
        <div class="flex items-center justify-between gap-4">
            <x-okcek-logo variant="light" size="md" />
            <span class="text-xs font-bold uppercase tracking-[0.14em] text-[#4A7C0E] okcek-tabular">
                HTTP 404
            </span>
        </div>

        <div class="space-y-2">
            <h1 class="text-xl font-bold text-[#0B1405]">
                Halaman atau Data Tidak Ditemukan
            </h1>
            <p class="text-sm leading-6 text-[#1F3D0D]">
                Data yang Anda cari sudah dihapus atau alamat halaman tidak tersedia. Silakan kembali ke halaman utama Okcek.
            </p>
        </div>

        <div class="pt-2">
            <a
                href="{{ $homeUrl }}"
                data-motion-press
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-5 py-2.5 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
            >
                {{ $homeLabel }}
            </a>
        </div>
    </main>
</body>
</html>
