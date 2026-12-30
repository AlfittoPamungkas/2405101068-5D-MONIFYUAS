<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];

$m = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$y = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));
$back = "budgets/?month=$m&year=$y";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $pm = (int)($_POST['month'] ?? $m); $py = (int)($_POST['year'] ?? $y);
    $back = "budgets/?month=$pm&year=$py";
    $amount = $_POST['amount'] ?? '';

    try {
        if ($action === 'delete') {
            $st = $pdo->prepare('DELETE FROM budgets WHERE id = ? AND user_id = ?');
            $st->execute([(int)($_POST['id'] ?? 0), $uid]);
            flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Anggaran dihapus.' : 'Anggaran tidak ditemukan.');
        } elseif (in_array($action, ['add', 'edit'], true)) {
            $cid = (int)($_POST['category_id'] ?? 0);
            $chk = $pdo->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ? AND type = 'expense'");
            $chk->execute([$cid, $uid]);
            if (!is_numeric($amount) || (float)$amount <= 0) flash('error', 'Limit anggaran harus lebih dari 0.');
            elseif ($pm < 1 || $pm > 12 || $py < 2000 || $py > 2100) flash('error', 'Periode tidak valid.');
            elseif (!$chk->fetch()) flash('error', 'Kategori pengeluaran tidak ditemukan.');
            elseif ($action === 'add') {
                $pdo->prepare('INSERT INTO budgets (user_id, category_id, month, year, amount) VALUES (?,?,?,?,?)')
                    ->execute([$uid, $cid, $pm, $py, round((float)$amount, 2)]);
                flash('success', 'Anggaran ditambahkan.');
            } else {
                $pdo->prepare('UPDATE budgets SET category_id=?, amount=? WHERE id=? AND user_id=?')
                    ->execute([$cid, round((float)$amount, 2), (int)($_POST['id'] ?? 0), $uid]);
                flash('success', 'Anggaran diperbarui.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23000' ? 'Kategori ini sudah punya anggaran di periode tersebut.' : 'Terjadi kesalahan database.');
    }
    redirect($back);
}

$rows = budget_rows($pdo, $uid, $m, $y);
$totalLimit = array_sum(array_column($rows, 'amount'));
$totalSpent = array_sum(array_column($rows, 'spent'));

$cats = $pdo->prepare("SELECT id, name FROM categories WHERE user_id = ? AND type = 'expense' ORDER BY name");
$cats->execute([$uid]);
$cats = $cats->fetchAll();
$used = array_column($rows, 'category_id');

$pageTitle = 'Monthly Budget'; $active = 'budgets'; $scripts = ['transactions.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Monthly Budget</h1><p class="muted">Batasi pengeluaran per kategori setiap bulan.</p></div>
  <button class="btn btn-primary" data-open="budModal" id="addBudBtn"><i data-lucide="plus"></i>Tambah Anggaran</button>
</div>

<form class="filters card" method="get">
  <select name="month"><?php foreach (BULAN as $n => $nm): ?><option value="<?= $n ?>" <?= $n === $m ? 'selected' : '' ?>><?= $nm ?></option><?php endforeach; ?></select>
  <select name="year"><?php for ($i = (int)date('Y') + 1; $i >= (int)date('Y') - 4; $i--): ?><option <?= $i === $y ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
  <button class="btn btn-ghost" type="submit">Tampilkan</button>
  <span class="muted filters-note">Total limit <strong><?= rupiah($totalLimit) ?></strong> · terpakai <strong><?= rupiah($totalSpent) ?></strong></span>
</form>

<?php if (!$rows): ?>
  <div class="card empty">Belum ada anggaran untuk <?= BULAN[$m] . ' ' . $y ?>.</div>
<?php endif; ?>

<div class="budget-grid">
<?php foreach ($rows as $b): ?>
  <div class="card budget-card">
    <div class="budget-top">
      <strong><?= e($b['name']) ?></strong>
      <span class="badge b-<?= $b['status'] ?>"><?= budget_label($b['status']) ?></span>
    </div>
    <div class="budget-big"><?= rupiah($b['spent']) ?> <small class="muted">/ <?= rupiah($b['amount']) ?></small></div>
    <div class="progress s-<?= $b['status'] ?>"><span style="width:<?= min(100, round($b['pct'])) ?>%"></span></div>
    <div class="budget-meta"><span><?= round($b['pct'], 1) ?>% terpakai</span><span><?= $b['left'] >= 0 ? 'Sisa ' . rupiah($b['left']) : 'Lebih ' . rupiah(-$b['left']) ?></span></div>
    <?php if ($b['status'] === 'warning'): ?><p class="note n-warning"><i data-lucide="triangle-alert"></i>Penggunaan sudah mencapai 80% — hati-hati.</p>
    <?php elseif ($b['status'] === 'exceeded'): ?><p class="note n-exceeded"><i data-lucide="octagon-alert"></i>Anggaran terlampaui.</p><?php endif; ?>
    <div class="card-actions">
      <button class="icon-btn" title="Edit" data-edit-budget data-id="<?= $b['id'] ?>" data-category="<?= $b['category_id'] ?>" data-amount="<?= (float)$b['amount'] ?>"><i data-lucide="pencil"></i></button>
      <form method="post" onsubmit="return confirm('Hapus anggaran <?= e($b['name']) ?>?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $b['id'] ?>">
        <input type="hidden" name="month" value="<?= $m ?>"><input type="hidden" name="year" value="<?= $y ?>">
        <button class="icon-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="modal" id="budModal" hidden>
  <form class="modal-box modal-sm" method="post" id="budForm">
    <div class="modal-head"><h3 id="budTitle">Tambah Anggaran</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="budAction" value="add">
    <input type="hidden" name="id" id="budId">
    <input type="hidden" name="month" value="<?= $m ?>"><input type="hidden" name="year" value="<?= $y ?>">
    <p class="muted small">Periode: <strong><?= BULAN[$m] . ' ' . $y ?></strong></p>
    <label class="field"><span>Kategori</span>
      <select name="category_id" id="budCategory" required>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" data-used="<?= in_array($c['id'], $used) ? 1 : 0 ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Limit anggaran (Rp)</span><input type="number" name="amount" id="budAmount" min="1" step="1" required></label>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
