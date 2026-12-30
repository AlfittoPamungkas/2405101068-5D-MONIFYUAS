<?php
// Export daftar transaksi (PDF / XLSX / CSV) sesuai filter yang sedang aktif di halaman Transactions.
require_once __DIR__ . '/../includes/export.php';

$user = export_user();
$format = export_format();
$pdo = db();
$uid = (int)$user['id'];

$f = tx_filters($_GET);
$rows = tx_fetch($pdo, $uid, $f);
if (!$rows) export_fail(422, 'Tidak ada transaksi untuk diekspor.');
$tot = tx_totals($rows);

/* ---------------- CSV ---------------- */
if ($format === 'csv') {
    $out = [['No', 'Tanggal', 'Nama Transaksi', 'Kategori', 'Jenis', 'Nominal (Rp)', 'Deskripsi']];
    foreach ($rows as $i => $t) {
        $out[] = [$i + 1, $t['transaction_date'], $t['title'], $t['cat'], tx_type_label($t['type']),
                  rtrim(rtrim(number_format((float)$t['amount'], 2, '.', ''), '0'), '.'), (string)$t['description']];
    }
    export_send(csv_build($out), export_filename('transaksi', 'csv'), 'text/csv; charset=utf-8');
}

/* ---------------- XLSX ---------------- */
if ($format === 'xlsx') {
    $X = new XlsxWriter();
    $hdr = fn($v, $r = false) => ['v' => $v, 's' => $r ? XlsxWriter::S_HEADER_R : XlsxWriter::S_HEADER];
    $data = [[$hdr('No'), $hdr('Tanggal'), $hdr('Nama Transaksi'), $hdr('Kategori'), $hdr('Jenis'), $hdr('Nominal (Rp)', true), $hdr('Deskripsi')]];
    foreach ($rows as $i => $t) {
        $data[] = [
            ['v' => $i + 1, 's' => XlsxWriter::S_INT],
            ['v' => $t['transaction_date'], 't' => 'd', 's' => XlsxWriter::S_DATE],
            $t['title'], $t['cat'], tx_type_label($t['type']),
            ['v' => (float)$t['amount'], 's' => XlsxWriter::S_MONEY],
            (string)$t['description'],
        ];
    }
    $X->addSheet('Transaksi', $data, [6, 15, 34, 20, 11, 18, 46], true, true);

    $L = fn($v) => ['v' => $v, 's' => XlsxWriter::S_SUBHEAD];
    $sum = [
        [['v' => 'Laporan Transaksi MONIFY', 's' => XlsxWriter::S_TITLE]],
        [['v' => 'Diekspor ' . export_exported_at(), 's' => XlsxWriter::S_MUTED]],
        [['v' => 'Pengguna: ' . $user['name'] . ' (' . $user['email'] . ')', 's' => XlsxWriter::S_MUTED]],
        [],
        [$L('Ringkasan'), $L('')],
        [['v' => 'Total Pemasukan', 's' => XlsxWriter::S_TEXT], ['v' => $tot['income'], 's' => XlsxWriter::S_MONEY]],
        [['v' => 'Total Pengeluaran', 's' => XlsxWriter::S_TEXT], ['v' => $tot['expense'], 's' => XlsxWriter::S_MONEY]],
        [['v' => 'Saldo Bersih', 's' => XlsxWriter::S_TEXT], ['v' => $tot['net'], 's' => XlsxWriter::S_MONEY]],
        [['v' => 'Jumlah Transaksi', 's' => XlsxWriter::S_TEXT], ['v' => $tot['count'], 's' => XlsxWriter::S_INT]],
        [],
        [$L('Filter yang diterapkan'), $L('')],
    ];
    foreach (tx_filter_lines($pdo, $uid, $f) as $line) $sum[] = [['v' => $line, 's' => XlsxWriter::S_TEXT], ''];
    $X->addSheet('Ringkasan', $sum, [30, 22]);
    export_send($X->build(), export_filename('transaksi', 'xlsx'), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
}

/* ---------------- PDF ---------------- */
$R = new PdfReport('Laporan Transaksi');
$R->header('Laporan Transaksi', [
    ['Pengguna', $user['name'] . ' (' . $user['email'] . ')'],
    ['Filter', implode('  |  ', tx_filter_lines($pdo, $uid, $f))],
], export_exported_at());
$R->boxes([
    ['Total Pemasukan', rupiah($tot['income']), PdfReport::INC],
    ['Total Pengeluaran', rupiah($tot['expense']), PdfReport::EXP],
    ['Saldo Bersih', ($tot['net'] < 0 ? '-' : '') . rupiah(abs($tot['net']))],
    ['Jumlah Transaksi', (string)$tot['count']],
]);
$cols = [['No.', 28, 'L'], ['Tanggal', 98, 'L'], ['Transaksi', 149, 'L'], ['Kategori', 92, 'L'], ['Jenis', 50, 'L'], ['Nominal', 98.28, 'R']];
$tbl = [];
foreach ($rows as $i => $t) {
    $inc = $t['type'] === 'income';
    $tbl[] = [
        (string)($i + 1),
        tgl($t['transaction_date']),
        ['t' => $t['title'], 'b' => true, 'sub' => $t['description'] ? mb_strimwidth((string)$t['description'], 0, 140, '...') : ''],
        $t['cat'],
        tx_type_label($t['type']),
        ['t' => ($inc ? '+' : '-') . rupiah($t['amount']), 'c' => $inc ? PdfReport::INC : PdfReport::EXP, 'b' => true],
    ];
}
$R->table($cols, $tbl);
export_send($R->output(), export_filename('transaksi', 'pdf'), 'application/pdf');
