@props([
    'id',
    'title',
    'subtitle' => null,
    'maxWidth' => 'max-w-lg',
    'open' => false,
])

<div
    id="{{ $id }}"
    data-okcek-modal
    data-lenis-prevent
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    aria-hidden="{{ $open ? 'false' : 'true' }}"
    class="{{ $open ? 'flex' : 'hidden' }} okcek-no-print fixed inset-0 z-50 items-center justify-center p-4 sm:p-6 overflow-y-auto"
>
    {{-- Backdrop Gelap --}}
    <div
        data-modal-backdrop
        class="fixed inset-0 bg-[#0B1405]/60"
        aria-hidden="true"
    ></div>

    {{-- Kontainer Dialog (border simetris, veil 3%, bebas border-l-4) --}}
    <div
        data-modal-panel
        class="okcek-card relative z-10 my-auto w-full {{ $maxWidth }} rounded-2xl border-[1.5px] border-[#0B1405]/25 p-5 sm:p-6 shadow-2xl space-y-5"
    >
        <div class="flex items-start justify-between gap-4 border-b border-[#4A7C0E]/20 pb-4">
            <div class="space-y-1">
                <h2 id="{{ $id }}-title" class="text-lg font-bold text-[#0B1405]">
                    {{ $title }}
                </h2>
                @if ($subtitle)
                    <p class="text-xs leading-5 text-[#4A7C0E]">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>

            <button
                type="button"
                data-modal-close="{{ $id }}"
                aria-label="Tutup dialog {{ $title }}"
                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#4A7C0E]/25 bg-white px-3 text-xs font-semibold text-[#1F3D0D] transition-colors hover:bg-[#EAFED6]"
            >
                Tutup
            </button>
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.__okcekModalInitialized) return;
                window.__okcekModalInitialized = true;

                const getFocusableElements = (container) =>
                    Array.from(
                        container.querySelectorAll(
                            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                        )
                    ).filter((el) => el.offsetParent !== null || el === document.activeElement);

                const lastTriggerMap = new WeakMap();

                const getOpenModals = () =>
                    Array.from(document.querySelectorAll('[data-okcek-modal][aria-hidden="false"]'));

                const syncBodyScrollLock = () => {
                    const anyOpen = getOpenModals().length > 0;
                    document.body.classList.toggle('overflow-hidden', anyOpen);
                    if (anyOpen) {
                        window.__okcekLenis?.stop?.();
                    } else {
                        window.__okcekLenis?.start?.();
                    }
                };

                window.openOkcekModal = (modalId, triggerEl = null) => {
                    const modal = document.getElementById(modalId);
                    if (!modal) return;

                    if (triggerEl) {
                        lastTriggerMap.set(modal, triggerEl);
                    } else if (document.activeElement && document.activeElement !== document.body) {
                        lastTriggerMap.set(modal, document.activeElement);
                    }

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    modal.setAttribute('aria-hidden', 'false');
                    syncBodyScrollLock();

                    window.requestAnimationFrame(() => {
                        const autofocusTarget =
                            modal.querySelector('[data-modal-focus]') ||
                            getFocusableElements(modal).find((el) => !el.hasAttribute('data-modal-close')) ||
                            getFocusableElements(modal)[0];
                        autofocusTarget?.focus({ preventScroll: true });
                    });
                };

                window.closeOkcekModal = (modalId, { restoreFocus = true } = {}) => {
                    const modal = document.getElementById(modalId);
                    if (!modal || modal.getAttribute('aria-hidden') === 'true') return;

                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    modal.setAttribute('aria-hidden', 'true');
                    syncBodyScrollLock();

                    if (restoreFocus) {
                        const trigger = lastTriggerMap.get(modal);
                        trigger?.focus?.();
                    }
                };

                document.addEventListener('click', (event) => {
                    const openTrigger = event.target.closest('[data-modal-open]');
                    if (openTrigger) {
                        const targetId = openTrigger.getAttribute('data-modal-open');
                        if (targetId) {
                            window.openOkcekModal(targetId, openTrigger);
                        }
                        return;
                    }

                    const closeTrigger = event.target.closest('[data-modal-close]');
                    if (closeTrigger) {
                        const explicitId = closeTrigger.getAttribute('data-modal-close');
                        const targetModal = explicitId
                            ? document.getElementById(explicitId)
                            : closeTrigger.closest('[data-okcek-modal]');
                        if (targetModal?.id) {
                            window.closeOkcekModal(targetModal.id);
                        }
                        return;
                    }

                    if (event.target.hasAttribute('data-modal-backdrop')) {
                        const targetModal = event.target.closest('[data-okcek-modal]');
                        if (targetModal?.id) {
                            window.closeOkcekModal(targetModal.id);
                        }
                    }
                });

                document.addEventListener('keydown', (event) => {
                    const openModals = getOpenModals();
                    if (!openModals.length) return;

                    const activeModal = openModals[openModals.length - 1];

                    if (event.key === 'Escape') {
                        event.preventDefault();
                        window.closeOkcekModal(activeModal.id);
                        return;
                    }

                    if (event.key === 'Tab') {
                        const focusables = getFocusableElements(activeModal);
                        if (!focusables.length) {
                            event.preventDefault();
                            return;
                        }

                        const first = focusables[0];
                        const last = focusables[focusables.length - 1];

                        if (!activeModal.contains(document.activeElement)) {
                            event.preventDefault();
                            (event.shiftKey ? last : first).focus();
                            return;
                        }

                        if (event.shiftKey && document.activeElement === first) {
                            event.preventDefault();
                            last.focus();
                        } else if (!event.shiftKey && document.activeElement === last) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                });

                // Kunci scroll jika ada modal yang langsung terbuka akibat error validasi server
                if (getOpenModals().length > 0) {
                    syncBodyScrollLock();
                    const firstModal = getOpenModals()[0];
                    window.requestAnimationFrame(() => {
                        const firstInvalid = firstModal.querySelector('[aria-invalid="true"]') || firstModal.querySelector('[data-modal-focus]');
                        firstInvalid?.focus({ preventScroll: true });
                    });
                }
            });
        </script>
    @endpush
@endonce
