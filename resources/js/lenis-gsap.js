import Lenis from 'lenis';
import gsap from 'gsap';

let lenisInstance = null;
let tickerCallback = null;
let mmInstance = null;

function isReducedMotion() {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function initLenisScroll() {
  if (isReducedMotion()) return null;
  if (lenisInstance) return lenisInstance;

  lenisInstance = new Lenis({
    duration: 0.9,
    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
    smoothWheel: true,
    syncTouch: false,
    autoRaf: false,
  });

  tickerCallback = (time) => {
    lenisInstance?.raf(time * 1000);
  };
  gsap.ticker.add(tickerCallback);
  gsap.ticker.lagSmoothing(0);

  return lenisInstance;
}

export function pauseSmoothScroll() {
  lenisInstance?.stop();
}

export function resumeSmoothScroll() {
  lenisInstance?.start();
}

export function scrollToSection(target, offset = -16) {
  if (!lenisInstance) {
    const el = typeof target === 'string' ? document.querySelector(target) : target;
    el?.scrollIntoView({ behavior: 'auto', block: 'start' });
    return;
  }
  lenisInstance.scrollTo(target, { offset });
}

export function destroyLenisScroll() {
  if (tickerCallback) {
    gsap.ticker.remove(tickerCallback);
    tickerCallback = null;
  }
  if (window.__okcekLenis === lenisInstance) {
    window.__okcekLenis = null;
  }
  lenisInstance?.destroy();
  lenisInstance = null;
}

export function initGsapAnimations() {
  mmInstance?.revert();
  mmInstance = gsap.matchMedia();

  mmInstance.add('(prefers-reduced-motion: no-preference)', () => {
    const loginHero = gsap.utils.toArray('[data-gsap="login-hero"]');
    const kpiCards = gsap.utils.toArray('[data-gsap="kpi-card"]');
    const banner = document.querySelector('[data-gsap="highlight-banner"]');
    const chartBars = gsap.utils.toArray('[data-gsap="chart-bar"]');

    // 1. Entrance hero Login (01)
    if (loginHero.length) {
      gsap.from(loginHero, {
        opacity: 0,
        y: 12,
        duration: 0.24,
        stagger: { each: 0.06, amount: 0.18 },
        ease: 'power2.out',
        clearProps: 'transform,opacity',
      });
    }

    // 2. Entrance KPI bertahap (<= 240ms) + banner sorotan
    if (kpiCards.length || banner) {
      const tl = gsap.timeline({ defaults: { ease: 'power2.out' } });

      if (kpiCards.length) {
        tl.from(kpiCards, {
          opacity: 0,
          y: 10,
          duration: 0.22,
          stagger: { each: 0.06, amount: 0.18 },
          clearProps: 'transform,opacity',
        });
      }

      if (banner) {
        tl.from(
          banner,
          {
            opacity: 0,
            y: 8,
            duration: 0.2,
            clearProps: 'transform,opacity',
          },
          kpiCards.length ? '-=0.12' : 0
        );
      }
    }

    // 3. Grafik batang 30 hari (scaleY dari bawah, <= 240ms)
    if (chartBars.length) {
      gsap.fromTo(
        chartBars,
        { scaleY: 0, transformOrigin: 'bottom center' },
        {
          scaleY: 1,
          duration: 0.24,
          ease: 'power2.out',
          stagger: { each: 0.008, amount: 0.24, from: 'start' },
          clearProps: 'transform',
        }
      );
    }

    // 4. Scroll reveal sekali pakai untuk daftar panjang & riwayat
    // IntersectionObserver menggantikan ScrollTrigger agar tidak ada layout read sinkron saat init.
    if ('IntersectionObserver' in window) {
      const revealObserver = new IntersectionObserver(
        (entries, observer) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            gsap.from(entry.target, {
              opacity: 0,
              y: 12,
              duration: 0.22,
              ease: 'power2.out',
              clearProps: 'transform,opacity',
            });
          });
        },
        { rootMargin: '0px 0px -10% 0px', threshold: 0 }
      );

      gsap.utils.toArray('[data-gsap="reveal"]').forEach((section) => {
        revealObserver.observe(section);
      });
    }

    // 5. Transisi kartu pemasok daftar belanja (03)
    replayShoppingListTransition();
  });

  return mmInstance;
}

