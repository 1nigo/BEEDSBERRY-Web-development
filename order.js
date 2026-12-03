const PRICING = (window.DB_PRICING && window.DB_PRICING.series) || {};
const BEAD_PRICES = (window.DB_PRICING && window.DB_PRICING.beads) || {};

function getSeriesFromUrl() {
  const params = new URLSearchParams(window.location.search);
  const series = (params.get('series') || '').toLowerCase();
  return PRICING[series] ? series : (Object.keys(PRICING)[0] || 'pink');
}

function layerPrice(series, layers) {
  const rules = PRICING[series];
  if (!rules) return 0;
  if (layers <= 3) return rules.base3;
  if (layers === 4) return rules.base4;
  if (layers === 5) return rules.base5;
  return rules.base5 + (layers - 5) * rules.extraLayer;
}

function calculateTotal(series) {
  const rules = PRICING[series];
  if (!rules) return 0;

  const layers = Math.max(3, Math.min(12, parseInt(document.getElementById('layers').value, 10) || 3));
  const beadVal = document.getElementById('beads').value;
  const beadExtra = parseFloat(BEAD_PRICES[beadVal]) || 0;
  const wantsLetters = document.querySelector('input[name="letterChoice"]:checked').value === 'yes';
  const letters = wantsLetters ? document.getElementById('letters').value.trim() : '';

  let total = layerPrice(series, layers) + beadExtra;
  total += letters.length * rules.letterPrice;

  return total;
}

function updatePriceDisplay(series) {
  const total = calculateTotal(series);
  document.getElementById('priceTotal').textContent = '₱' + total.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
  const series = getSeriesFromUrl();
  const rules = PRICING[series];

  document.getElementById('series').value = series;
  if (rules) {
    document.getElementById('orderTitle').textContent = rules.label + ' — build your charm.ᐟ';
  }

  const isCustom = Boolean(rules && rules.requiresTheme);
  document.getElementById('theme-field').style.display = isCustom ? 'block' : 'none';
  document.getElementById('theme').required = isCustom;

  const lettersField = document.getElementById('letters-field');
  const lettersInput = document.getElementById('letters');
  const letterRadios = document.querySelectorAll('input[name="letterChoice"]');

  function syncLettersVisibility() {
    const wantsLetters = document.querySelector('input[name="letterChoice"]:checked').value === 'yes';
    lettersField.style.display = wantsLetters ? 'block' : 'none';
    if (!wantsLetters) {
      lettersInput.value = '';
      lettersField.classList.remove('has-error');
    }
    updatePriceDisplay(series);
  }

  letterRadios.forEach(r => r.addEventListener('change', syncLettersVisibility));
  document.getElementById('layers').addEventListener('input', () => updatePriceDisplay(series));
  document.getElementById('beads').addEventListener('change', () => updatePriceDisplay(series));
  lettersInput.addEventListener('input', () => updatePriceDisplay(series));

  syncLettersVisibility();

  document.getElementById('orderForm').addEventListener('submit', function (e) {
    let valid = true;

    const layersField = document.getElementById('group-layers');
    const layersVal = parseInt(document.getElementById('layers').value, 10);
    if (!layersVal || layersVal < 3 || layersVal > 12) {
      layersField.classList.add('has-error');
      valid = false;
    } else {
      layersField.classList.remove('has-error');
    }

    const beadsField = document.getElementById('group-beads');
    if (!document.getElementById('beads').value) {
      beadsField.classList.add('has-error');
      valid = false;
    } else {
      beadsField.classList.remove('has-error');
    }

    if (isCustom) {
      const themeField = document.getElementById('theme-field');
      const themeVal = document.getElementById('theme').value.trim();
      if (!themeVal || themeVal.length > 300) {
        themeField.classList.add('has-error');
        valid = false;
      } else {
        themeField.classList.remove('has-error');
      }
    }

    const wantsLetters = document.querySelector('input[name="letterChoice"]:checked').value === 'yes';
    const lettersVal = lettersInput.value.trim();
    if (wantsLetters && (lettersVal.length === 0 || lettersVal.length > 20)) {
      lettersField.classList.add('has-error');
      valid = false;
    } else {
      lettersField.classList.remove('has-error');
    }

    const contactField = document.getElementById('group-contact');
    const contactVal = document.getElementById('contact_number').value.replace(/[\s-]+/g, '').trim();
    if (!/^(09|\+639)\d{9}$/.test(contactVal)) {
      contactField.classList.add('has-error');
      valid = false;
    } else {
      contactField.classList.remove('has-error');
    }

    const addressField = document.getElementById('group-address');
    const addressVal = document.getElementById('delivery_address').value.trim();
    if (addressVal.length < 10 || addressVal.length > 500) {
      addressField.classList.add('has-error');
      valid = false;
    } else {
      addressField.classList.remove('has-error');
    }

    const paymentField = document.getElementById('group-payment');
    if (!document.getElementById('payment_method').value) {
      paymentField.classList.add('has-error');
      valid = false;
    } else {
      paymentField.classList.remove('has-error');
    }

    if (!valid) {
      e.preventDefault();
    }
  });
});