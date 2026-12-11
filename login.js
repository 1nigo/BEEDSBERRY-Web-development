document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('loginForm');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    const email = form.elements['email'];
    const password = form.elements['password'];
    email.value = email.value.trim();
    if (!email.checkValidity() || !password.value) {
      e.preventDefault();
      form.reportValidity();
    }
  });
});
