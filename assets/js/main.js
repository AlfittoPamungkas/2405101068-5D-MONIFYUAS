// Interaksi umum: ikon, drawer sidebar, modal, flash, preview tema.
(function () {
  if (window.lucide) lucide.createIcons();

  document.querySelectorAll('[data-toggle-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
  });

  window.openModal = function (id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.hidden = false;
    document.body.classList.add('modal-open');
    var f = m.querySelector('input:not([type=hidden]):not([type=radio]), select, textarea');
    if (f) setTimeout(function () { f.focus(); }, 40);
  };
  window.closeModal = function (m) {
    if (!m) return;
    m.hidden = true;
    if (!document.querySelector('.modal:not([hidden])')) document.body.classList.remove('modal-open');
  };

  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) openModal(o.dataset.open);
    if (e.target.closest('[data-close]') || (e.target.classList && e.target.classList.contains('modal'))) {
      closeModal(e.target.closest('.modal'));
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal:not([hidden])').forEach(closeModal);
  });

  var fl = document.querySelector('.content > .flash-success');
  if (fl) setTimeout(function () { fl.style.opacity = '0'; setTimeout(function () { fl.remove(); }, 400); }, 4000);

  document.querySelectorAll('input[name=theme]').forEach(function (r) {
    r.addEventListener('change', function () { document.documentElement.dataset.theme = r.value; });
  });
})();
