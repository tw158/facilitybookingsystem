document.addEventListener('DOMContentLoaded', () => {
  // Keep fixed Bootstrap dialogs outside the animated page container.
  document.querySelectorAll('.modal[id^="facility-"], .modal[id^="maintenance-"]')
    .forEach(modal => document.body.appendChild(modal));
  const modalId = document.querySelector('meta[name="reopen-modal"]')?.content;
  if (modalId && window.bootstrap?.Modal) {
    const element = document.getElementById(modalId);
    if (element) window.bootstrap.Modal.getOrCreateInstance(element).show();
  }
  document.querySelectorAll('form[data-submit-once]').forEach(form => {
    form.querySelectorAll('.is-invalid').forEach(field => {
      const clearError = () => field.classList.remove('is-invalid');
      field.addEventListener('input', clearError, { once: true });
      field.addEventListener('change', clearError, { once: true });
    });
    form.addEventListener('submit', event => {
      if (form.dataset.submitted === 'true') { event.preventDefault(); return; }
      if (!form.checkValidity()) return;
      form.dataset.submitted = 'true';
      const button = form.querySelector('button[type="submit"]');
      if (button) { button.disabled = true; button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'); }
    });
  });
});
