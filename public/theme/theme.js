(function () {
  function apply(t) {
    document.documentElement.setAttribute('data-theme', t);
    document.querySelectorAll('link[href*="flatpickr/dist/themes/dark"]').forEach(function (l) { l.disabled = t !== 'dark'; });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-cs-toggle]');
    if (!b) return;
    var t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('cs-theme', t); } catch (x) {}
    apply(t);
  });
  window.addEventListener('storage', function (e) { if (e.key === 'cs-theme' && e.newValue) apply(e.newValue); });
  document.addEventListener('DOMContentLoaded', function () { apply(document.documentElement.getAttribute('data-theme')); });
})();

// a double click sends a form once
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.method !== 'post' || form.target === '_blank') return;
    if (form.dataset.sent) return e.preventDefault();
    form.dataset.sent = '1';
    setTimeout(function () { delete form.dataset.sent; }, 8000);
});
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-sent]').forEach(function (form) { delete form.dataset.sent; });
});
