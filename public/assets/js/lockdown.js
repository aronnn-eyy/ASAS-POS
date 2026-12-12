/* Project-wide lockdown (loaded on every page):
   1) Copy, cut and paste are disabled (mouse menu, Ctrl/Cmd + C/X/V, Ctrl/Shift + Insert).
   2) The browser Back button / Alt+Left / mouse "back" is disabled, the page stays where it is.
   Note: client-side only - a deterrent, it cannot stop DevTools or a determined user. */
(() => {
  'use strict';
  if (window.__asasLockdown) return;
  window.__asasLockdown = true;

  /* ---- 1. Clipboard ---- */
  const stop = (e) => { e.preventDefault(); e.stopImmediatePropagation(); return false; };
  ['copy', 'cut', 'paste'].forEach((t) => document.addEventListener(t, stop, true));
  document.addEventListener('keydown', (e) => {
    const k = String(e.key || '').toLowerCase();
    const cmd = e.ctrlKey || e.metaKey;
    if ((cmd && ['c', 'x', 'v'].includes(k)) || (e.shiftKey && k === 'insert') || (e.ctrlKey && k === 'insert')) stop(e);
  }, true);

  /* ---- 1b. Text selection / highlight (typing fields stay usable) ---- */
  const isField = (t) => !!(t && t.closest && t.closest('input,textarea,select,[contenteditable="true"]'));
  document.addEventListener('selectstart', (e) => { if (!isField(e.target)) e.preventDefault(); }, true);
  document.addEventListener('dragstart', (e) => { if (!isField(e.target)) e.preventDefault(); }, true);
  document.addEventListener('mouseup', () => {                               // clear any highlight that still slipped through
    const sel = window.getSelection && window.getSelection();
    if (sel && !sel.isCollapsed && !isField(document.activeElement)) sel.removeAllRanges();
  }, true);
  document.addEventListener('keydown', (e) => {                              // Ctrl/Cmd + A (select all) outside typing fields
    if ((e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 'a' && !isField(e.target)) stop(e);
  }, true);

  /* ---- 2. Back button ---- */
  const lock = () => { try { history.pushState({ asasLock: 1 }, '', location.href); } catch (_) {} };
  lock();
  window.addEventListener('popstate', lock);                                // Back pressed: put the page straight back
  window.addEventListener('pageshow', (e) => { if (e.persisted) lock(); }); // restored from the back/forward cache
  document.addEventListener('keydown', (e) => {                              // Alt+Left / Alt+Right (history shortcuts)
    if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) stop(e);
  }, true);
})();
