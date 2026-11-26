document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('contactForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    let valid = true;
    const fields = ['firstName', 'lastName', 'email', 'concern', 'message'];

    fields.forEach(function (id) {
      const field = document.getElementById(id);
      if (!field) return;

      const group = field.closest('.form-group');
      const isEmpty = !field.value.trim();
      const isBadEmail =
        id === 'email' &&
        field.value.trim() &&
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value.trim());

      if (isEmpty || isBadEmail) {
        group.classList.add('has-error');
        valid = false;
      } else {
        group.classList.remove('has-error');
      }
    });

    if (!valid) {
      e.preventDefault();
    }
  });
});
