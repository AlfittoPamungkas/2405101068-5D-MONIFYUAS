// Export data: unduh lewat fetch agar bisa menampilkan notifikasi berhasil / gagal.
// Tanpa JS, tautan tetap berfungsi sebagai unduhan biasa.
(function () {
  function flash(type, msg) {
    var host = document.querySelector('.content');
    if (!host) return;
    host.querySelectorAll('.flash[data-export-flash]').forEach(function (n) { n.remove(); });
    var el = document.createElement('div');
    el.className = 'flash flash-' + type;
    el.setAttribute('role', 'alert');
    el.setAttribute('data-export-flash', '');
    el.textContent = msg;
    host.insertBefore(el, host.firstChild);
    setTimeout(function () {
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 400);
    }, type === 'error' ? 7000 : 4000);
  }

  function filenameFrom(res, fallback) {
    var cd = res.headers.get('Content-Disposition') || '';
    var m = /filename\*=UTF-8''([^;]+)/i.exec(cd) || /filename="?([^";]+)"?/i.exec(cd);
    return m ? decodeURIComponent(m[1]) : fallback;
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-export]');
    if (!a) return;
    if (a.classList.contains('disabled')) { e.preventDefault(); return; }
    if (!window.fetch || !window.URL || !window.Blob) return; // fallback: unduhan biasa
    e.preventDefault();
    if (a.classList.contains('is-loading')) return;

    var label = a.dataset.label || 'file';
    var modal = a.closest('.modal');
    a.classList.add('is-loading');

    fetch(a.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (res) {
        var type = res.headers.get('Content-Type') || '';
        if (!res.ok || type.indexOf('text/html') === 0) {
          return res.text().then(function (t) {
            var msg = res.ok ? 'Sesi berakhir. Silakan muat ulang halaman dan login kembali.' : (t || 'Terjadi kesalahan.');
            throw new Error(msg.length > 300 ? 'Terjadi kesalahan pada server.' : msg);
          });
        }
        return res.blob().then(function (blob) { return { blob: blob, name: filenameFrom(res, 'monify-export') }; });
      })
      .then(function (r) {
        var url = URL.createObjectURL(r.blob);
        var dl = document.createElement('a');
        dl.href = url;
        dl.download = r.name;
        document.body.appendChild(dl);
        dl.click();
        dl.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
        if (modal && window.closeModal) closeModal(modal);
        flash('success', 'Export ' + label + ' berhasil. File "' + r.name + '" sedang diunduh.');
      })
      .catch(function (err) {
        if (modal && window.closeModal) closeModal(modal);
        flash('error', 'Export ' + label + ' gagal. ' + (err && err.message ? err.message : 'Coba lagi.'));
      })
      .then(function () { a.classList.remove('is-loading'); });
  });
})();
