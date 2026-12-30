<?php
// Data contoh. Jalankan sekali via browser: http://localhost/monify/database/seed_demo.php
// Akun: demo@monify.test / demo12345   (hapus file ini setelah dipakai)
require_once __DIR__ . '/../includes/auth.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? 'cli', ['127.0.0.1', '::1', 'cli'], true)) exit('Hanya untuk localhost.');
$pdo = db();
$st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$st->execute(['demo@monify.test']);
if ($st->fetch()) exit('Akun demo sudah ada. Login dengan demo@monify.test / demo12345');

$pdo->beginTransaction();
$pdo->prepare('INSERT INTO users (name, email, password) VALUES (?,?,?)')
    ->execute(['Demo Mahasiswa', 'demo@monify.test', password_hash('demo12345', PASSWORD_DEFAULT)]);
$uid = (int)$pdo->lastInsertId();
seed_default_categories($pdo, $uid);

$ids = [];
foreach ($pdo->query("SELECT id, name, type FROM categories WHERE user_id = $uid") as $c) $ids[$c['type'] . ':' . $c['name']] = (int)$c['id'];

$tx = $pdo->prepare('INSERT INTO transactions (user_id, category_id, type, title, amount, transaction_date, description) VALUES (?,?,?,?,?,?,?)');
$expenses = [
    ['Food & Beverage', 'Makan siang warteg', 18000, 1], ['Food & Beverage', 'Kopi & roti', 32000, 3], ['Food & Beverage', 'Makan malam ayam geprek', 25000, 5],
    ['Food & Beverage', 'Belanja bahan makanan', 120000, 9], ['Food & Beverage', 'Bubur ayam', 14000, 12], ['Food & Beverage', 'Makan bareng teman', 65000, 16],
    ['Transportation', 'Bensin motor', 40000, 2], ['Transportation', 'Ojek online', 22000, 7], ['Transportation', 'Bensin motor', 40000, 14],
    ['Education', 'Fotokopi modul', 15000, 4], ['Education', 'Beli buku referensi', 95000, 10],
    ['Entertainment', 'Langganan streaming', 54000, 6], ['Entertainment', 'Nonton bioskop', 50000, 15],
    ['Shopping', 'Kaos', 110000, 11], ['Utilities', 'Token listrik kos', 75000, 8], ['Utilities', 'Paket data', 65000, 13],
    ['Rent', 'Bayar kos bulanan', 800000, 1], ['Health', 'Obat flu', 28000, 17],
];
foreach ($expenses as [$cat, $title, $amt, $dayAgo]) {
    $tx->execute([$uid, $ids["expense:$cat"], 'expense', $title, $amt, date('Y-m-d', strtotime("-$dayAgo days")), null]);
}
$tx->execute([$uid, $ids['income:Allowance'], 'income', 'Kiriman orang tua', 2000000, date('Y-m-01'), 'Uang saku bulanan']);
$tx->execute([$uid, $ids['income:Freelance'], 'income', 'Proyek desain logo', 350000, date('Y-m-d', strtotime('-6 days')), null]);
$tx->execute([$uid, $ids['income:Scholarship'], 'income', 'Beasiswa prestasi', 500000, date('Y-m-d', strtotime('-10 days')), null]);

$bud = $pdo->prepare('INSERT INTO budgets (user_id, category_id, month, year, amount) VALUES (?,?,?,?,?)');
foreach ([['Food & Beverage', 350000], ['Transportation', 100000], ['Education', 120000], ['Entertainment', 100000], ['Shopping', 100000], ['Utilities', 150000]] as [$cat, $amt]) {
    $bud->execute([$uid, $ids["expense:$cat"], (int)date('n'), (int)date('Y'), $amt]);
}
$pdo->commit();
echo 'Selesai. Login: demo@monify.test / demo12345 — <a href="' . url('login.php') . '">Ke halaman login</a>';
