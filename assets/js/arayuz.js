(() => {
  document.querySelector('[data-print-report]')?.addEventListener('click', () => window.print());

  const filters = document.querySelector('.filter-disclosure');
  if (filters && window.matchMedia('(max-width: 640px)').matches) {
    const active = [...filters.querySelectorAll('input:not([type="hidden"]), select')]
      .some(field => field.type === 'checkbox' ? field.checked : field.value !== '');
    filters.open = active;
  }
  document.querySelectorAll('[data-review-form]').forEach(form => {
    const submit = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[data-review-progress]');
    const close = form.querySelector('[data-close-review]');
    const sending = value => {
      submit.disabled = value;
      status.hidden = !value;
      if (close) close.disabled = value;
    };
    form.addEventListener('submit', event => {
      if (submit.disabled) {
        event.preventDefault();
        return;
      }
      sending(true);
    });
    window.addEventListener('pageshow', () => sending(false));
  });

  document.querySelectorAll('[data-analysis-edit]').forEach(form => {
    const topics = new Map([...form.querySelectorAll('[name="kategoriler[]"]')].map(field => [field.value, field]));
    form.querySelectorAll('[name="sikayetler[]"]').forEach(complaint => {
      const topic = topics.get(complaint.value);
      complaint.addEventListener('change', () => {
        if (complaint.checked) topic.checked = true;
      });
      topic.addEventListener('change', () => {
        if (!topic.checked) complaint.checked = false;
      });
    });
  });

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