export function initQuickEntryDrawer() {
  const backdrop = document.querySelector('[data-gsap-backdrop]');
  const drawer = document.querySelector('[data-gsap-drawer]');
  const qtyInput = document.querySelector('#input-jumlah');
  if (!drawer || !backdrop) return null;

  let lastTriggerEl = null;

  const getFocusableElements = () =>
    Array.from(
      drawer.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )
    ).filter((el) => el.offsetParent !== null || el === document.activeElement);

  const focusAmountInput = () => {
    if (!qtyInput || qtyInput.offsetParent === null) return;
    qtyInput.focus({ preventScroll: true });
    qtyInput.select?.();
  };

  const open = (triggerEl = null) => {
    lastTriggerEl = triggerEl || document.activeElement;
    pauseSmoothScroll();
    gsap.killTweensOf([backdrop, drawer]);

    backdrop.classList.remove('hidden');
    drawer.classList.remove('hidden');
    drawer.classList.add('flex');
    drawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');

    const isMobile = window.matchMedia('(max-width: 639px)').matches;

    if (isReducedMotion()) {
      gsap.set(backdrop, { opacity: 1 });
      gsap.set(drawer, { xPercent: 0, yPercent: 0 });
      focusAmountInput();
      return;
    }

    gsap.set(drawer, isMobile ? { xPercent: 0, yPercent: 100 } : { xPercent: 100, yPercent: 0 });
    gsap.fromTo(backdrop, { opacity: 0 }, { opacity: 1, duration: 0.16, ease: 'power2.out' });
    gsap.to(drawer, {
      xPercent: 0,
      yPercent: 0,
      duration: 0.22,
      ease: 'power3.out',
      clearProps: 'transform',
      onComplete: focusAmountInput,
    });
  };

  const close = () => {
    gsap.killTweensOf([backdrop, drawer]);
    const isMobile = window.matchMedia('(max-width: 639px)').matches;

    const finishClose = () => {
      backdrop.classList.add('hidden');
      drawer.classList.add('hidden');
      drawer.classList.remove('flex');
      drawer.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('overflow-hidden');
      gsap.set(drawer, { clearProps: 'transform' });
      resumeSmoothScroll();
      lastTriggerEl?.focus?.();
    };

    if (isReducedMotion()) {
      finishClose();
      return;
    }

    gsap.to(backdrop, { opacity: 0, duration: 0.14, ease: 'power2.in' });
    gsap.to(drawer, {
      xPercent: isMobile ? 0 : 100,
      yPercent: isMobile ? 100 : 0,
      duration: 0.18,
      ease: 'power2.in',
      onComplete: finishClose,
    });
  };

  document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
    btn.addEventListener('click', close);
  });

  backdrop.addEventListener('click', close);
  document.addEventListener('keydown', (e) => {
    if (drawer.getAttribute('aria-hidden') !== 'false') return;

    if (e.key === 'Escape') {
      e.preventDefault();
      close();
      return;
    }

    if (e.key === 'Tab') {
      const focusables = getFocusableElements();
      if (!focusables.length) return;
      const first = focusables[0];
      const last = focusables[focusables.length - 1];

      if (!drawer.contains(document.activeElement)) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus();
        return;
      }

      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  if (drawer.dataset.autoOpen === 'true') {
    window.requestAnimationFrame(() => {
      open();
    });
  }

  return { open, close };
}

export function replayShoppingListTransition(containerSelector = '[data-gsap="shopping-list"]') {
  if (isReducedMotion()) return;

  const cards = gsap.utils.toArray(`${containerSelector} [data-gsap="supplier-card"]`);
  if (!cards.length) return;

  gsap.fromTo(
    cards,
    { opacity: 0, y: 8 },
    {
      opacity: 1,
      y: 0,
      duration: 0.2,
      ease: 'power2.out',
      stagger: { each: 0.05, amount: 0.2 },
      clearProps: 'transform,opacity',
    }
  );
}