@extends('layouts.app')

@section('title', 'Akun Staf Gudang')

@section('content')
    @php
        $rawModal = old('_modal');
        $activeModal = $errors->any() && is_string($rawModal) ? $rawModal : null;
        $rawEditId = old('_edit_id');
        $editId = is_scalar($rawEditId) && ! is_bool($rawEditId) && ctype_digit((string) $rawEditId)
            ? (string) $rawEditId
            : '';

        $isTambahStafError = $errors->any() && ($activeModal === 'modal-staf-tambah' || ! $activeModal);
        $isUbahPasswordError = $errors->any() && $activeModal === 'modal-staf-password';

        $editStafNama = '';
        if ($isUbahPasswordError && $editId !== '') {
            foreach ($stafList as $stafItem) {
                if ((string) $stafItem->id === $editId) {
                    $editStafNama = (string) $stafItem->nama;
                    break;
                }
            }
        }

        $savedRowId = session('saved_row_id');
    @endphp

    <div class="space-y-6">
        {{-- Header & Aksi Buat Akun Staf --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-[#0B1405]">Akun Staf Gudang</h1>
                <p class="text-sm text-[#1F3D0D]">
                    Buat akun baru untuk staf gudang atau nonaktifkan akun lama tanpa menghapus nama pencatat pada riwayat transaksi.
                </p>
            </div>

            <button
                type="button"
                data-motion-press
                data-modal-open="modal-staf-tambah"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2.5 text-[13px] font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
            >
                + Buat Akun Staf
            </button>
        </div>

        {{-- Tabel Daftar Akun Staf --}}
        <section data-gsap="reveal" class="okcek-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto" data-lenis-prevent>
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-[#4A7C0E]/20 bg-[#EAFED6]/65 text-[11px] font-bold uppercase tracking-wider text-[#1F3D0D]">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Nama Staf</th>
                            <th scope="col" class="px-4 py-3.5">Email</th>
                            <th scope="col" class="px-4 py-3.5">Status Akses</th>
                            <th scope="col" class="px-4 py-3.5">Transaksi Tercatat</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#4A7C0E]/15">
                        @forelse ($stafList as $staf)
                            @php
                                $trimmedName = trim((string) $staf->nama);
                                $words = $trimmedName === '' ? [] : preg_split('/\s+/u', $trimmedName, -1, PREG_SPLIT_NO_EMPTY);
                                if (count($words) >= 2) {
                                    $initials = mb_strtoupper(
                                        mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr($words[1], 0, 1, 'UTF-8'),
                                        'UTF-8'
                                    );
                                } elseif (count($words) === 1) {
                                    $initials = mb_strtoupper(mb_substr($words[0], 0, 2, 'UTF-8'), 'UTF-8');
                                } else {
                                    $initials = 'ST';
                                }

                                $isSaved = $savedRowId !== null && (int) $savedRowId === (int) $staf->id;
                            @endphp
                            <tr
                                data-motion-row
                                @if ($isSaved) data-saved-row="true" @endif
                                class="transition-colors hover:bg-[#EAFED6]/35"
                            >
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $staf->is_active ? 'bg-[#1F3D0D] text-[#C7F45B]' : 'bg-[#EAFED6] text-[#4A7C0E] border border-[#4A7C0E]/30' }}"
                                            aria-hidden="true"
                                        >
                                            {{ $initials }}
                                        </span>
                                        <span class="font-semibold text-[#0B1405]">{{ $staf->nama }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-[#1F3D0D]">
                                    {{ $staf->email }}
                                </td>
                                <td class="px-4 py-3.5 text-xs font-semibold {{ $staf->is_active ? 'text-[#1F3D0D]' : 'text-[#0B1405]' }}">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $staf->is_active ? 'bg-[#8FD728]' : 'bg-[#0B1405]' }}"
                                            aria-hidden="true"
                                        ></span>
                                        <span>{{ $staf->is_active ? 'Aktif' : 'Nonaktif · Akses masuk ditutup' }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-[#1F3D0D] okcek-tabular">
                                    {{ $staf->transaksi_stok_count }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            data-motion-press
                                            data-edit-staf-password
                                            data-password-url="{{ url('/pemilik/staf/' . $staf->id . '/password') }}"
                                            data-id="{{ $staf->id }}"
                                            data-nama="{{ $staf->nama }}"
                                            class="inline-flex min-h-[44px] sm:min-h-[36px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-[#EAFED6]/60 px-3.5 text-xs font-bold text-[#0B1405] transition-colors hover:bg-[#C7F45B]"
                                        >
                                            Ubah Kata Sandi
                                        </button>

                                        <button
                                            type="button"
                                            data-motion-press
                                            data-confirm-toggle-staf
                                            data-toggle-url="{{ route('pemilik.staf.toggle-status', $staf) }}"
                                            data-toggle-title="{{ $staf->is_active ? 'Nonaktifkan Akun Staf' : 'Aktifkan Kembali Akun Staf' }}"
                                            data-toggle-message="{{ $staf->is_active ? "Nonaktifkan akun \"{$staf->nama}\"? Sesi aktif staf ini akan langsung dihentikan dan akses masuk ditutup, tetapi nama pencatat di riwayat transaksi tetap terjaga." : "Aktifkan kembali akun \"{$staf->nama}\" agar dapat masuk dan mencatat transaksi stok?" }}"
                                            data-toggle-submit="{{ $staf->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan Kembali' }}"
                                            class="inline-flex min-h-[44px] sm:min-h-[36px] items-center justify-center rounded-xl border border-[#4A7C0E]/35 bg-white px-3.5 text-xs font-bold text-[#0B1405] transition-colors hover:bg-[#EAFED6]"
                                        >
                                            {{ $staf->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="mx-auto max-w-sm space-y-3">
                                        <svg class="mx-auto h-10 w-10 text-[#4A7C0E]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M12 3L20 7.5V16.5L12 21L4 16.5V7.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                            <path d="M12 12L20 7.5M12 12V21M12 12L4 7.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                        </svg>
                                        <p class="text-sm font-semibold text-[#0B1405]">
                                            Belum ada akun staf gudang terdaftar.
                                        </p>
                                        <p class="text-xs text-[#4A7C0E]">
                                            Buat akun staf agar setiap pencatatan barang masuk dan keluar tercatat jelas atas nama masing-masing petugas.
                                        </p>
                                        <div class="pt-1">
                                            <button
                                                type="button"
                                                data-motion-press
                                                data-modal-open="modal-staf-tambah"
                                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                                            >
                                                + Buat Akun Staf Pertama
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Catatan Transparansi Riwayat --}}
        <div class="okcek-card rounded-2xl p-4 sm:p-5 text-xs leading-5 text-[#1F3D0D]">
            <p class="font-bold text-[#0B1405]">Catatan riwayat transaksi staf</p>
            <p class="mt-1 text-[#4A7C0E]">
                Menonaktifkan akun staf langsung menghentikan sesi aktif dan menutup akses masuk ke Okcek, tanpa menghapus nama staf sebagai pencatat pada riwayat transaksi lama.
            </p>
        </div>
    </div>

    {{-- Modal Buat Akun Staf --}}
    <x-modal
        id="modal-staf-tambah"
        title="Buat Akun Staf Gudang"
        subtitle="Akun baru otomatis aktif dan hanya memiliki akses ke daftar produk serta pencatatan barang."
        maxWidth="max-w-md"
        :open="$isTambahStafError"
    >
        <form id="form-staf-tambah" method="POST" action="{{ route('pemilik.staf.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="modal-staf-tambah">

            <div class="space-y-1">
                <label for="staf-nama" class="block text-xs font-semibold text-[#1F3D0D]">
                    Nama Lengkap Staf
                </label>
                <input
                    id="staf-nama"
                    name="nama"
                    type="text"
                    value="{{ $isTambahStafError ? old('nama') : '' }}"
                    required
                    data-modal-focus
                    placeholder="Contoh: Raka Pratama"
                    aria-invalid="{{ $isTambahStafError && $errors->has('nama') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahStafError && $errors->has('nama') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isTambahStafError)
                    @error('nama')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div class="space-y-1">
                <label for="staf-email" class="block text-xs font-semibold text-[#1F3D0D]">
                    Email
                </label>
                <input
                    id="staf-email"
                    name="email"
                    type="email"
                    value="{{ $isTambahStafError ? old('email') : '' }}"
                    required
                    placeholder="staf@toko.id"
                    aria-invalid="{{ $isTambahStafError && $errors->has('email') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahStafError && $errors->has('email') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isTambahStafError)
                    @error('email')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <label for="staf-password" class="block text-xs font-semibold text-[#1F3D0D]">
                        Kata Sandi Awal (Min. 8 Karakter)
                    </label>
                    <button
                        type="button"
                        data-toggle-password
                        aria-pressed="false"
                        aria-controls="staf-password"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Tampilkan
                    </button>
                </div>
                <input
                    id="staf-password"
                    name="password"
                    type="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    aria-invalid="{{ $isTambahStafError && $errors->has('password') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahStafError && $errors->has('password') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isTambahStafError)
                    @error('password')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <label for="staf-password-confirmation" class="block text-xs font-semibold text-[#1F3D0D]">
                        Konfirmasi Kata Sandi
                    </label>
                    <button
                        type="button"
                        data-toggle-password
                        aria-pressed="false"
                        aria-controls="staf-password-confirmation"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Tampilkan
                    </button>
                </div>
                <input
                    id="staf-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi awal"
                    aria-invalid="{{ $isTambahStafError && $errors->has('password_confirmation') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isTambahStafError && $errors->has('password_confirmation') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isTambahStafError)
                    @error('password_confirmation')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
                <p id="staf-password-match-msg" role="alert" class="hidden text-xs font-semibold text-[#0B1405]"></p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                <button
                    type="button"
                    data-modal-close="modal-staf-tambah"
                    class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    data-motion-press
                    class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                >
                    Simpan Akun Staf
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Ubah Kata Sandi Staf --}}
    <x-modal
        id="modal-staf-password"
        title="Ubah Kata Sandi Staf"
        subtitle="Masukkan kata sandi baru dua kali untuk validasi. Sesi aktif staf akan diperbarui setelah kata sandi disimpan."
        maxWidth="max-w-md"
        :open="$isUbahPasswordError"
    >
        <form
            id="form-staf-password"
            method="POST"
            action="{{ $isUbahPasswordError && $editId !== '' ? url('/pemilik/staf/' . $editId . '/password') : '#' }}"
            class="space-y-4"
        >
            @csrf
            @method('PATCH')
            <input type="hidden" name="_modal" value="modal-staf-password">
            <input type="hidden" id="ubah-staf-password-id" name="_edit_id" value="{{ $isUbahPasswordError ? $editId : '' }}">

            <div class="rounded-xl border border-[#4A7C0E]/25 bg-[#EAFED6]/55 px-3.5 py-2.5 text-xs text-[#1F3D0D]">
                <span class="font-medium">Akun staf: </span>
                <strong id="staf-password-nama-label" class="font-bold text-[#0B1405]">{{ $editStafNama !== '' ? $editStafNama : '-' }}</strong>
            </div>

            @if ($isUbahPasswordError && $editId === '')
                <p data-modal-error class="rounded-xl border-[1.5px] border-[#0B1405] bg-[#EAFED6]/60 px-3 py-2 text-xs font-semibold text-[#0B1405]">
                    Silakan pilih kembali akun staf dari tabel sebelum menyimpan kata sandi baru.
                </p>
            @endif

            <div class="space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <label for="staf-new-password" class="block text-xs font-semibold text-[#1F3D0D]">
                        Kata Sandi Baru (Min. 8 Karakter)
                    </label>
                    <button
                        type="button"
                        data-toggle-password
                        aria-pressed="false"
                        aria-controls="staf-new-password"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Tampilkan
                    </button>
                </div>
                <input
                    id="staf-new-password"
                    name="password"
                    type="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    data-modal-focus
                    placeholder="Minimal 8 karakter"
                    aria-invalid="{{ $isUbahPasswordError && $errors->has('password') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isUbahPasswordError && $errors->has('password') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isUbahPasswordError)
                    @error('password')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <label for="staf-new-password-confirmation" class="block text-xs font-semibold text-[#1F3D0D]">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <button
                        type="button"
                        data-toggle-password
                        aria-pressed="false"
                        aria-controls="staf-new-password-confirmation"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Tampilkan
                    </button>
                </div>
                <input
                    id="staf-new-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    aria-invalid="{{ $isUbahPasswordError && $errors->has('password_confirmation') ? 'true' : 'false' }}"
                    class="w-full min-h-[44px] rounded-xl border bg-white px-3.5 text-sm text-[#0B1405] placeholder:text-[#4A7C0E]/60 {{ $isUbahPasswordError && $errors->has('password_confirmation') ? 'border-[1.5px] border-[#0B1405]' : 'border-[#4A7C0E]/35' }}"
                >
                @if ($isUbahPasswordError)
                    @error('password_confirmation')
                        <p data-modal-error class="text-xs font-semibold text-[#0B1405]">{{ $message }}</p>
                    @enderror
                @endif
                <p id="staf-new-password-match-msg" role="alert" class="hidden text-xs font-semibold text-[#0B1405]"></p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#4A7C0E]/15 pt-4">
                <button
                    type="button"
                    data-modal-close="modal-staf-password"
                    class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                >
                    Batal
                </button>
                <button
                    id="staf-password-submit"
                    type="submit"
                    data-motion-press
                    @disabled($isUbahPasswordError && $editId === '')
                    class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Aktifkan / Nonaktifkan Akun Staf --}}
    <x-modal
        id="modal-staf-konfirmasi"
        title="Konfirmasi Status Akun Staf"
        maxWidth="max-w-md"
    >
        <div class="space-y-4">
            <div class="flex items-start gap-3 rounded-xl border-[1.5px] border-[#0B1405]/30 bg-[#EAFED6]/45 p-3.5">
                <span
                    class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-xs font-bold text-[#C7F45B]"
                    aria-hidden="true"
                >!</span>
                <p id="staf-toggle-pesan" class="text-xs leading-5 text-[#1F3D0D]">
                    Apakah Anda yakin ingin mengubah status akses akun staf ini?
                </p>
            </div>

            <form id="form-staf-toggle" method="POST" action="#">
                @csrf
                @method('PATCH')
                <div class="flex flex-wrap items-center justify-end gap-2.5">
                    <button
                        type="button"
                        data-modal-close="modal-staf-konfirmasi"
                        data-modal-focus
                        class="min-h-[44px] rounded-xl border border-[#4A7C0E]/35 bg-white px-4 text-xs font-bold text-[#1F3D0D] hover:bg-[#EAFED6]"
                    >
                        Batal
                    </button>
                    <button
                        id="staf-toggle-submit"
                        type="submit"
                        data-motion-press
                        class="min-h-[44px] rounded-xl bg-[#8FD728] px-5 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
                    >
                        Ya, Lanjutkan
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const setFieldErrorState = (field, isInvalid) => {
                if (!field) return;
                field.setAttribute('aria-invalid', String(isInvalid));
                if (isInvalid) {
                    field.classList.remove('border-[#4A7C0E]/35');
                    field.classList.add('border-[1.5px]', 'border-[#0B1405]');
                } else {
                    field.classList.remove('border-[1.5px]', 'border-[#0B1405]');
                    field.classList.add('border-[#4A7C0E]/35');
                }
            };

            const clearModalErrors = (form) => {
                form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
                    setFieldErrorState(field, false);
                });
                form.querySelectorAll('[data-modal-error]').forEach((errorEl) => {
                    errorEl.classList.add('hidden');
                });
            };

            const resetPasswordVisibility = (form) => {
                form.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                    const targetId = btn.getAttribute('aria-controls');
                    const input = targetId ? document.getElementById(targetId) : null;
                    if (input) input.type = 'password';
                    btn.textContent = 'Tampilkan';
                    btn.setAttribute('aria-pressed', 'false');
                });
            };

            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('aria-controls');
                    const input = targetId ? document.getElementById(targetId) : null;
                    if (!input) return;
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    btn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
                    btn.setAttribute('aria-pressed', String(isHidden));
                });
            });

            const bindPasswordMatchValidation = (form, passwordInput, confirmInput, msgEl) => {
                if (!form || !passwordInput || !confirmInput) return () => {};

                const clearMatchError = () => {
                    confirmInput.setCustomValidity('');
                    if (msgEl) {
                        msgEl.textContent = '';
                        msgEl.classList.add('hidden');
                    }
                    if (confirmInput.dataset.matchError === 'true') {
                        delete confirmInput.dataset.matchError;
                        setFieldErrorState(confirmInput, false);
                    }
                };

                passwordInput.addEventListener('input', clearMatchError);
                confirmInput.addEventListener('input', clearMatchError);

                form.addEventListener('submit', (event) => {
                    clearMatchError();
                    if (passwordInput.value !== '' && confirmInput.value !== '' && passwordInput.value !== confirmInput.value) {
                        const message = 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.';
                        confirmInput.setCustomValidity(message);
                        confirmInput.dataset.matchError = 'true';
                        setFieldErrorState(confirmInput, true);
                        if (msgEl) {
                            msgEl.textContent = message;
                            msgEl.classList.remove('hidden');
                        }
                        event.preventDefault();
                        confirmInput.focus();
                    }
                });

                return clearMatchError;
            };

            bindPasswordMatchValidation(
                document.getElementById('form-staf-tambah'),
                document.getElementById('staf-password'),
                document.getElementById('staf-password-confirmation'),
                document.getElementById('staf-password-match-msg')
            );

            const formPassword = document.getElementById('form-staf-password');
            const newPwdInput = document.getElementById('staf-new-password');
            const newPwdConfirmInput = document.getElementById('staf-new-password-confirmation');
            const newPwdIdInput = document.getElementById('ubah-staf-password-id');
            const newPwdNamaLabel = document.getElementById('staf-password-nama-label');
            const newPwdSubmitBtn = document.getElementById('staf-password-submit');
            const clearNewPwdMatchError = bindPasswordMatchValidation(
                formPassword,
                newPwdInput,
                newPwdConfirmInput,
                document.getElementById('staf-new-password-match-msg')
            );

            document.querySelectorAll('[data-edit-staf-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formPassword) return;
                    clearModalErrors(formPassword);
                    clearNewPwdMatchError();
                    resetPasswordVisibility(formPassword);
                    formPassword.setAttribute('action', btn.dataset.passwordUrl || '#');
                    if (newPwdIdInput) newPwdIdInput.value = btn.dataset.id || '';
                    if (newPwdNamaLabel) newPwdNamaLabel.textContent = btn.dataset.nama || '-';
                    if (newPwdInput) newPwdInput.value = '';
                    if (newPwdConfirmInput) newPwdConfirmInput.value = '';
                    if (newPwdSubmitBtn) newPwdSubmitBtn.disabled = !btn.dataset.id;
                    window.openOkcekModal?.('modal-staf-password', btn);
                });
            });

            const formToggle = document.getElementById('form-staf-toggle');
            const titleEl = document.getElementById('modal-staf-konfirmasi-title');
            const msgEl = document.getElementById('staf-toggle-pesan');
            const submitEl = document.getElementById('staf-toggle-submit');

            document.querySelectorAll('[data-confirm-toggle-staf]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!formToggle) return;
                    formToggle.setAttribute('action', btn.dataset.toggleUrl || '#');
                    if (titleEl) titleEl.textContent = btn.dataset.toggleTitle || 'Konfirmasi Status Akun Staf';
                    if (msgEl) msgEl.textContent = btn.dataset.toggleMessage || '';
                    if (submitEl) submitEl.textContent = btn.dataset.toggleSubmit || 'Ya, Lanjutkan';
                    window.openOkcekModal?.('modal-staf-konfirmasi', btn);
                });
            });
        });
    </script>
@endpush
