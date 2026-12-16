@extends('layouts.app')

@section('title', 'Dasbor Pemilik')

@section('content')
    <div class="okcek-card rounded-2xl p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0B1405]">Dasbor Pemilik Toko</h1>
                <p class="text-sm text-[#4A7C0E]">
                    Ringkasan peringatan stok minimum, prediksi stok habis 30 hari, dan daftar belanja per pemasok disiapkan pada tahap berikutnya.
                </p>
            </div>
            <a
                href="{{ url('/pemilik/master-data') }}"
                data-motion-press
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#8FD728] px-4 py-2 text-xs font-bold text-[#0B1405] hover:bg-[#C7F45B]"
            >
                Kelola Master Data
            </a>
        </div>
    </div>
@endsection
