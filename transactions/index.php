<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['category'] ?? 0);
$type = in_array($_GET['type'] ?? '', ['income', 'expense'], true) ? $_GET['type'] : '';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : '';
$sort = ($_GET['sort'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 10;

$where = ['t.user_id = ?']; $p = [$uid];
if ($q !== '') { $where[] = '(t.title LIKE ? OR t.description LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
if ($cat) { $where[] = 't.category_id = ?'; $p[] = $cat; }
if ($type) { $where[] = 't.type = ?'; $p[] = $type; }
if ($from) { $where[] = 't.transaction_date >= ?'; $p[] = $from; }
if ($to) { $where[] = 't.transaction_date <= ?'; $p[] = $to; }
$w = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM transactions t WHERE $w");
$st->execute($p);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$st = $pdo->prepare("SELECT t.*, c.name cat FROM transactions t JOIN categories c ON c.id = t.category_id
                      WHERE $w ORDER BY t.transaction_date $sort, t.id $sort LIMIT $per OFFSET $offset");
$st->execute($p);
$rows = $st->fetchAll();

$cats = $pdo->prepare('SELECT id, name, type FROM categories WHERE user_id = ? ORDER BY type DESC, name');
$cats->execute([$uid]);
$cats = $cats->fetchAll();

$qs = fn(array $over) => http_build_query(array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== null));

$pageTitle = 'Transactions'; $active = 'transactions'; $scripts = ['transactions.js', 'export.js'];
require_once __DIR__ . '/../includes/export.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Transactions</h1><p class="muted"><?= $total ?> transaksi ditemukan</p></div>
  <div class="head-actions">
    <button class="btn btn-ghost" type="button" data-open="exportModal" id="exportBtn"><i data-lucide="download"></i>Export</button>
    <button class="btn btn-primary" data-open="txModal" id="addTxBtn"><i data-lucide="plus"></i>Add Transaction</button>
  </div>
</div>

<form class="filters card" method="get">
  <label class="search"><i data-lucide="search"></i><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari transaksi..."></label>
  <select name="type">
    <option value="">Semua jenis</option>
    <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>Income</option>
    <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Expense</option>
  </select>
  <select name="category">
    <option value="0">Semua kategori</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= $c['type'] === 'income' ? 'In' : 'Out' ?>)</option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="from" value="<?= e($from) ?>" title="Dari tanggal">
  <input type="date" name="to" value="<?= e($to) ?>" title="Sampai tanggal">
  <select name="sort">
    <option value="desc" <?= $sort === 'DESC' ? 'selected' : '' ?>>Terbaru dulu</option>
    <option value="asc" <?= $sort === 'ASC' ? 'selected' : '' ?>>Terlama dulu</option>
  </select>
  <button class="btn btn-ghost" type="submit">Terapkan</button>
  <?php if ($q || $cat || $type || $from || $to): ?><a class="btn btn-ghost" href="<?= url('transactions/') ?>">Reset</a><?php endif; ?>
</form>

<div class="card table-card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead><tr><th>No.</th><th>Transaction</th><th>Category</th><th>Date</th><th>Type</th><th class="r">Amount</th><th class="r">Action</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="empty">Tidak ada transaksi.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $i => $t): ?>
        <tr>
          <td data-label="No."><?= $offset + $i + 1 ?></td>
          <td data-label="Transaction"><strong><?= e($t['title']) ?></strong><?php if ($t['description']): ?><small class="muted block"><?= e(mb_strimwidth($t['description'], 0, 60, '…')) ?></small><?php endif; ?></td>
          <td data-label="Category"><?= e($t['cat']) ?></td>
          <td data-label="Date"><?= tgl($t['transaction_date']) ?></td>
          <td data-label="Type"><span class="badge b-<?= $t['type'] ?>"><?= $t['type'] === 'income' ? 'Income' : 'Expense' ?></span></td>
          <td data-label="Amount" class="r <?= $t['type'] === 'income' ? 'amt-inc' : 'amt-exp' ?>"><?= $t['type'] === 'income' ? '+' : '−' ?><?= rupiah($t['amount']) ?></td>
          <td data-label="Action" class="r actions">
            <button class="icon-btn" title="Edit" data-edit
              data-id="<?= $t['id'] ?>" data-type="<?= $t['type'] ?>" data-title="<?= e($t['title']) ?>"
              data-amount="<?= (float)$t['amount'] ?>" data-date="<?= $t['transaction_date'] ?>"
              data-category="<?= $t['category_id'] ?>" data-description="<?= e($t['description']) ?>"><i data-lucide="pencil"></i></button>
            <button class="icon-btn danger" title="Hapus" data-delete data-id="<?= $t['id'] ?>" data-title="<?= e($t['title']) ?>"><i data-lucide="trash-2"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="pager">
    <a class="btn btn-ghost <?= $page <= 1 ? 'disabled' : '' ?>" href="?<?= $qs(['page' => $page - 1]) ?>">‹ Prev</a>
    <span>Halaman <?= $page ?> dari <?= $pages ?></span>
    <a class="btn btn-ghost <?= $page >= $pages ? 'disabled' : '' ?>" href="?<?= $qs(['page' => $page + 1]) ?>">Next ›</a>
  </nav>
  <?php endif; ?>
</div>

<!-- Modal export (mengikuti filter yang sedang aktif) -->
<?= export_modal('exportModal', 'transactions/export.php',
    ['q' => $q, 'category' => $cat, 'type' => $type, 'from' => $from, 'to' => $to, 'sort' => strtolower($sort)],
    $total . ' transaksi ' . (($q || $cat || $type || $from || $to) ? 'sesuai filter saat ini' : '(semua data)') . ' akan diekspor, bukan hanya halaman ini.',
    $total > 0) ?>

<!-- Modal tambah / edit -->
<div class="modal" id="txModal" hidden>
  <form class="modal-box" method="post" action="<?= url('transactions/create.php') ?>" id="txForm">
    <div class="modal-head"><h3 id="txModalTitle">Add Transaction</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="txId">
    <div class="seg seg-radio">
      <label><input type="radio" name="type" value="expense" checked><span>Expense</span></label>
      <label><input type="radio" name="type" value="income"><span>Income</span></label>
    </div>
    <label class="field"><span>Transaction Name</span><input type="text" name="title" id="txTitle" maxlength="150" required></label>
    <div class="row-2">
      <label class="field"><span>Amount (Rp)</span><input type="number" name="amount" id="txAmount" min="1" step="1" required></label>
      <label class="field"><span>Date</span><input type="date" name="transaction_date" id="txDate" required></label>
    </div>
    <label class="field"><span>Category</span>
      <select name="category_id" id="txCategory" required>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" data-type="<?= $c['type'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Description <small class="muted">(opsional)</small></span><textarea name="description" id="txDesc" rows="2" maxlength="1000"></textarea></label>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal" id="delModal" hidden>
  <form class="modal-box modal-sm" method="post" action="<?= url('transactions/delete.php') ?>">
    <div class="modal-head"><h3>Hapus transaksi?</h3></div>
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delId">
    <p class="muted">“<span id="delTitle"></span>” akan dihapus permanen dan tidak bisa dikembalikan.</p>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-danger" type="submit">Hapus</button></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
