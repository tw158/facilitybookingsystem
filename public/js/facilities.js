document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form').forEach(form => {
    const type = form.querySelector('select[name="type"]');
    const sportField = form.querySelector('[data-sport-field]');
    const sport = sportField?.querySelector('select[name="sport_type"]');
    const mode = form.querySelector('select[name="booking_mode"]');
    const exclusive = form.querySelector('[data-exclusive-only]');
    const sharedInfo = form.querySelector('[data-shared-only]');
    const unitCount = exclusive?.querySelector('input[name="unit_count"]');
    const capacity = form.querySelector('input[name="capacity"]');
    const capacityLabel = form.querySelector('[data-capacity-label]');
    if (!type || !sportField || !sport) return;
    const updateSport = () => {
      const enabled = type.value === 'Sports facility';
      sportField.hidden = !enabled;
      sport.disabled = !enabled;
      sport.required = enabled && form.method.toLowerCase() !== 'get';
      if (!enabled) sport.value = '';
      if (mode) {
        const shared = enabled && ['Swimming', 'Gym'].includes(sport.value);
        mode.value = shared ? 'shared_capacity' : 'exclusive';
        if (exclusive) exclusive.hidden = shared;
        if (sharedInfo) sharedInfo.hidden = !shared;
        if (unitCount) { unitCount.disabled = shared; unitCount.required = !shared; }
        if (capacity) capacity.max = shared ? '100' : '10000';
        if (capacityLabel) capacityLabel.textContent = shared ? 'Maximum People per Time Slot *' : 'Capacity per court or room *';
      }
    };
    type.addEventListener('change', updateSport);
    sport.addEventListener('change', updateSport);
    updateSport();
  });
  // Keep fixed Bootstrap dialogs outside the animated page container.
  document.querySelectorAll('.modal[id^="facility-"], .modal[id^="maintenance-"]')
    .forEach(modal => document.body.appendChild(modal));
  const modalId = document.querySelector('meta[name="reopen-modal"]')?.content;
  if (modalId && window.bootstrap?.Modal) {
    const element = document.getElementById(modalId);
    if (element) window.bootstrap.Modal.getOrCreateInstance(element).show();
  }
  function initializeSlotPickers() {
  document.querySelectorAll('[data-slot-picker]').forEach(picker => {
    if (picker.dataset.slotPickerReady === 'true') return;
    picker.dataset.slotPickerReady = 'true';
    const slots = [...picker.querySelectorAll('[data-booking-slot]')];
    if (!slots.length) return;

    const actions = picker.querySelector('[data-slot-actions]');
    const message = picker.querySelector('[data-slot-message]');
    const continueButton = picker.querySelector('[data-slot-continue]');
    const selected = new Set();
    slots.forEach(option => { option.dataset.originalState = option.querySelector('[data-slot-state]').textContent; });
    actions.hidden = false;
    picker.resetSelection = () => {
      selected.clear();
      slots.forEach(option => {
        option.setAttribute('aria-pressed', 'false');
        option.classList.remove('btn-primary');
        option.classList.add('btn-outline-primary');
        option.querySelector('[data-slot-state]').textContent = option.dataset.originalState;
      });
      continueButton.disabled = true;
      message.textContent = 'Select up to two consecutive slots.';
    };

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
        option.querySelector('[data-slot-state]').textContent = pressed ? 'Selected' : option.dataset.originalState;
      });
      continueButton.disabled = selected.size === 0;
      const selectedMinutes = [...selected].reduce((total, option) =>
        total + (new Date(option.dataset.end) - new Date(option.dataset.start)) / 60000, 0);
      message.textContent = selected.size
        ? selectedMinutes % 60 === 0
          ? `${selectedMinutes / 60} ${selectedMinutes === 60 ? 'hour' : 'hours'} selected.`
          : `${selectedMinutes} minutes selected.`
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
  }
  initializeSlotPickers();

  const slotSections = document.querySelectorAll('[data-slot-section]');
  if (slotSections.length) {
    const controls = document.querySelector('[data-slot-controls]');
    let refreshCount = 0;
    let pendingPanel = null;
    let pendingUrl = null;
    let refreshedUrl = null;
    let refreshedAt = 0;
    const openedOnce = { availability: false, booking: false };
    const panel = name => document.querySelector(`[data-slot-panel="${name}"]`);
    const toggle = name => document.querySelector(`[data-slot-toggle="${name}"]`);
    const setOpen = (name, open) => {
      const target = panel(name);
      if (!target) return;
      if (!open && pendingPanel === name) refreshCount++;
      target.hidden = !open;
      toggle(name)?.setAttribute('aria-expanded', String(open));
      if (!open && name === 'booking') target.querySelector('[data-slot-picker]')?.resetSelection?.();
    };
    const showError = name => {
      const target = panel(name);
      if (!target) return;
      target.innerHTML = '<div class="alert alert-danger mt-3" role="alert">Availability could not be refreshed. Please try again.</div>';
    };
    const showControlsError = () => {
      controls.querySelector('[data-slot-controls-error]')?.remove();
      controls.insertAdjacentHTML('beforeend', '<div class="alert alert-danger mt-3" role="alert" data-slot-controls-error>Availability could not be refreshed. Please try again.</div>');
    };
    async function refreshSlots(url, name) {
      const destination = new URL(url, window.location.href);
      destination.hash = '';
      const request = ++refreshCount;
      pendingPanel = name;
      pendingUrl = destination.href;
      try {
      const response = await fetch(destination.href, {
        credentials: 'same-origin', cache: 'no-store',
        headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok || response.redirected) throw new Error('Availability request failed');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const freshControls = page.querySelector('[data-slot-controls-content]');
      const freshAvailability = page.querySelector('[data-slot-panel="availability"]');
      const freshBooking = page.querySelector('[data-slot-panel="booking"]');
      if (!freshControls || !freshAvailability || (panel('booking') && !freshBooking)) throw new Error('Availability response incomplete');
      if (request !== refreshCount) return;
      controls.querySelector('[data-slot-controls-error]')?.remove();
      if (name === null || destination.href !== window.location.href) {
        controls.querySelector('[data-slot-controls-content]').innerHTML = freshControls.innerHTML;
      }
      if (name !== 'booking' || (!openedOnce.availability && panel('availability').hidden)) {
        panel('availability').innerHTML = freshAvailability.innerHTML;
      }
      if ((name !== 'availability' || (!openedOnce.booking && panel('booking')?.hidden))
          && freshBooking && panel('booking')) {
        panel('booking').innerHTML = freshBooking.innerHTML;
      }
      initializeSlotPickers();
      refreshedUrl = destination.href;
      refreshedAt = Date.now();
      if (name) setOpen(name, true);
      window.history.replaceState(null, '', destination.href);
      } finally {
        if (request === refreshCount) {
          pendingPanel = null;
          pendingUrl = null;
        }
      }
    }
    controls.addEventListener('click', event => {
      const unitLink = event.target.closest('[data-slot-unit]');
      if (!unitLink) return;
      event.preventDefault();
      const destination = new URL(unitLink.href);
      const date = controls.querySelector('[data-slot-date]')?.value;
      if (date) destination.searchParams.set('date', date);
      refreshSlots(destination.href, null).catch(showControlsError);
    });
    controls.addEventListener('submit', event => {
      const form = event.target.closest('[data-slot-filter]');
      if (!form) return;
      event.preventDefault();
      if (!form.reportValidity()) return;
      const url = new URL(form.action);
      new FormData(form).forEach((value, key) => url.searchParams.set(key, value));
      refreshSlots(url.href, null).catch(showControlsError);
    });
    controls.addEventListener('change', event => {
      if (event.target.matches('[data-slot-date]') && event.target.value && event.target.checkValidity()) {
        event.target.form.requestSubmit();
      }
    });
    slotSections.forEach(section => {
      const name = section.dataset.slotSection;
      section.querySelector('[data-slot-toggle]')?.addEventListener('click', async () => {
        const button = toggle(name);
        button.disabled = true;
        try {
          const currentUrl = new URL(pendingUrl ?? window.location.href);
          const filter = controls.querySelector('[data-slot-filter]');
          if (filter && !pendingUrl) new FormData(filter).forEach((value, key) => currentUrl.searchParams.set(key, value));
          currentUrl.hash = '';
          if (!openedOnce[name] && refreshedUrl === currentUrl.href && Date.now() - refreshedAt < 5000) {
            setOpen(name, true);
          } else {
            await refreshSlots(currentUrl.href, name);
          }
          openedOnce[name] = true;
        }
        catch { showError(name); setOpen(name, true); }
        finally { button.disabled = false; }
      });
      section.addEventListener('click', event => {
        const closeButton = event.target.closest('[data-slot-close]');
        if (closeButton) { setOpen(name, false); return; }
      });
    });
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
