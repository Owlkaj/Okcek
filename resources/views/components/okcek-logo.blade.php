@props([
    'variant' => 'dark', // 'dark' | 'light' | 'icon'
    'size' => 'md',      // 'sm' | 'md' | 'login' | 'lg'
])

@php
    $iconSizes = [
        'sm' => 'h-7 w-7',
        'md' => 'h-9 w-9',
        'login' => 'h-10 w-10',
        'lg' => 'h-12 w-12',
    ];

    $textSizes = [
        'sm' => 'text-[18px] leading-[24px]',
        'md' => 'text-[22px] leading-[28px]',
        'login' => 'text-[26px] leading-[32px]',
        'lg' => 'text-[32px] leading-[38px]',
    ];

    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
    $textClass = $textSizes[$size] ?? $textSizes['md'];

    $isLight = $variant === 'light';
    $wordmarkColor = $isLight ? 'text-[#0B1405]' : 'text-[#EAFED6]';
    $leftFace = '#8FD728';
    $rightFace = $isLight ? '#4A7C0E' : '#C7F45B';
    $topFace = $isLight ? '#C7F45B' : '#EAFED6';
    $checkStroke = $isLight ? '#FFFFFF' : '#0B1405';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <svg
        class="{{ $iconClass }} shrink-0"
        viewBox="0 0 64 64"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
    >
        {{-- Kubus isometrik inventaris --}}
        <path d="M32 6L56 19.5L32 33L8 19.5L32 6Z" fill="{{ $topFace }}" />
        <path d="M8 19.5L32 33V58L8 44.5V19.5Z" fill="{{ $leftFace }}" />
        <path d="M56 19.5L32 33V58L56 44.5V19.5Z" fill="{{ $rightFace }}" />
        {{-- Tanda centang presisi di sisi kubus --}}
        <path
            d="M21 34.5L28.5 42L44 26.5"
            stroke="{{ $checkStroke }}"
            stroke-width="5"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>

    @if ($variant !== 'icon')
        <span class="font-bold tracking-tight {{ $textClass }} {{ $wordmarkColor }}">
            Okcek
        </span>
    @endif
</span>