<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';
    $desc = trim($_POST['description'] ?? '');
    try {
        if ($action === 'delete') {
            $st = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE category_id = ? AND user_id = ?');
            $st->execute([$id, $uid]);
            $n = (int)$st->fetchColumn();
            if ($n > 0) {
                flash('error', "Kategori dipakai oleh $n transaksi dan tidak dapat dihapus. Ubah dulu kategori transaksinya.");
            } else {
                $st = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
                $st->execute([$id, $uid]);
                flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Kategori dihapus.' : 'Kategori tidak ditemukan.');
            }
        } elseif (in_array($action, ['add', 'edit'], true)) {
            if ($name === '' || mb_strlen($name) > 80) flash('error', 'Nama kategori wajib diisi (maks. 80 karakter).');
            elseif (mb_strlen($desc) > 255) flash('error', 'Deskripsi maksimal 255 karakter.');
            elseif ($action === 'add') {
                if (!in_array($type, ['income', 'expense'], true)) { flash('error', 'Jenis kategori tidak valid.'); }
                else {
                    $pdo->prepare('INSERT INTO categories (user_id, name, type, description) VALUES (?,?,?,?)')->execute([$uid, $name, $type, $desc ?: null]);
                    flash('success', 'Kategori ditambahkan.');
                }
            } else {
                // Jenis kategori tidak diubah agar transaksi lama tetap konsisten.
                $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ? AND user_id = ?')->execute([$name, $desc ?: null, $id, $uid]);
                flash('success', 'Kategori diperbarui.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23000' ? 'Nama kategori sudah ada pada jenis yang sama.' : 'Terjadi kesalahan database.');
    }
    redirect('categories/');
}

$st = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM transactions t WHERE t.category_id = c.id) used
                       FROM categories c WHERE c.user_id = ? ORDER BY c.name");
$st->execute([$uid]);
$groups = ['income' => [], 'expense' => []];
foreach ($st->fetchAll() as $c) $groups[$c['type']][] = $c;
$titles = ['income' => 'Income Categories', 'expense' => 'Expense Categories'];

$pageTitle = 'Categories'; $active = 'categories'; $scripts = ['transactions.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Categories</h1><p class="muted">Kategori yang sudah dipakai transaksi tidak dapat dihapus agar riwayat tetap aman.</p></div>
  <button class="btn btn-primary" data-open="catModal" data-cat-add><i data-lucide="plus"></i>Tambah Kategori</button>
</div>

<div class="grid-2 grid-eq">
<?php foreach ($groups as $type => $list): ?>
  <div class="card">
    <div class="card-head"><h3><?= $titles[$type] ?></h3><span class="muted small"><?= count($list) ?> kategori</span></div>
    <?php if (!$list): ?><div class="empty">Belum ada kategori.</div><?php endif; ?>
    <ul class="cat-list">
      <?php foreach ($list as $c): ?>
        <li>
          <span class="tx-ico <?= $type ?>"><i data-lucide="<?= $type === 'income' ? 'arrow-down-left' : 'arrow-up-right' ?>"></i></span>
          <div class="tx-info"><strong><?= e($c['name']) ?></strong><small><?= $c['description'] ? e($c['description']) . ' · ' : '' ?><?= (int)$c['used'] ?> transaksi</small></div>
          <button class="icon-btn" title="Edit" data-edit-cat data-id="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-type="<?= $type ?>" data-description="<?= e($c['description']) ?>"><i data-lucide="pencil"></i></button>
          <form method="post" onsubmit="return confirm('Hapus kategori <?= e($c['name']) ?>?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button class="icon-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endforeach; ?>
</div>

<div class="modal" id="catModal" hidden>
  <form class="modal-box modal-sm" method="post">
    <div class="modal-head"><h3 id="catTitle">Tambah Kategori</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="catAction" value="add">
    <input type="hidden" name="id" id="catId">
    <label class="field" id="catTypeWrap"><span>Jenis</span>
      <select name="type" id="catType"><option value="expense">Expense</option><option value="income">Income</option></select></label>
    <label class="field"><span>Nama</span><input type="text" name="name" id="catName" maxlength="80" required></label>
    <label class="field"><span>Deskripsi <small class="muted">(opsional)</small></span><input type="text" name="description" id="catDesc" maxlength="255"></label>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
