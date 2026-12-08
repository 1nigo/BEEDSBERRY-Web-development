document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('signupForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    let valid = true;

    ['firstName', 'lastName', 'email'].forEach(function (id) {
      const field = document.getElementById(id);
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

    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirmPassword');
    const passwordGroup = password.closest('.form-group');
    const confirmGroup = confirmPassword.closest('.form-group');

    if (password.value.length < 8 || !/[A-Za-z]/.test(password.value) || !/[0-9]/.test(password.value)) {
      passwordGroup.classList.add('has-error');
      valid = false;
    } else {
      passwordGroup.classList.remove('has-error');
    }

    if (confirmPassword.value !== password.value || !confirmPassword.value) {
      confirmGroup.classList.add('has-error');
      valid = false;
    } else {
      confirmGroup.classList.remove('has-error');
    }

    if (!valid) {
      e.preventDefault();
    }
  });
});
