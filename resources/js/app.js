import './bootstrap';
import { initLenisScroll, initGsapAnimations, initQuickEntryDrawer } from './lenis-gsap';
import { initMotionUi } from './motion-ui';

document.addEventListener('DOMContentLoaded', () => {
  window.__okcekLenis = initLenisScroll();
  initGsapAnimations();
  window.__okcekDrawer = initQuickEntryDrawer();
  initMotionUi();
});