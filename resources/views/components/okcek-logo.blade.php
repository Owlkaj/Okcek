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
    $isIcon = $variant === 'icon';

    $wordmarkColor = $isLight ? 'text-[#0B1405]' : 'text-[#EAFED6]';
    $hexagonColor = $isLight ? '#1F3D0D' : '#8FD728';
    $checkColor = $isLight ? '#4A7C0E' : '#C7F45B';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    @if ($isIcon)
        <svg
            class="{{ $iconClass }} shrink-0"
            viewBox="0 0 256 256"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            {{-- Latar ikon aplikasi resmi dari public/assets/logo/okcek-icon.svg --}}
            <path
                d="M56 0L200 0C214.852 0 229.096 5.9 239.598 16.402C250.1 26.904 256 41.148 256 56L256 200C256 214.852 250.1 229.096 239.598 239.598C229.096 250.1 214.852 256 200 256L56 256C41.148 256 26.904 250.1 16.402 239.598C5.9 229.096 0 214.852 0 200L0 56C0 41.148 5.9 26.904 16.402 16.402C26.904 5.9 41.148 0 56 0Z"
                fill="#0B1405"
            />
            <path
                transform="translate(39 27)"
                d="M87.29 0L149.4 35.642L120.863 52.415L87.29 33.126L33.573 64.156L33.573 110.7L0 91.411L0 50.318L87.29 0Z"
                fill="#8FD728"
            />
            <path
                transform="translate(39 86)"
                d="M0 54.554L76.825 99.036L151.132 0L178 20.143L87.321 141L0 90.643L0 54.554Z"
                fill="#C7F45B"
            />
            <path
                d="M2 56C2 26.177 26.177 2 56 2L200 2C229.823 2 254 26.177 254 56L254 200C254 229.823 229.823 254 200 254L56 254C26.177 254 2 229.823 2 200Z"
                fill="none"
                stroke="#1F3D0D"
                stroke-width="4"
            />
        </svg>
    @else
        <svg
            class="{{ $iconClass }} shrink-0"
            viewBox="0 0 72 72"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            {{-- Segi enam terbuka + centang resmi dari okcek-logo-dark.svg & okcek-logo-light.svg --}}
            <path
                transform="translate(4.75 0.5)"
                d="M30.674 0L52.5 12.557L42.472 18.466L30.674 11.67L11.798 22.602L11.798 39L0 32.205L0 17.727L30.674 0Z"
                fill="{{ $hexagonColor }}"
            />
            <path
                transform="translate(4.75 22)"
                d="M0 19.152L26.975 34.768L53.066 0L62.5 7.071L30.66 49.5L0 31.821L0 19.152Z"
                fill="{{ $checkColor }}"
            />
        </svg>

        <span class="font-bold tracking-tight {{ $textClass }} {{ $wordmarkColor }}">
            Okcek
        </span>
    @endif
</span>
