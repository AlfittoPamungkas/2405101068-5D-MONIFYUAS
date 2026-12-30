// Modal transaksi, anggaran, dan kategori (tambah / edit dengan form terisi otomatis).
(function () {
  var base = document.body.dataset.base || '';
  var $ = function (id) { return document.getElementById(id); };

  /* ---------- Transaksi ---------- */
  var txForm = $('txForm');
  if (txForm) {
    var catSel = $('txCategory');
    var typeRadios = txForm.querySelectorAll('input[name=type]');
    var currentType = function () { return txForm.querySelector('input[name=type]:checked').value; };

    function filterCats(preferred) {
      var t = currentType(), first = null;
      Array.prototype.forEach.call(catSel.options, function (o) {
        var ok = o.dataset.type === t;
        o.hidden = !ok; o.disabled = !ok;
        if (ok && !first) first = o;
      });
      var want = preferred ? Array.prototype.find.call(catSel.options, function (o) { return o.value == preferred && !o.disabled; }) : null;
      if (want) catSel.value = want.value;
      else if (catSel.selectedOptions[0] && catSel.selectedOptions[0].disabled && first) catSel.value = first.value;
      else if (!catSel.value && first) catSel.value = first.value;
    }
    typeRadios.forEach(function (r) { r.addEventListener('change', function () { filterCats(); }); });

    function openAdd() {
      txForm.reset();
      txForm.action = base + '/transactions/create.php';
      $('txId').value = '';
      $('txModalTitle').textContent = 'Add Transaction';
      $('txDate').value = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      filterCats();
      openModal('txModal');
    }
    var addBtn = $('addTxBtn');
    if (addBtn) addBtn.addEventListener('click', function (e) { e.stopImmediatePropagation(); openAdd(); });
    if (new URLSearchParams(location.search).get('add') === '1') openAdd();

    document.addEventListener('click', function (e) {
      var ed = e.target.closest('[data-edit]');
      if (ed) {
        var d = ed.dataset;
        txForm.reset();
        txForm.action = base + '/transactions/edit.php';
        $('txId').value = d.id;
        $('txModalTitle').textContent = 'Edit Transaction';
        txForm.querySelector('input[name=type][value=' + d.type + ']').checked = true;
        $('txTitle').value = d.title; $('txAmount').value = d.amount; $('txDate').value = d.date; $('txDesc').value = d.description || '';
        filterCats(d.category);
        openModal('txModal');
      }
      var del = e.target.closest('[data-delete]');
      if (del) { $('delId').value = del.dataset.id; $('delTitle').textContent = del.dataset.title; openModal('delModal'); }
    });
  }

  /* ---------- Anggaran ---------- */
  var budForm = $('budForm');
  if (budForm) {
    var bc = $('budCategory');
    var addBud = $('addBudBtn');
    function markUsed(editing) {
      Array.prototype.forEach.call(bc.options, function (o) {
        var used = o.dataset.used === '1' && o.value != editing;
        o.disabled = used; o.textContent = o.textContent.replace(' (sudah ada)', '') + (used ? ' (sudah ada)' : '');
      });
    }
    if (addBud) addBud.addEventListener('click', function () {
      budForm.reset(); $('budAction').value = 'add'; $('budId').value = ''; $('budTitle').textContent = 'Tambah Anggaran';
      markUsed(null);
      var free = Array.prototype.find.call(bc.options, function (o) { return !o.disabled; });
      if (free) bc.value = free.value;
    });
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-edit-budget]');
      if (!b) return;
      budForm.reset(); $('budAction').value = 'edit'; $('budId').value = b.dataset.id; $('budTitle').textContent = 'Edit Anggaran';
      markUsed(b.dataset.category);
      bc.value = b.dataset.category; $('budAmount').value = b.dataset.amount;
      openModal('budModal');
    });
  }

  /* ---------- Kategori ---------- */
  var catModal = $('catModal');
  if (catModal) {
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-cat-add]')) {
        catModal.querySelector('form').reset();
        $('catAction').value = 'add'; $('catId').value = ''; $('catTitle').textContent = 'Tambah Kategori'; $('catTypeWrap').hidden = false;
      }
      var b = e.target.closest('[data-edit-cat]');
      if (b) {
        $('catAction').value = 'edit'; $('catId').value = b.dataset.id; $('catTitle').textContent = 'Edit Kategori';
        $('catName').value = b.dataset.name; $('catDesc').value = b.dataset.description || '';
        $('catType').value = b.dataset.type; $('catTypeWrap').hidden = true; // jenis tidak bisa diubah
        openModal('catModal');
      }
    });
  }
})();
