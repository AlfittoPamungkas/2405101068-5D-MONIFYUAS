<?php
// Export laporan keuangan bulanan (PDF / XLSX / CSV) untuk bulan & tahun yang dipilih di halaman Reports.
require_once __DIR__ . '/../includes/export.php';

$user = export_user();
$format = export_format();
$pdo = db();
$uid = (int)$user['id'];
$m = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$y = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));
[$from, $to] = month_range($m, $y);
$period = BULAN[$m] . ' ' . $y;

// Transaksi pada periode (urut kronologis)
$rows = tx_fetch($pdo, $uid, ['q' => '', 'category' => 0, 'type' => '', 'from' => $from, 'to' => $to, 'sort' => 'ASC']);
if (!$rows) export_fail(422, 'Belum ada transaksi pada ' . $period . ', sehingga tidak ada yang bisa diekspor.');
$tot = tx_totals($rows);

// Pengeluaran per kategori
$st = $pdo->prepare("SELECT c.name, SUM(t.amount) total FROM transactions t JOIN categories c ON c.id = t.category_id
                      WHERE t.user_id = ? AND t.type = 'expense' AND t.transaction_date BETWEEN ? AND ?
                      GROUP BY c.id, c.name ORDER BY total DESC");
$st->execute([$uid, $from, $to]);
$byCat = $st->fetchAll();
$expSum = array_sum(array_column($byCat, 'total'));
foreach ($byCat as &$c) { $c['total'] = (float)$c['total']; $c['pct'] = $expSum > 0 ? round($c['total'] / $expSum * 100, 1) : 0; }
unset($c);

$budgets = budget_rows($pdo, $uid, $m, $y);
$top = $byCat[0] ?? null;

/* ---------------- CSV ---------------- */
if ($format === 'csv') {
    $out = [['No', 'Tanggal', 'Nama Transaksi', 'Kategori', 'Jenis', 'Nominal (Rp)', 'Deskripsi']];
    foreach ($rows as $i => $t) {
        $out[] = [$i + 1, $t['transaction_date'], $t['title'], $t['cat'], tx_type_label($t['type']),
                  rtrim(rtrim(number_format((float)$t['amount'], 2, '.', ''), '0'), '.'), (string)$t['description']];
    }
    export_send(csv_build($out), export_filename(sprintf('laporan-%04d-%02d', $y, $m), 'csv'), 'text/csv; charset=utf-8');
}

/* ---------------- XLSX ---------------- */
if ($format === 'xlsx') {
    $X = new XlsxWriter();
    $H  = fn($v, $r = false) => ['v' => $v, 's' => $r ? XlsxWriter::S_HEADER_R : XlsxWriter::S_HEADER];
    $T  = fn($v) => ['v' => $v, 's' => XlsxWriter::S_TEXT];
    $M  = fn($v) => ['v' => (float)$v, 's' => XlsxWriter::S_MONEY];

    $sum = [
        [['v' => 'Laporan Keuangan ' . $period, 's' => XlsxWriter::S_TITLE]],
        [['v' => 'Diekspor ' . export_exported_at() . ' - ' . $user['name'], 's' => XlsxWriter::S_MUTED]],
        [],
        [$H('Ringkasan'), $H('', true)],
        [$T('Total Pemasukan'), $M($tot['income'])],
        [$T('Total Pengeluaran'), $M($tot['expense'])],
        [$T('Saldo Bersih'), $M($tot['net'])],
        [$T('Total Transaksi'), ['v' => $tot['count'], 's' => XlsxWriter::S_INT]],
        [$T('Pengeluaran Terbesar'), $T($top ? $top['name'] . ' (' . rupiah($top['total']) . ')' : '-')],
        [],
        [$H('Pengeluaran per Kategori'), $H('Total (Rp)', true), $H('Persentase', true)],
    ];
    foreach ($byCat as $c) $sum[] = [$T($c['name']), $M($c['total']), ['v' => (float)$c['pct'], 's' => XlsxWriter::S_PCT]];
    if (!$byCat) $sum[] = [$T('Tidak ada pengeluaran'), '', ''];

    $sum[] = [];
    $sum[] = [$H('Anggaran Bulanan'), $H('Limit (Rp)', true), $H('Terpakai (Rp)', true), $H('Sisa / Lebih (Rp)', true), $H('Penggunaan', true), $H('Status')];
    foreach ($budgets as $b) {
        $sum[] = [$T($b['name']), $M($b['amount']), $M($b['spent']), $M($b['left']), ['v' => round($b['pct'], 1), 's' => XlsxWriter::S_PCT], $T(budget_label($b['status']))];
    }
    if (!$budgets) $sum[] = [$T('Belum ada anggaran pada periode ini'), '', '', '', '', ''];
    $X->addSheet('Ringkasan', $sum, [32, 18, 18, 20, 14, 18]);

    $data = [[$H('No'), $H('Tanggal'), $H('Nama Transaksi'), $H('Kategori'), $H('Jenis'), $H('Nominal (Rp)', true), $H('Deskripsi')]];
    foreach ($rows as $i => $t) {
        $data[] = [['v' => $i + 1, 's' => XlsxWriter::S_INT], ['v' => $t['transaction_date'], 't' => 'd', 's' => XlsxWriter::S_DATE],
                   $t['title'], $t['cat'], tx_type_label($t['type']), $M($t['amount']), (string)$t['description']];
    }
    $X->addSheet('Transaksi', $data, [6, 15, 34, 20, 11, 18, 46], true, true);
    export_send($X->build(), export_filename(sprintf('laporan-%04d-%02d', $y, $m), 'xlsx'), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
}

/* ---------------- PDF ---------------- */
$R = new PdfReport('Laporan Keuangan ' . $period);
$R->header('Laporan Keuangan Bulanan', [
    ['Periode', $period],
    ['Pengguna', $user['name'] . ' (' . $user['email'] . ')'],
], export_exported_at());
$R->boxes([
    ['Total Pemasukan', rupiah($tot['income']), PdfReport::INC],
    ['Total Pengeluaran', rupiah($tot['expense']), PdfReport::EXP],
    ['Saldo Bersih', ($tot['net'] < 0 ? '-' : '') . rupiah(abs($tot['net']))],
    ['Total Transaksi', (string)$tot['count']],
]);
$R->paragraph(sprintf('Pada %s kamu memiliki %d transaksi. Pemasukan %s dan pengeluaran %s, sehingga saldo bersih %s%s.%s',
    $period, $tot['count'], rupiah($tot['income']), rupiah($tot['expense']),
    $tot['net'] < 0 ? 'minus ' : '', rupiah(abs($tot['net'])),
    $top ? ' Pengeluaran terbesar ada di kategori ' . $top['name'] . ' (' . rupiah($top['total']) . ').' : ''));

$R->heading('Pengeluaran per Kategori');
$tbl = [];
foreach ($byCat as $c) $tbl[] = [$c['name'], ['t' => rupiah($c['total']), 'b' => true], number_format($c['pct'], 1, ',', '.') . '%'];
$R->table([['Kategori', 255.28, 'L'], ['Total', 160, 'R'], ['Persentase', 100, 'R']], $tbl);

if ($budgets) {
    $R->heading('Anggaran Bulanan');
    $tbl = [];
    foreach ($budgets as $b) {
        $col = $b['status'] === 'exceeded' ? PdfReport::EXP : ($b['status'] === 'warning' ? [169, 116, 26] : PdfReport::INC);
        $tbl[] = [$b['name'], rupiah($b['amount']), rupiah($b['spent']),
                  ($b['left'] >= 0 ? 'Sisa ' : 'Lebih ') . rupiah(abs($b['left'])),
                  number_format($b['pct'], 1, ',', '.') . '%', ['t' => budget_label($b['status']), 'c' => $col, 'b' => true]];
    }
    $R->table([['Kategori', 100, 'L'], ['Limit', 85, 'R'], ['Terpakai', 85, 'R'], ['Sisa / Lebih', 100, 'R'], ['%', 50, 'R'], ['Status', 95.28, 'R']], $tbl);
}

$R->heading('Daftar Transaksi');
$tbl = [];
foreach ($rows as $i => $t) {
    $inc = $t['type'] === 'income';
    $tbl[] = [(string)($i + 1), tgl($t['transaction_date']),
              ['t' => $t['title'], 'b' => true, 'sub' => $t['description'] ? mb_strimwidth((string)$t['description'], 0, 140, '...') : ''],
              $t['cat'], tx_type_label($t['type']),
              ['t' => ($inc ? '+' : '-') . rupiah($t['amount']), 'c' => $inc ? PdfReport::INC : PdfReport::EXP, 'b' => true]];
}
$R->table([['No.', 28, 'L'], ['Tanggal', 98, 'L'], ['Transaksi', 149, 'L'], ['Kategori', 92, 'L'], ['Jenis', 50, 'L'], ['Nominal', 98.28, 'R']], $tbl);
export_send($R->output(), export_filename(sprintf('laporan-%04d-%02d', $y, $m), 'pdf'), 'application/pdf');
