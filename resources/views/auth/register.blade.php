<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Buat Akun — Okcek</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/okcek-icon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('assets/logo/okcek-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased selection:bg-[#C7F45B] selection:text-[#0B1405]">
    <a
        href="#register-form-card"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-[#0B1405] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-[#EAFED6]"
    >
        Langsung ke formulir buat akun
    </a>

    <div class="min-h-screen grid lg:grid-cols-12">
        {{-- Panel Kiri Gelap (Brand & Manfaat untuk Pemilik Toko) --}}
        <section
            data-gsap="login-hero"
            class="okcek-dark-surface relative flex flex-col justify-between bg-[#0B1405] bg-cover bg-center px-6 py-8 text-[#EAFED6] sm:px-10 sm:py-10 lg:col-span-5 lg:px-12 lg:py-12"
            style="background-image: url('{{ asset('assets/backgrounds/bg-dark-hero.png') }}');"
        >
            <div class="space-y-8">
                <x-okcek-logo variant="dark" size="login" />

                <div class="space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#C7F45B]">
                        INVENTARIS UMKM · PENDAFTARAN PEMILIK TOKO
                    </p>
                    <p class="text-2xl font-bold leading-tight text-[#EAFED6] sm:text-3xl lg:text-[38px] lg:leading-[46px]">
                        Mulai pantau stok toko dengan lebih tenang.
                    </p>
                    <p class="max-w-md text-sm leading-6 text-[#EAFED6]/80">
                        Siapkan satu akun Pemilik Toko untuk memantau barang hampir habis, melihat perkiraan stok 30 hari, dan mengatur catatan gudang.
                    </p>
                </div>

                {{-- Kartu Ringkas Manfaat Pemilik Toko (border simetris, tanpa pill box) --}}
                <div class="rounded-2xl border border-[#C7F45B]/30 bg-[#0B1405]/70 p-5 space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#C7F45B]">
                        MANFAAT UNTUK PEMILIK TOKO
                    </p>
                    <ul class="space-y-2.5 text-xs leading-5 text-[#EAFED6]/90">
                        <li class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                            <span>
                                <strong class="font-semibold text-[#EAFED6]">Pantau batas aman otomatis</strong> — Barang yang perlu restok langsung tampil di bagian atas dasbor.
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                            <span>
                                <strong class="font-semibold text-[#EAFED6]">Daftar belanja per pemasok</strong> — Saran jumlah beli dihitung dari rata-rata barang keluar 30 hari.
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                            <span>
                                <strong class="font-semibold text-[#EAFED6]">Atur akses staf kapan saja</strong> — Tambahkan akun staf gudang langsung dari menu Kelola Staf.
                            </span>
                        </li>
                    </ul>
                </div>
            </div>

            <p class="mt-8 text-xs text-[#EAFED6]/70">
                Okcek · Pencatatan Stok &amp; Prediksi Belanja UMKM
            </p>
        </section>

        {{-- Panel Kanan Terang (Form Buat Akun) --}}
        <main class="okcek-surface-light flex items-center justify-center px-5 py-10 sm:px-10 lg:col-span-7">
            <div id="register-form-card" class="okcek-card w-full max-w-[440px] rounded-2xl p-7 sm:p-8 space-y-6">
                <div class="space-y-1.5">
                    <h1 class="text-2xl font-bold text-[#0B1405]">Buat Akun Pemilik Toko</h1>
                    <p class="text-sm leading-6 text-[#4A7C0E]">
                        Akun baru berperan sebagai <span class="font-semibold text-[#1F3D0D]">Pemilik Toko</span>. Akun Staf dapat ditambahkan kemudian di menu <span class="font-semibold text-[#1F3D0D]">Kelola Staf</span>.
                    </p>
                </div>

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
                            <p class="font-bold text-[#0B1405]">Pendaftaran belum berhasil</p>
                            @if ($errors->count() === 1)
                                <p class="text-[#1F3D0D]">{{ $errors->first() }}</p>
                            @else
                                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[#1F3D0D]">
                                    @foreach ($errors->all() as $errorItem)
                                        <li>{{ $errorItem }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="space-y-4" data-register-form>
                    @csrf

                    <div class="space-y-1.5">
                        <label for="nama" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Lengkap
                        </label>
                        <input
                            id="nama"
                            name="nama"
                            type="text"
                            value="{{ old('nama') }}"
                            required
                            autofocus
                            maxlength="120"
                            autocomplete="name"
                            placeholder="Contoh: Sari Rahmawati"
                            aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                            @error('nama') aria-describedby="nama-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @error('nama')
                            <p id="nama-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="nama_toko" class="block text-xs font-semibold text-[#1F3D0D]">
                            Nama Toko <span class="font-normal text-[#4A7C0E]">(opsional)</span>
                        </label>
                        <input
                            id="nama_toko"
                            name="nama_toko"
                            type="text"
                            value="{{ old('nama_toko') }}"
                            maxlength="120"
                            autocomplete="organization"
                            placeholder="Contoh: Toko Makmur Jaya"
                            aria-invalid="{{ $errors->has('nama_toko') ? 'true' : 'false' }}"
                            aria-describedby="nama_toko-hint{{ $errors->has('nama_toko') ? ' nama_toko-error' : '' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('nama_toko') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        <p id="nama_toko-hint" class="text-[11px] leading-4 text-[#1F3D0D]">
                            Jika dikosongkan, otomatis memakai nama toko dari nama lengkap Anda.
                        </p>
                        @error('nama_toko')
                            <p id="nama_toko-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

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
                            maxlength="255"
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
                        <div class="flex items-center justify-between gap-2">
                            <label for="password" class="block text-xs font-semibold text-[#1F3D0D]">
                                Kata Sandi
                            </label>
                            <button
                                type="button"
                                data-toggle-password
                                data-toggle-target-name="kata sandi"
                                aria-label="Tampilkan kata sandi"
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
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            aria-describedby="password-hint{{ $errors->has('password') ? ' password-error' : '' }}"
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('password') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        <p id="password-hint" class="text-[11px] leading-4 text-[#1F3D0D]">
                            Minimal 8 karakter agar akun toko tetap aman.
                        </p>
                        @error('password')
                            <p id="password-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="password_confirmation" class="block text-xs font-semibold text-[#1F3D0D]">
                                Konfirmasi Kata Sandi
                            </label>
                            <button
                                type="button"
                                data-toggle-password
                                data-toggle-target-name="konfirmasi kata sandi"
                                aria-label="Tampilkan konfirmasi kata sandi"
                                aria-pressed="false"
                                aria-controls="password_confirmation"
                                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                            >
                                Tampilkan
                            </button>
                        </div>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi"
                            aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                            @error('password_confirmation') aria-describedby="password_confirmation-error" @enderror
                            class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('password_confirmation') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                        >
                        @error('password_confirmation')
                            <p id="password_confirmation-error" class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        data-motion-press
                        data-register-submit
                        class="flex w-full min-h-[46px] items-center justify-center gap-2 rounded-xl bg-[#8FD728] px-4 py-3 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B] disabled:cursor-not-allowed disabled:bg-[#EAFED6] disabled:text-[#4A7C0E]"
                    >
                        <span data-register-submit-label>Buat Akun</span>
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M3.5 8H12.5M9 4.5L12.5 8L9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>

                <div class="border-t border-[#4A7C0E]/20 pt-4">
                    <p class="text-center text-sm text-[#1F3D0D]">
                        Sudah punya akun?
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-1.5 font-bold text-[#0B1405] underline decoration-[#4A7C0E] underline-offset-4 transition-colors hover:bg-[#EAFED6] hover:text-[#1F3D0D]"
                        >
                            Masuk
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-toggle-password]').forEach((toggleBtn) => {
                const targetId = toggleBtn.getAttribute('aria-controls');
                const targetInput = targetId ? document.getElementById(targetId) : null;
                if (!targetInput) return;

                const fieldLabel = toggleBtn.dataset.toggleTargetName || 'kata sandi';
                toggleBtn.addEventListener('click', () => {
                    const isHidden = targetInput.type === 'password';
                    targetInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
                    toggleBtn.setAttribute('aria-pressed', String(isHidden));
                    toggleBtn.setAttribute(
                        'aria-label',
                        `${isHidden ? 'Sembunyikan' : 'Tampilkan'} ${fieldLabel}`
                    );
                });
            });

            const registerForm = document.querySelector('[data-register-form]');
            const submitBtn = document.querySelector('[data-register-submit]');
            const submitLabel = document.querySelector('[data-register-submit-label]');
            if (registerForm && submitBtn && submitLabel) {
                const resetSubmitButton = () => {
                    submitBtn.disabled = false;
                    submitLabel.textContent = 'Buat Akun';
                };

                registerForm.addEventListener('submit', (event) => {
                    if (submitBtn.disabled) {
                        event.preventDefault();
                        return;
                    }
                    submitBtn.disabled = true;
                    submitLabel.textContent = 'Membuat akun...';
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
