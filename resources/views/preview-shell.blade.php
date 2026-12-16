@extends('layouts.app')

@section('title', $pageTitle ?? 'Pratinjau Layout')

@section('content')
    <div class="okcek-card rounded-2xl p-6 space-y-2">
        <h1 class="text-xl font-bold text-[#0B1405]">{{ $pageTitle ?? 'Pratinjau Shell Okcek' }}</h1>
        <p class="text-sm text-[#4A7C0E]">
            Layout dasar Blade, navigasi peran {{ strtoupper($navRole ?? 'pemilik') }}, dan komponen alert terpusat aktif.
        </p>
    </div>
@endsection