const PRICING = {
  pink:   { base3: 20, base4: 30, base5: 40, extraLayer: 10 },
  purple: { base3: 20, base4: 30, base5: 40, extraLayer: 10 },
  blue:   { base3: 20, base4: 30, base5: 40, extraLayer: 10 },
  custom: { base3: 30, base4: 40, base5: 50, extraLayer: 10 },
};
const LETTER_PRICE = 0.25; 

const SERIES_LABELS = {
  pink: 'Pink series',
  purple: 'Purple series',
  blue: 'Blue series',
  custom: 'Custom',
};

function getSeriesFromUrl() {
  const params = new URLSearchParams(window.location.search);
  const series = params.get('series');
  return PRICING[series] ? series : 'pink';
}

function layerPrice(series, layers) {
  const rules = PRICING[series];
  if (layers <= 3) return rules.base3;
  if (layers === 4) return rules.base4;
  if (layers === 5) return rules.base5;
  return rules.base5 + (layers - 5) * rules.extraLayer;
}

function calculateTotal(series) {
  const layers = Math.max(3, parseInt(document.getElementById('layers').value, 10) || 3);
  const wantsLetters = document.querySelector('input[name="letterChoice"]:checked').value === 'yes';
  const letters = wantsLetters ? document.getElementById('letters').value.trim() : '';

  let total = layerPrice(series, layers);
  total += letters.length * LETTER_PRICE;

  return total;
}

function updatePriceDisplay(series) {
  const total = calculateTotal(series);
  document.getElementById('priceTotal').textContent = '₱' + total.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
  const series = getSeriesFromUrl();
  document.getElementById('series').value = series;
  document.getElementById('orderTitle').textContent = SERIES_LABELS[series] + ' — build your charm.ᐟ';

  const isCustom = series === 'custom';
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
  lettersInput.addEventListener('input', () => updatePriceDisplay(series));

  syncLettersVisibility();

  document.getElementById('orderForm').addEventListener('submit', function (e) {
    let valid = true;

    const layersField = document.getElementById('group-layers');
    const layersVal = parseInt(document.getElementById('layers').value, 10);
    if (!layersVal || layersVal < 3) {
      layersField.classList.add('has-error');
      valid = false;
    } else {
      layersField.classList.remove('has-error');
    }

    const beadsField = document.getElementById('group-beads');
    const beadsVal = document.getElementById('beads').value;
    if (!beadsVal) {
      beadsField.classList.add('has-error');
      valid = false;
    } else {
      beadsField.classList.remove('has-error');
    }

    if (isCustom) {
      const themeField = document.getElementById('theme-field');
      if (!document.getElementById('theme').value.trim()) {
        themeField.classList.add('has-error');
        valid = false;
      } else {
        themeField.classList.remove('has-error');
      }
    }

    const wantsLetters = document.querySelector('input[name="letterChoice"]:checked').value === 'yes';
    if (wantsLetters && !lettersInput.value.trim()) {
      lettersField.classList.add('has-error');
      valid = false;
    } else {
      lettersField.classList.remove('has-error');
    }

    // Only stop the submit if something's invalid. If it's valid, this
    // really POSTs to process_order.php (your PHP handler) once it exists —
    // until then it'll just 404, which is expected.
    if (!valid) {
      e.preventDefault();
    }
  });
});
