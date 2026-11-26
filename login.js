document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('loginForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    let valid = true;

    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const emailGroup = email.closest('.form-group');
    const passwordGroup = password.closest('.form-group');

    const isBadEmail =
      !email.value.trim() ||
      !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());

    if (isBadEmail) {
      emailGroup.classList.add('has-error');
      valid = false;
    } else {
      emailGroup.classList.remove('has-error');
    }

    if (!password.value) {
      passwordGroup.classList.add('has-error');
      valid = false;
    } else {
      passwordGroup.classList.remove('has-error');
    }

  
    if (!valid) {
      e.preventDefault();
    }
  });
});
