<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transactions/');
csrf_check();
$uid = (int)current_user()['id'];
$pdo = db();
[$err, $c] = validate_transaction($pdo, $uid, $_POST);
if ($err) { flash('error', implode(' ', $err)); redirect('transactions/'); }
$pdo->prepare('INSERT INTO transactions (user_id, category_id, type, title, amount, transaction_date, description) VALUES (?,?,?,?,?,?,?)')
    ->execute([$uid, $c['category_id'], $c['type'], $c['title'], $c['amount'], $c['date'], $c['description'] ?: null]);
flash('success', 'Transaksi berhasil ditambahkan.');
redirect('transactions/');
