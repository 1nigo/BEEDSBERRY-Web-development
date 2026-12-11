(() => {
  'use strict';
  const form = document.getElementById('orderForm');
  if (!form) return;

  const basePrice = Number(form.dataset.basePrice);
  const layerFee = Number(form.dataset.layerFee);
  const letterFee = Number(form.dataset.letterFee);
  const priceUnavailable = form.dataset.priceUnavailable === '1';
  const seriesInput = document.getElementById('series');
  const series = seriesInput ? seriesInput.value : form.dataset.series;
  const layers = document.getElementById('layers');
  const letters = document.getElementById('letters');
  const beads = document.getElementById('beads');
  const themeField = document.getElementById('theme-field');
  const theme = document.getElementById('theme');
  const money = value => `₱${value.toFixed(2)}`;

  const setError = (field, show) => {
    if (!field) return;
    field.classList.toggle('has-error', Boolean(show));
    const control = field.querySelector('input, select, textarea');
    if (control) control.setAttribute('aria-invalid', show ? 'true' : 'false');
  };
  const isCustom = series === 'Custom';
  if (themeField && theme) {
    themeField.hidden = !isCustom;
    theme.required = isCustom;
    theme.disabled = !isCustom;
  }

  function updatePrice() {
    const count = Number.parseInt(layers.value, 10);
    const layerCount = Number.isInteger(count) && count >= 3 && count <= 12 ? count : 3;
    const letterCount = Array.from(letters.value.trim()).length;
    const beadOption = beads && beads.selectedOptions[0];
    const beadExtra = beadOption ? Number(beadOption.dataset.extraPrice || 0) : 0;
    const customization = Math.max(0, layerCount - 3) * layerFee + letterCount * letterFee + beadExtra;
    document.getElementById('customPrice').textContent = money(customization);
    document.getElementById('priceTotal').textContent = money(basePrice + customization);
  }

  if (beads) beads.addEventListener('change', updatePrice);

  layers.addEventListener('input', () => {
    const count = Number(layers.value);
    setError(document.getElementById('group-layers'), !Number.isInteger(count) || count < 3 || count > 12);
    updatePrice();
  });
  letters.addEventListener('input', () => {
    setError(letters.closest('.order-field'), Array.from(letters.value).length > 20);
    updatePrice();
  });

  form.addEventListener('submit', event => {
    let valid = !priceUnavailable;
    const count = Number(layers.value);
    const layerValid = Number.isInteger(count) && count >= 3 && count <= 12;
    setError(document.getElementById('group-layers'), !layerValid);
    valid = valid && layerValid;

    ['beads', 'contact_number', 'delivery_address', 'payment_method'].forEach(id => {
      const control = document.getElementById(id);
      const field = control.closest('.order-field');
      let okay = control.value.trim() !== '';
      if (id === 'contact_number') okay = /^09\d{9}$/.test(control.value.replace(/[\s-]/g, ''));
      if (id === 'delivery_address') okay = control.value.trim().length >= 8;
      setError(field, !okay);
      valid = valid && okay;
    });
    if (isCustom) {
      const okay = Boolean(theme.value.trim());
      setError(themeField, !okay);
      valid = valid && okay;
    }
    const lettersOkay = Array.from(letters.value).length <= 20 && /^[A-Za-z ]*$/.test(letters.value);
    setError(letters.closest('.order-field'), !lettersOkay);
    valid = valid && lettersOkay;

    if (!valid) {
      event.preventDefault();
      const firstError = form.querySelector('.order-field.has-error input, .order-field.has-error select, .order-field.has-error textarea');
      if (firstError) firstError.focus();
      const summary = document.getElementById('order-client-error');
      if (summary) summary.hidden = false;
    }
  });
  updatePrice();
})();
