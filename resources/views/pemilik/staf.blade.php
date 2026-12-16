@extends('layouts.app')

@section('title', 'Akun Staf Gudang')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#0B1405]">Akun Staf Gudang</h1>
            <p class="text-sm text-[#4A7C0E]">
                Buat akun baru untuk staf gudang atau nonaktifkan akun lama tanpa menghapus nama pencatat pada riwayat transaksi.
            </p>
        </div>

        {{-- Form Buat Akun Staf --}}
        <section class="okcek-card rounded-2xl p-6 space-y-4">
            <h2 class="text-base font-bold text-[#0B1405]">Buat Akun Staf Baru</h2>
            <form method="POST" action="{{ route('pemilik.staf.store') }}" class="grid gap-4 sm:grid-cols-3 items-end">
                @csrf
                <div>
                    <label for="staf-nama" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Nama Lengkap</label>
                    <input id="staf-nama" name="nama" type="text" value="{{ old('nama') }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                    @error('nama') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staf-email" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Email</label>
                    <input id="staf-email" name="email" type="email" value="{{ old('email') }}" required class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                    @error('email') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staf-password" class="block text-xs font-semibold text-[#1F3D0D] mb-1">Kata Sandi Awal (Min. 8 Karakter)</label>
                    <input id="staf-password" name="password" type="password" required minlength="8" class="w-full min-h-[40px] rounded-xl border border-[#4A7C0E]/35 bg-white px-3 text-sm text-[#0B1405]">
                    @error('password') <p class="mt-1 text-xs font-semibold text-[#0B1405]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" data-motion-press class="min-h-[42px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]">
                        + Buat Akun Staf
                    </button>
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Akun Staf --}}
        <section class="okcek-card rounded-2xl overflow-x-auto" data-lenis-prevent>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/60 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                    <tr>
                        <th class="px-4 py-3">Nama Staf</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status Akses</th>
                        <th class="px-4 py-3">Transaksi Tercatat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#4A7C0E]/15">
                    @forelse ($stafList as $staf)
                        <tr class="{{ session('saved_row_id') == $staf->id ? 'bg-[#EAFED6]/70' : '' }}">
                            <td class="px-4 py-3 font-semibold text-[#0B1405]">{{ $staf->nama }}</td>
                            <td class="px-4 py-3 text-[#1F3D0D]">{{ $staf->email }}</td>
                            <td class="px-4 py-3 text-xs font-semibold text-[#1F3D0D]">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $staf->is_active ? 'bg-[#8FD728]' : 'bg-[#0B1405]' }}" aria-hidden="true"></span>
                                    {{ $staf->is_active ? 'Aktif' : 'Nonaktif · Akses masuk ditutup' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-[#1F3D0D] okcek-tabular">{{ $staf->transaksi_stok_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('pemilik.staf.toggle-status', $staf) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-[#4A7C0E]/35 px-3 py-1.5 text-xs font-bold text-[#0B1405] hover:bg-[#EAFED6]">
                                        {{ $staf->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-[#4A7C0E]">
                                Belum ada akun staf gudang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
@endsection
