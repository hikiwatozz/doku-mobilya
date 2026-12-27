(() => {
  const filters = document.querySelector('.filter-disclosure');
  if (filters && window.matchMedia('(max-width: 640px)').matches) {
    const active = [...filters.querySelectorAll('input, select')].some(field => field.value !== '');
    filters.open = active;
  }
  const review = document.getElementById('yorum-formu');
  if (!review) return;
  document.querySelectorAll('[data-open-review]').forEach(link => {
    link.addEventListener('click', event => {
      event.preventDefault();
      review.open = true;
      review.scrollIntoView({ block: 'start', behavior: 'auto' });
      review.querySelector('input:not([type="hidden"])')?.focus({ preventScroll: true });
    });
  });
  review.querySelector('[data-close-review]')?.addEventListener('click', () => {
    review.open = false;
    review.querySelector('summary')?.focus();
  });
})();
