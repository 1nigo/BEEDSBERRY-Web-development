(() => {
  'use strict';
  const search = document.getElementById('adminProductSearch');
  const filter = document.getElementById('adminSeriesFilter');
  const rows = [...document.querySelectorAll('#adminProductsBody tr')];
  const apply = () => {
    const q = (search?.value || '').trim().toLowerCase();
    const series = filter?.value || '';
    rows.forEach(row => { row.hidden = !(row.dataset.name.includes(q) && (!series || row.dataset.series === series)); });
  };
  search?.addEventListener('input', apply);
  filter?.addEventListener('change', apply);
  document.getElementById('addProductButton')?.addEventListener('click', () => document.getElementById('productName')?.focus());

  const form = document.getElementById('adminProductForm');
  form?.addEventListener('submit', event => {
    const name = document.getElementById('productName');
    const series = document.getElementById('productSeries');
    const price = document.getElementById('productPrice');
    const image = document.getElementById('productImage');
    let valid = true;
    name.setCustomValidity(name.value.trim() && name.value.trim().length <= 150 ? '' : 'Enter a product name (maximum 150 characters).');
    series.setCustomValidity(['Pink', 'Purple', 'Blue', 'Custom'].includes(series.value) ? '' : 'Choose a valid product series.');
    price.setCustomValidity(price.value !== '' && Number.isFinite(Number(price.value)) && Number(price.value) >= 0 ? '' : 'Enter a valid non-negative price.');
    if (image.files.length) {
      const file = image.files[0];
      const allowed = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);
      image.setCustomValidity(allowed && file.size <= 5 * 1024 * 1024 ? '' : 'Choose a JPG, PNG, or WebP image up to 5 MB.');
    } else image.setCustomValidity('');
    [name, series, price, image].forEach(field => { if (!field.checkValidity()) valid = false; });
    if (!valid) { event.preventDefault(); form.reportValidity(); }
  });
})();
