<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];
$m = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$y = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));
[$from, $to] = month_range($m, $y);

$st = $pdo->prepare("SELECT type, COALESCE(SUM(amount),0) total, COUNT(*) n FROM transactions WHERE user_id=? AND transaction_date BETWEEN ? AND ? GROUP BY type");
$st->execute([$uid, $from, $to]);
$tot = ['income' => 0, 'expense' => 0]; $count = 0;
foreach ($st->fetchAll() as $r) { $tot[$r['type']] = (float)$r['total']; $count += (int)$r['n']; }
$net = $tot['income'] - $tot['expense'];

$st = $pdo->prepare("SELECT c.name, SUM(t.amount) total FROM transactions t JOIN categories c ON c.id=t.category_id
                      WHERE t.user_id=? AND t.type='expense' AND t.transaction_date BETWEEN ? AND ? GROUP BY c.id, c.name ORDER BY total DESC LIMIT 1");
$st->execute([$uid, $from, $to]);
$top = $st->fetch();

$summary = $count === 0
    ? 'Belum ada transaksi pada periode ini.'
    : sprintf('Pada %s %d kamu memiliki %d transaksi. Pemasukan %s dan pengeluaran %s, sehingga saldo bersih %s%s.%s',
        BULAN[$m], $y, $count, rupiah($tot['income']), rupiah($tot['expense']),
        $net < 0 ? 'minus ' : '', rupiah(abs($net)),
        $top ? ' Pengeluaran terbesar ada di kategori ' . $top['name'] . ' (' . rupiah($top['total']) . ').' : '');

$pageTitle = 'Reports'; $active = 'reports'; $useCharts = true; $scripts = ['charts.js', 'export.js'];
require_once __DIR__ . '/../includes/export.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Reports</h1><p class="muted">Laporan keuangan bulanan.</p></div>
  <button class="btn btn-ghost" type="button" data-open="exportModal" id="exportBtn"><i data-lucide="download"></i>Export</button>
</div>
<form class="filters card" method="get">
  <select name="month"><?php foreach (BULAN as $n => $nm): ?><option value="<?= $n ?>" <?= $n === $m ? 'selected' : '' ?>><?= $nm ?></option><?php endforeach; ?></select>
  <select name="year"><?php for ($i = (int)date('Y') + 1; $i >= (int)date('Y') - 4; $i--): ?><option <?= $i === $y ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
  <button class="btn btn-ghost" type="submit">Terapkan</button>
</form>

<section class="stats stats-5">
  <div class="stat"><span class="stat-label">Total Pemasukan</span><strong class="stat-value amt-inc"><?= rupiah($tot['income']) ?></strong></div>
  <div class="stat"><span class="stat-label">Total Pengeluaran</span><strong class="stat-value amt-exp"><?= rupiah($tot['expense']) ?></strong></div>
  <div class="stat"><span class="stat-label">Saldo Bersih</span><strong class="stat-value"><?= ($net < 0 ? '−' : '') . rupiah(abs($net)) ?></strong></div>
  <div class="stat"><span class="stat-label">Total Transaksi</span><strong class="stat-value"><?= $count ?></strong></div>
  <div class="stat"><span class="stat-label">Pengeluaran Terbesar</span><strong class="stat-value sm"><?= $top ? e($top['name']) : '—' ?></strong><small class="muted"><?= $top ? rupiah($top['total']) : '' ?></small></div>
</section>

<div class="card summary"><i data-lucide="file-text"></i><p><?= e($summary) ?></p></div>

<section class="grid-2">
  <div class="card"><div class="card-head"><h3>Income vs Expense</h3></div><div class="chart-box"><canvas id="repBar" data-month="<?= $m ?>" data-year="<?= $y ?>"></canvas></div></div>
  <div class="card"><div class="card-head"><h3>Expense Distribution</h3></div><div class="donut-box"><canvas id="repDonut"></canvas></div><ul class="legend" id="donutLegend"></ul></div>
</section>
<div class="card"><div class="card-head"><h3>Monthly Financial Trend <?= $y ?></h3></div><div class="chart-box tall"><canvas id="repTrend"></canvas></div></div>
<?= export_modal('exportModal', 'reports/export.php', ['month' => $m, 'year' => $y],
    'Laporan ' . BULAN[$m] . ' ' . $y . ': ringkasan, pengeluaran per kategori, anggaran, dan daftar transaksi.',
    $count > 0, 'Daftar transaksi bulan ini') ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
