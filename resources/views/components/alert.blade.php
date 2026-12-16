@props([
    'success' => null,
    'error' => null,
    'warning' => null,
])

@php
    $successMessage = $success ?? session('status') ?? session('success');
    $errorMessage = $error ?? session('error_banner') ?? session('error');
    $warningMessage = $warning ?? session('warning');
    $validationErrors = isset($errors) && $errors->any() ? $errors->all() : [];
@endphp

@if ($successMessage || $errorMessage || $warningMessage || count($validationErrors))
    <div class="okcek-no-print space-y-3 mb-5">
        {{-- Alert Sukses --}}
        @if ($successMessage)
            <div
                role="status"
                aria-live="polite"
                data-motion-alert
                data-alert-dismissible
                class="flex items-start justify-between gap-3 rounded-xl border border-[#4A7C0E]/45 bg-[#EAFED6] px-4 py-3.5 text-[#0B1405]"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#8FD728] text-[#0B1405]"
                        aria-hidden="true"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none">
                            <path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <div class="text-[13px] leading-5">
                        <p class="font-bold text-[#0B1405]">Berhasil</p>
                        <p class="text-[#1F3D0D]">{{ $successMessage }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    data-alert-close
                    aria-label="Tutup pemberitahuan"
                    class="inline-flex min-h-[44px] min-w-[44px] sm:min-h-[36px] sm:min-w-0 shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#C7F45B]/50"
                >
                    Tutup
                </button>
            </div>
        @endif

        {{-- Alert Error / Blokir Aksi (border simetris 1.5px #0B1405, tanpa merah) --}}
        @if ($errorMessage)
            <div
                role="alert"
                aria-live="assertive"
                data-motion-alert
                data-alert-dismissible
                class="flex items-start justify-between gap-3 rounded-xl border-[1.5px] border-[#0B1405] bg-white px-4 py-3.5 text-[#0B1405]"
                style="background-image: linear-gradient(rgba(31, 61, 13, 0.06), rgba(31, 61, 13, 0.06));"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-[12px] font-bold text-[#C7F45B]"
                        aria-hidden="true"
                    >!</span>
                    <div class="text-[13px] leading-5">
                        <p class="font-bold text-[#0B1405]">Perhatian</p>
                        <p class="text-[#1F3D0D]">{{ $errorMessage }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    data-alert-close
                    aria-label="Tutup pesan kesalahan"
                    class="inline-flex min-h-[44px] min-w-[44px] sm:min-h-[36px] sm:min-w-0 shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#0B1405] hover:bg-[#EAFED6]"
                >
                    Tutup
                </button>
            </div>
        @endif

        {{-- Alert Peringatan --}}
        @if ($warningMessage)
            <div
                role="status"
                aria-live="polite"
                data-motion-alert
                data-alert-dismissible
                class="flex items-start justify-between gap-3 rounded-xl border border-[#0B1405]/35 bg-[#EAFED6]/80 px-4 py-3.5 text-[#0B1405]"
            >
                <div class="flex items-start gap-3">
                    <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-[#8FD728]" aria-hidden="true"></span>
                    <p class="text-[13px] leading-5 font-medium text-[#1F3D0D]">{{ $warningMessage }}</p>
                </div>
                <button
                    type="button"
                    data-alert-close
                    aria-label="Tutup peringatan"
                    class="inline-flex min-h-[44px] min-w-[44px] sm:min-h-[36px] sm:min-w-0 shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#1F3D0D] hover:bg-[#C7F45B]/50"
                >
                    Tutup
                </button>
            </div>
        @endif

        {{-- Ringkasan Validasi Form --}}
        @if (count($validationErrors))
            <div
                role="alert"
                aria-live="assertive"
                data-motion-alert
                data-alert-dismissible
                class="flex items-start justify-between gap-3 rounded-xl border-[1.5px] border-[#0B1405] bg-[#EAFED6]/75 px-4 py-3.5 text-[#0B1405]"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0B1405] text-[12px] font-bold text-[#C7F45B]"
                        aria-hidden="true"
                    >!</span>
                    <div class="text-[13px] leading-5">
                        <p class="font-bold text-[#0B1405]">Periksa kembali isian formulir:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[#1F3D0D]">
                            @foreach ($validationErrors as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button
                    type="button"
                    data-alert-close
                    aria-label="Tutup daftar kesalahan"
                    class="inline-flex min-h-[44px] min-w-[44px] sm:min-h-[36px] sm:min-w-0 shrink-0 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-[#0B1405] hover:bg-[#C7F45B]/45"
                >
                    Tutup
                </button>
            </div>
        @endif
    </div>
@endif