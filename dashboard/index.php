<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];
$m = (int)date('n'); $y = (int)date('Y');

$st = $pdo->prepare("SELECT type, COALESCE(SUM(amount),0) total FROM transactions WHERE user_id=? GROUP BY type");
$st->execute([$uid]);
$tot = ['income' => 0, 'expense' => 0];
foreach ($st->fetchAll() as $r) $tot[$r['type']] = (float)$r['total'];
$balance = $tot['income'] - $tot['expense'];

$budgets = budget_rows($pdo, $uid, $m, $y);
$budgetTotal = array_sum(array_column($budgets, 'amount'));
$budgetSpent = array_sum(array_column($budgets, 'spent'));
$budgetPct = $budgetTotal > 0 ? $budgetSpent / $budgetTotal * 100 : 0;

$st = $pdo->prepare("SELECT t.*, c.name cat FROM transactions t JOIN categories c ON c.id=t.category_id
                      WHERE t.user_id=? ORDER BY t.transaction_date DESC, t.id DESC LIMIT 5");
$st->execute([$uid]);
$recent = $st->fetchAll();

$h = (int)date('G');
$greet = $h < 11 ? 'Good Morning' : ($h < 15 ? 'Good Afternoon' : ($h < 19 ? 'Good Evening' : 'Good Night'));
$firstName = explode(' ', trim($user['name']))[0];

$pageTitle = 'Dashboard'; $active = 'dashboard'; $useCharts = true; $scripts = ['charts.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $greet ?>, <?= e($firstName) ?></h1>
    <p class="muted">Here's your financial overview. · <?= tgl(date('Y-m-d')) ?></p>
  </div>
  <!-- <a class="btn btn-primary" href="<?= url('transactions/?add=1') ?>"><i data-lucide="plus"></i>Add Transaction</a> -->
</div>

<section class="stats">
  <div class="stat">
    <span class="stat-label"><i data-lucide="landmark"></i>Total Balance</span>
    <strong class="stat-value"><?= rupiah($balance) ?></strong>
    <small class="muted">Pemasukan − pengeluaran</small>
  </div>
  <div class="stat">
    <span class="stat-label"><i data-lucide="arrow-down-left"></i>Total Income</span>
    <strong class="stat-value amt-inc"><?= rupiah($tot['income']) ?></strong>
    <small class="trend inc"><i data-lucide="trending-up"></i>Semua pemasukan</small>
  </div>
  <div class="stat">
    <span class="stat-label"><i data-lucide="arrow-up-right"></i>Total Expenses</span>
    <strong class="stat-value amt-exp"><?= rupiah($tot['expense']) ?></strong>
    <small class="trend exp"><i data-lucide="trending-down"></i>Semua pengeluaran</small>
  </div>
  <div class="stat">
    <span class="stat-label"><i data-lucide="wallet"></i>Monthly Budget</span>
    <strong class="stat-value"><?= rupiah($budgetTotal) ?></strong>
    <?php if ($budgetTotal > 0): ?>
      <div class="progress s-<?= budget_status($budgetPct) ?>"><span style="width:<?= min(100, round($budgetPct)) ?>%"></span></div>
      <small class="muted"><?= round($budgetPct) ?>% terpakai bulan ini</small>
    <?php else: ?>
      <small class="muted">Belum ada anggaran bulan ini · <a href="<?= url('budgets/') ?>">Atur</a></small>
    <?php endif; ?>
  </div>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-head">
      <h3>Income vs Expenses</h3>
      <div class="seg" id="flowRange">
        <button data-range="7d">7 Days</button>
        <button data-range="month" class="on">This Month</button>
        <button data-range="last">Last Month</button>
      </div>
    </div>
    <div class="chart-box"><canvas id="flowChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Spending by Category</h3><span class="muted small"><?= BULAN[$m] . ' ' . $y ?></span></div>
    <div class="donut-box"><canvas id="donutChart"></canvas></div>
    <ul class="legend" id="donutLegend"></ul>
  </div>
</section>

<section class="grid-2 grid-2b">
  <div class="card">
    <div class="card-head"><h3>Budget Overview</h3><a class="link" href="<?= url('budgets/') ?>">Kelola</a></div>
    <?php if (!$budgets): ?>
      <div class="empty">Belum ada anggaran untuk <?= BULAN[$m] ?>. <a href="<?= url('budgets/') ?>">Buat anggaran</a></div>
    <?php endif; ?>
    <?php foreach ($budgets as $b): ?>
      <div class="budget-row">
        <div class="budget-top">
          <strong><?= e($b['name']) ?></strong>
          <span class="badge b-<?= $b['status'] ?>"><?= budget_label($b['status']) ?></span>
        </div>
        <div class="progress s-<?= $b['status'] ?>"><span style="width:<?= min(100, round($b['pct'])) ?>%"></span></div>
        <div class="budget-meta">
          <span><?= rupiah($b['spent']) ?> / <?= rupiah($b['amount']) ?></span>
          <span><?= round($b['pct']) ?>% · <?= $b['left'] >= 0 ? 'Sisa ' . rupiah($b['left']) : 'Lebih ' . rupiah(-$b['left']) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-head"><h3>Recent Transactions</h3><a class="link" href="<?= url('transactions/') ?>">View All</a></div>
    <?php if (!$recent): ?>
      <div class="empty">Belum ada transaksi. <a href="<?= url('transactions/?add=1') ?>">Tambah sekarang</a></div>
    <?php endif; ?>
    <ul class="tx-list">
      <?php foreach ($recent as $t): ?>
        <li>
          <span class="tx-ico <?= $t['type'] ?>"><i data-lucide="<?= $t['type'] === 'income' ? 'arrow-down-left' : 'arrow-up-right' ?>"></i></span>
          <div class="tx-info"><strong><?= e($t['title']) ?></strong><small><?= e($t['cat']) ?> · <?= tgl($t['transaction_date']) ?></small></div>
          <div class="tx-amt <?= $t['type'] === 'income' ? 'amt-inc' : 'amt-exp' ?>">
            <?= $t['type'] === 'income' ? '+' : '−' ?><?= rupiah($t['amount']) ?>
            <small><?= $t['type'] === 'income' ? 'Income' : 'Expense' ?></small>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
