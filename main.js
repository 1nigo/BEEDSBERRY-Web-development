document.addEventListener('DOMContentLoaded', function () {

  document.body.classList.add('is-ready');

  document.querySelectorAll('a[href]').forEach(function (link) {
    const url = link.getAttribute('href');
    const opensElsewhere =
      !url ||
      url.startsWith('#') ||
      url.startsWith('http') ||
      url.startsWith('mailto:') ||
      link.target === '_blank';

    if (opensElsewhere) return;

    link.addEventListener('click', function (e) {
      e.preventDefault();
      document.body.classList.add('fade-out');
      setTimeout(function () {
        window.location.href = url;
      }, 300);
    });
  });
});
