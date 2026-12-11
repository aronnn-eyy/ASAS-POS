/* POS clipboard restriction: disable copy, cut and paste on the register screen. */
(() => {
  'use strict';
  const stopClipboard = (event) => {
    event.preventDefault();
    event.stopImmediatePropagation();
    return false;
  };

  ['copy', 'cut', 'paste'].forEach((type) => {
    document.addEventListener(type, stopClipboard, true);
  });

  document.addEventListener('keydown', (event) => {
    const key = String(event.key || '').toLowerCase();
    const command = event.ctrlKey || event.metaKey;
    const clipboardShortcut = command && ['c', 'v', 'x'].includes(key);
    const insertShortcut = event.shiftKey && key === 'insert' ||
      event.ctrlKey && key === 'insert';
    if (clipboardShortcut || insertShortcut) stopClipboard(event);
  }, true);
})();
