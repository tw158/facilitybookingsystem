document.addEventListener('DOMContentLoaded', () => {
  // Keep fixed Bootstrap dialogs outside the animated page container.
  document.querySelectorAll('.modal[id^="facility-"], .modal[id^="maintenance-"]')
    .forEach(modal => document.body.appendChild(modal));
  const modalId = document.querySelector('meta[name="reopen-modal"]')?.content;
  if (modalId && window.bootstrap?.Modal) {
    const element = document.getElementById(modalId);
    if (element) window.bootstrap.Modal.getOrCreateInstance(element).show();
  }
  document.querySelectorAll('[data-slot-date]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.value && input.checkValidity()) input.form.requestSubmit();
    });
  });
  document.querySelectorAll('[data-slot-picker]').forEach(picker => {
    const slots = [...picker.querySelectorAll('[data-booking-slot]')];
    if (!slots.length) return;

    const actions = picker.querySelector('[data-slot-actions]');
    const message = picker.querySelector('[data-slot-message]');
    const continueButton = picker.querySelector('[data-slot-continue]');
    const selected = new Set();
    actions.hidden = false;

    function selectSlot(slot) {
      if (selected.has(slot)) {
        selected.delete(slot);
      } else {
        if (selected.size === 2) {
          message.textContent = 'Two slots maximum. Deselect a slot to change your selection.';
          return;
        }
        const [first] = selected;
        if (first && first.dataset.end !== slot.dataset.start && slot.dataset.end !== first.dataset.start) {
          message.textContent = 'Choose an available slot immediately before or after your selected slot.';
          return;
        }
        selected.add(slot);
      }

      slots.forEach(option => {
        const pressed = selected.has(option);
        option.setAttribute('aria-pressed', String(pressed));
        option.classList.toggle('btn-primary', pressed);
        option.classList.toggle('btn-outline-primary', !pressed);
        option.querySelector('[data-slot-state]').textContent = pressed ? 'Selected' : 'Available';
      });
      continueButton.disabled = selected.size === 0;
      message.textContent = selected.size
        ? `${selected.size} ${selected.size === 1 ? 'hour' : 'hours'} selected.`
        : 'Select up to two consecutive slots.';
    }

    slots.forEach(slot => {
      slot.setAttribute('role', 'button');
      slot.setAttribute('aria-pressed', 'false');
      slot.addEventListener('click', event => {
        event.preventDefault();
        selectSlot(slot);
      });
      slot.addEventListener('keydown', event => {
        if (event.key === ' ') {
          event.preventDefault();
          selectSlot(slot);
        }
      });
    });

    continueButton.addEventListener('click', () => {
      const [first, second] = slots.filter(slot => selected.has(slot));
      if (!first) return;

      const url = new URL(first.href);
      url.searchParams.set('to', (second ?? first).dataset.end);
      window.location.assign(url.href);
    });
  });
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
