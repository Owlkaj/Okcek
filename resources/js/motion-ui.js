import { animate } from 'motion/mini';

export function prefersReducedMotion() {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function initMotionUi() {
  initButtonAndRowMicroInteractions();
  initCategoryTabUnderline();
  highlightSavedRowFromDataset();
  animateAlertsOnMount();
}

function initButtonAndRowMicroInteractions() {
  let activePressedEl = null;

  document.addEventListener('pointerdown', (event) => {
    const target = event.target.closest('[data-motion-press]');
    if (!target || target.disabled || prefersReducedMotion()) return;

    activePressedEl = target;
    animate(target, { scale: 0.98 }, { duration: 0.12, ease: 'easeOut' });
  });

  const resetPress = () => {
    if (!activePressedEl) return;
    const target = activePressedEl;
    activePressedEl = null;

    if (prefersReducedMotion()) {
      target.style.transform = '';
      return;
    }
    animate(target, { scale: 1 }, { duration: 0.12, ease: 'easeOut' });
  };

  document.addEventListener('pointerup', resetPress);
  document.addEventListener('pointercancel', resetPress);

  if (window.matchMedia('(hover: hover)').matches) {
    document.querySelectorAll('[data-motion-row]').forEach((row) => {
      row.addEventListener('pointerenter', () => {
        if (prefersReducedMotion()) return;
        animate(row, { y: -1 }, { duration: 0.12, ease: 'easeOut' });
      });

      row.addEventListener('pointerleave', () => {
        if (prefersReducedMotion()) return;
        animate(row, { y: 0 }, { duration: 0.12, ease: 'easeOut' });
      });
    });
  }
}

function initCategoryTabUnderline() {
  document.querySelectorAll('[data-motion-tabs]').forEach((tabList) => {
    const indicator = tabList.querySelector('[data-motion-tab-indicator]');
    const tabs = Array.from(tabList.querySelectorAll('[data-motion-tab]'));
    if (!indicator || !tabs.length) return;

    indicator.style.transformOrigin = 'left center';

    const moveIndicator = (activeTab, instant = false) => {
      if (!activeTab) return;
      const listRect = tabList.getBoundingClientRect();
      const tabRect = activeTab.getBoundingClientRect();
      const x = tabRect.left - listRect.left + tabList.scrollLeft;
      const width = tabRect.width;

      if (instant || prefersReducedMotion()) {
        indicator.style.transform = `translateX(${x}px) scaleX(${width})`;
        return;
      }

      animate(
        indicator,
        { x, scaleX: width },
        { duration: 0.18, ease: [0.22, 1, 0.36, 1] }
      );
    };

    let currentTab =
      tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0];
    moveIndicator(currentTab, true);

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        tabs.forEach((item) => item.setAttribute('aria-selected', String(item === tab)));
        currentTab = tab;
        moveIndicator(tab, false);
      });
    });

    window.addEventListener('resize', () => moveIndicator(currentTab, true));
  });
}

export function highlightSavedRow(rowEl) {
  if (!rowEl) return;

  // Pertahankan sorotan warna #EAFED6 instan 900ms pada mode reduced-motion
  rowEl.style.backgroundColor = '#EAFED6';
  window.setTimeout(() => {
    if (prefersReducedMotion()) {
      rowEl.style.backgroundColor = '';
      return;
    }
    rowEl.style.transition = 'background-color 220ms ease-out';
    rowEl.style.backgroundColor = '';
    window.setTimeout(() => {
      rowEl.style.transition = '';
    }, 240);
  }, 900);
}

function highlightSavedRowFromDataset() {
  document.querySelectorAll('[data-saved-row="true"]').forEach((savedRow) => {
    highlightSavedRow(savedRow);
  });
}

function animateAlertsOnMount() {
  if (prefersReducedMotion()) return;
  document.querySelectorAll('[data-motion-alert]').forEach((alertEl) => {
    animate(
      alertEl,
      { opacity: [0, 1], y: [-6, 0] },
      { duration: 0.18, ease: 'easeOut' }
    );
  });
}