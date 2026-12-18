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
    <main class="okcek-surface-light flex min-h-screen items-center justify-center px-5 py-10 sm:px-10">
        <div id="register-form-card" class="okcek-card w-full max-w-[440px] rounded-2xl p-7 sm:p-8 space-y-6">
            <div class="space-y-3">
                <x-okcek-logo variant="light" />
                <div class="space-y-1.5">
                    <h1 class="text-2xl font-bold text-[#0B1405]">Buat Akun Pemilik Toko</h1>
                    <p class="text-sm text-[#4A7C0E]">
                        Daftarkan akun Pemilik Toko untuk mulai mengelola stok dan melihat prediksi 30 hari.
                    </p>
                </div>
            </div>

            @if ($errors->any())
                <div
                    role="alert"
                    aria-live="assertive"
                    class="rounded-xl border-[1.5px] border-[#0B1405] bg-[#EAFED6]/75 px-4 py-3 text-[13px] text-[#0B1405]"
                >
                    <p class="font-bold">Pendaftaran belum berhasil</p>
                    <p class="mt-0.5 text-[#1F3D0D]">{{ $errors->first() }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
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
                        placeholder="Contoh: Budi Santoso"
                        aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                        class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >
                    @error('nama')
                        <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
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
                        class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('email') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >
                    @error('email')
                        <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-semibold text-[#1F3D0D]">
                        Kata Sandi (min. 8 karakter)
                    </label>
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
                        class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $errors->has('password') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                    >
                    @error('password')
                        <p class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-xs font-semibold text-[#1F3D0D]">
                        Konfirmasi Kata Sandi
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi"
                        class="w-full min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 py-2.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60"
                    >
                </div>

                <button
                    type="submit"
                    class="flex w-full min-h-[46px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-3 text-sm font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                >
                    Buat Akun Pemilik
                </button>
            </form>

            <p class="text-center text-xs text-[#1F3D0D]">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-bold text-[#0B1405] underline">
                    Masuk ke Okcek
                </a>
            </p>
        </div>
    </main>
</body>
</html>
