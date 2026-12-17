<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gangguan Server — Okcek</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/okcek-icon.svg') }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            body { margin: 0; font-family: ui-sans-serif, system-ui, sans-serif; background-color: #EAFED6; color: #0B1405; }
            .okcek-card { background-color: #FFFFFF; }
        </style>
    @endif
</head>
<body class="okcek-surface-light min-h-screen flex items-center justify-center px-4 py-10 antialiased">
    @php
        $user = null;
        try {
            $user = auth()->user();
        } catch (\Throwable) {
            $user = null;
        }

        $homeUrl = $user
            ? ($user->isPemilik() ? url('/pemilik/dasbor') : url('/stok'))
            : url('/login');
        $homeLabel = $user ? 'Kembali ke Beranda' : 'Ke Halaman Masuk';
    @endphp

    <main class="okcek-card w-full max-w-lg rounded-2xl border-[1.5px] border-[#0B1405] p-8 space-y-6">
        <div class="flex items-center justify-between gap-4">
            <x-okcek-logo variant="light" size="md" />
            <span class="text-xs font-bold uppercase tracking-[0.14em] text-[#4A7C0E] okcek-tabular">
                HTTP 500
            </span>
        </div>

        <div class="flex items-start gap-3.5">
            <span
                class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-sm font-bold text-[#C7F45B]"
                aria-hidden="true"
            >!</span>
            <div class="space-y-2">
                <h1 class="text-xl font-bold text-[#0B1405]">
                    Terjadi Gangguan pada Server
                </h1>
                <p class="text-sm leading-6 text-[#1F3D0D]">
                    Permintaan Anda belum dapat diproses karena gangguan sementara pada sistem. Data stok tetap aman dan silakan coba beberapa saat lagi.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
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
