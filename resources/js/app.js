import './bootstrap';
import { initLenisScroll, initGsapAnimations, initQuickEntryDrawer } from './lenis-gsap';
import { initMotionUi } from './motion-ui';

document.addEventListener('DOMContentLoaded', () => {
  initLenisScroll();
  initGsapAnimations();
  initQuickEntryDrawer();
  initMotionUi();
});