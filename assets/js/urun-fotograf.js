(() => {
  const trigger = document.getElementById('photo-trigger');
  const dialog = document.getElementById('photo-dialog');
  if (!trigger || !dialog || typeof dialog.showModal !== 'function') return;

  const closeButton = dialog.querySelector('.photo-close');
  let scrollPosition = 0;
  let previousStyle = null;
  let closing = false;
  let closeTimer;

  function closePhoto() {
    if (!dialog.open || closing) return;
    closing = true;
    dialog.classList.add('is-closing');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    closeTimer = window.setTimeout(() => dialog.close(), reducedMotion ? 0 : 160);
  }

  trigger.addEventListener('click', () => {
    if (dialog.open) return;
    scrollPosition = window.scrollY;
    previousStyle = document.body.getAttribute('style');
    document.body.style.position = 'fixed';
    document.body.style.top = '-' + scrollPosition + 'px';
    document.body.style.left = '0';
    document.body.style.right = '0';
    dialog.showModal();
    closeButton.focus({ preventScroll: true });
  });
  closeButton.addEventListener('click', closePhoto);
  dialog.addEventListener('cancel', event => {
    event.preventDefault();
    closePhoto();
  });
  dialog.addEventListener('click', event => {
    if (event.target === dialog || event.target.classList.contains('photo-view')) closePhoto();
  });
  dialog.addEventListener('close', () => {
    window.clearTimeout(closeTimer);
    dialog.classList.remove('is-closing');
    closing = false;
    if (previousStyle === null) document.body.removeAttribute('style');
    else document.body.setAttribute('style', previousStyle);
    window.scrollTo(0, scrollPosition);
    trigger.focus({ preventScroll: true });
  });
})();
