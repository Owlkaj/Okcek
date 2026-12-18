<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk — Okcek</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/okcek-icon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('assets/logo/okcek-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased selection:bg-[#C7F45B] selection:text-[#0B1405]">
    <a
        href="#login-form-card"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-[#0B1405] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-[#EAFED6]"
    >
        Langsung ke formulir masuk
    </a>

    <div class="min-h-screen grid lg:grid-cols-12">
        {{-- Panel Kiri Gelap (Brand & Pratinjau Peringatan Stok) --}}
        <section
            data-gsap="login-hero"
            class="okcek-dark-surface relative flex flex-col justify-between bg-[#0B1405] bg-cover bg-center px-6 py-8 text-[#EAFED6] sm:px-10 sm:py-10 lg:col-span-5 lg:px-12 lg:py-12"
            style="background-image: url('{{ asset('assets/backgrounds/bg-dark-hero.png') }}');"
        >
            <div class="space-y-8">
                <x-okcek-logo variant="dark" size="login" />

                <div class="space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#C7F45B]">
                        INVENTARIS UMKM · PREDIKSI STOK 30 HARI
                    </p>
                    <h1 class="text-2xl font-bold leading-tight text-[#EAFED6] sm:text-3xl lg:text-[38px] lg:leading-[46px]">
                        Cek stok sebelum habis, bukan sesudahnya.
                    </h1>
                    <p class="max-w-md text-sm leading-6 text-[#EAFED6]/80">
                        Catat barang masuk dan keluar dalam hitungan detik, lalu pantau produk yang perlu segera dibeli berdasarkan pemakaian 30 hari terakhir.
                    </p>
                </div>

                {{-- Kartu Pratinjau Peringatan Proaktif (border simetris, tanpa pill box) --}}
                <div class="rounded-2xl border border-[#C7F45B]/30 bg-[#0B1405]/70 p-5 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#C7F45B]">
                        CONTOH PENGINGAT PROAKTIF
                    </p>
                    <p class="text-lg font-bold text-[#EAFED6] okcek-tabular">
                        Materai 10.000 · Sisa 2,0 hari
                    </p>
                    <p class="text-xs leading-5 text-[#EAFED6]/80 okcek-tabular">
                        Saldo kini 6 lembar (min. 15) · Rata keluar 3,0/hari · Agen Pos
                    </p>
                    <p class="text-xs font-semibold text-[#8FD728] okcek-tabular">
                        Saran Beli: +15 lembar · Catat staf maks. 3 langkah
                    </p>
                </div>
            </div>

            <p class="mt-8 text-xs text-[#EAFED6]/70">
                Toko Sinar Berkah · Okcek Inventaris UMKM
            </p>
        </section>

        {{-- Panel Kanan Terang (Form Masuk) --}}
        <main class="okcek-surface-light flex items-center justify-center px-5 py-10 sm:px-10 lg:col-span-7">
            <div id="login-form-card" class="okcek-card w-full max-w-[440px] rounded-2xl p-7 sm:p-8 space-y-6">
                <div class="space-y-1.5">
                    <h2 class="text-2xl font-bold text-[#0B1405]">Masuk ke Okcek</h2>
                    <p class="text-sm text-[#4A7C0E]">
                        Gunakan akun Pemilik Toko atau Staf Gudang yang aktif.
                    </p>
                </div>

                @if (session('status'))
                    <div
                        role="status"
                        aria-live="polite"
                        data-motion-alert
                        class="rounded-xl border border-[#4A7C0E]/45 bg-[#EAFED6] px-4 py-3 text-[13px] font-medium text-[#1F3D0D]"
                    >
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div
                        role="alert"
                        aria-live="assertive"
                        data-motion-alert
                        class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405] bg-white px-4 py-3.5 text-[13px]"
                        style="background-image: linear-gradient(rgba(31, 61, 13, 0.05), rgba(31, 61, 13, 0.05));"
                    >
                        <span
                            class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                            aria-hidden="true"
                        >!</span>
                        <div class="space-y-0.5">
                            <p class="font-bold text-[#0B1405]">Masuk tidak berhasil</p>
                            <p class="text-[#1F3D0D]">{{ $errors->first() }}</p>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4" data-login-form>
                    @csrf

                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-semibold text-[#1F3D0D]">
                            Email
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="nama@toko.id"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @error('email') aria-describedby="email-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('email') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @error('email')
                            <p id="email-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-xs font-semibold text-[#1F3D0D]">
                                Kata Sandi
                            </label>
                            <button
                                type="button"
                                data-toggle-password
                                aria-pressed="false"
                                aria-controls="password"
                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                            >
                                Tampilkan
                            </button>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @error('password') aria-describedby="password-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('password') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @error('password')
                            <p id="password-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex min-h-[44px] items-center gap-2.5 text-xs font-medium text-[#1F3D0D] select-none cursor-pointer">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-[#4A7C0E] text-[#1F3D0D]"
                        >
                        <span>Ingat sesi masuk di perangkat ini</span>
                    </label>

                    <button
                        type="submit"
                        data-motion-press
                        data-login-submit
                        class="flex w-full min-h-[46px] items-center justify-center gap-2 rounded-xl bg-[#8FD728] px-4 py-3 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B] disabled:cursor-not-allowed disabled:bg-[#EAFED6] disabled:text-[#4A7C0E]"
                    >
                        <span data-login-submit-label>Masuk ke Aplikasi</span>
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>

                <div class="border-t border-[#4A7C0E]/20 pt-4 space-y-3">
                    <p class="text-center text-sm text-[#1F3D0D]">
                        Belum punya akun?
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-1.5 font-bold text-[#0B1405] underline decoration-[#4A7C0E] underline-offset-4 transition-colors hover:bg-[#EAFED6] hover:text-[#1F3D0D]"
                        >
                            Buat akun
                        </a>
                    </p>

                    <p class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/45 px-4 py-3 text-xs leading-5 text-[#1F3D0D]">
                        Akses Pemilik Toko dan Staf Gudang dipisahkan otomatis oleh server. Hubungi Pemilik Toko bila akun Anda belum aktif.
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.querySelector('[data-toggle-password]');
            const passwordInput = document.getElementById('password');
            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', () => {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
                    toggleBtn.setAttribute('aria-pressed', String(isHidden));
                });
            }

            const loginForm = document.querySelector('[data-login-form]');
            const submitBtn = document.querySelector('[data-login-submit]');
            const submitLabel = document.querySelector('[data-login-submit-label]');
            if (loginForm && submitBtn && submitLabel) {
                const resetSubmitButton = () => {
                    submitBtn.disabled = false;
                    submitLabel.textContent = 'Masuk ke Aplikasi';
                };

                loginForm.addEventListener('submit', () => {
                    submitBtn.disabled = true;
                    submitLabel.textContent = 'Memeriksa akun...';
                });

                window.addEventListener('pageshow', (event) => {
                    if (event.persisted || submitBtn.disabled) {
                        resetSubmitButton();
                    }
                });
            }
        });
    </script>
</body>
</html>
