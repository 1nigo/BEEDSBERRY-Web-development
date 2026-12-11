document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('signupForm');
  if (!form) return;
  const password = form.elements['password'];
  const confirm = form.elements['confirmPassword'];

  function check() {
    const p = password.value;
    password.setCustomValidity(
      p && (p.length < 8 || !/[A-Za-z]/.test(p) || !/[0-9]/.test(p))
        ? 'Password must be at least 8 characters with at least one letter and one number.'
        : ''
    );
    confirm.setCustomValidity(confirm.value && confirm.value !== p ? 'Passwords do not match.' : '');
  }
  password.addEventListener('input', check);
  confirm.addEventListener('input', check);

  form.addEventListener('submit', function (e) {
    ['firstName', 'lastName', 'email'].forEach(function (n) { form.elements[n].value = form.elements[n].value.trim(); });
    check();
    if (!form.checkValidity()) {
      e.preventDefault();
      form.reportValidity();
    }
  });
});
