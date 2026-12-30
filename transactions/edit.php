<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transactions/');
csrf_check();
$uid = (int)current_user()['id'];
$pdo = db();
$id = (int)($_POST['id'] ?? 0);

$own = $pdo->prepare('SELECT id FROM transactions WHERE id = ? AND user_id = ?');
$own->execute([$id, $uid]);
if (!$own->fetch()) { flash('error', 'Transaksi tidak ditemukan.'); redirect('transactions/'); }

[$err, $c] = validate_transaction($pdo, $uid, $_POST);
if ($err) { flash('error', implode(' ', $err)); redirect('transactions/'); }
$pdo->prepare('UPDATE transactions SET category_id=?, type=?, title=?, amount=?, transaction_date=?, description=? WHERE id=? AND user_id=?')
    ->execute([$c['category_id'], $c['type'], $c['title'], $c['amount'], $c['date'], $c['description'] ?: null, $id, $uid]);
flash('success', 'Transaksi berhasil diperbarui.');
redirect('transactions/');
