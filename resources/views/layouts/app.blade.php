<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php $sectionTitle = trim($__env->yieldContent('title')); @endphp
    <title>{{ $sectionTitle !== '' ? $sectionTitle . ' — Okcek' : 'Okcek' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo/okcek-icon.svg') }}">
    <link rel="alternate icon" type="image/png" href="{{ asset('assets/logo/okcek-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased selection:bg-[#C7F45B] selection:text-[#0B1405]">
    {{-- Skip to main content (aksesibilitas keyboard) --}}
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-[#0B1405] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-[#EAFED6]"
    >
        Langsung ke konten utama
    </a>

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Navigasi Pemilik / Staf --}}
        <x-navigation
            :role="$navRole ?? null"
            :active-menu="$activeMenu ?? ''"
            :shopping-count="$shoppingCount ?? null"
        />

        {{-- Area Konten Utama (Soft Matte Sage-Mist) --}}
        <main
            id="main-content"
            class="okcek-surface-light flex-1 px-4 pt-5 pb-24 sm:px-6 sm:pb-10 lg:px-8 lg:py-7"
        >
            <div class="mx-auto w-full max-w-[1160px]">
                {{-- Pesan Alert Sukses / Error Terpusat --}}
                <x-alert
                    :success="$previewSuccess ?? null"
                    :error="$previewError ?? null"
                />

                @yield('content')
            </div>
        </main>
    </div>

    {{-- Interaksi ringan alert, dropdown avatar mobile & drawer tablet --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-alert-close]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    btn.closest('[data-alert-dismissible]')?.remove();
                });
            });

            const avatarBtn = document.getElementById('mobile-avatar-btn');
            const avatarMenu = document.getElementById('mobile-avatar-menu');
            const isAvatarMenuOpen = () => avatarBtn?.getAttribute('aria-expanded') === 'true';
            const setAvatarMenu = (show, { restoreFocus = false } = {}) => {
                if (!avatarBtn || !avatarMenu) return;
                avatarBtn.setAttribute('aria-expanded', String(show));
                avatarMenu.classList.toggle('hidden', !show);
                if (!show && restoreFocus) {
                    avatarBtn.focus();
                }
            };

            if (avatarBtn && avatarMenu) {
                avatarBtn.addEventListener('click', () => {
                    setAvatarMenu(!isAvatarMenuOpen());
                });
                document.addEventListener('click', (e) => {
                    if (isAvatarMenuOpen() && !avatarBtn.contains(e.target) && !avatarMenu.contains(e.target)) {
                        setAvatarMenu(false);
                    }
                });
            }

            const tabletOpen = document.querySelector('[data-tablet-nav-open]');
            const tabletClose = document.querySelector('[data-tablet-nav-close]');
            const tabletDrawer = document.getElementById('tablet-nav-drawer');
            const tabletBackdrop = document.getElementById('tablet-nav-backdrop');
            const isTabletNavOpen = () => Boolean(tabletDrawer && !tabletDrawer.classList.contains('hidden'));
            const getTabletFocusables = () => {
                if (!tabletDrawer) return [];
                return Array.from(
                    tabletDrawer.querySelectorAll(
                        'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    )
                );
            };
            const toggleTabletNav = (show, { restoreFocus = false } = {}) => {
                if (!tabletDrawer) return;
                const wasOpen = isTabletNavOpen();
                if (show === wasOpen) return;

                if (show && isAvatarMenuOpen()) {
                    setAvatarMenu(false);
                }

                tabletDrawer.classList.toggle('hidden', !show);
                tabletDrawer.classList.toggle('flex', show);
                tabletDrawer.setAttribute('aria-hidden', String(!show));
                tabletBackdrop?.classList.toggle('hidden', !show);
                tabletOpen?.setAttribute('aria-expanded', String(show));
                document.body.classList.toggle('overflow-hidden', show);

                if (show) {
                    window.__okcekLenis?.stop?.();
                    window.requestAnimationFrame(() => {
                        (tabletClose || getTabletFocusables()[0])?.focus();
                    });
                } else {
                    window.__okcekLenis?.start?.();
                    if (restoreFocus) {
                        tabletOpen?.focus();
                    }
                }
            };

            tabletOpen?.addEventListener('click', () => toggleTabletNav(true));
            tabletClose?.addEventListener('click', () => toggleTabletNav(false, { restoreFocus: true }));
            tabletBackdrop?.addEventListener('click', () => toggleTabletNav(false, { restoreFocus: true }));

            const desktopMedia = window.matchMedia('(min-width: 1024px)');
            desktopMedia.addEventListener?.('change', (e) => {
                if (e.matches && isTabletNavOpen()) {
                    toggleTabletNav(false);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (isTabletNavOpen()) {
                        e.preventDefault();
                        toggleTabletNav(false, { restoreFocus: true });
                        return;
                    }
                    if (isAvatarMenuOpen()) {
                        e.preventDefault();
                        setAvatarMenu(false, { restoreFocus: true });
                    }
                    return;
                }

                if (e.key === 'Tab' && isTabletNavOpen()) {
                    const focusables = getTabletFocusables();
                    if (!focusables.length) return;
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>