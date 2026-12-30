<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transactions/');
csrf_check();
$st = db()->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
$st->execute([(int)($_POST['id'] ?? 0), (int)current_user()['id']]);
flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Transaksi dihapus.' : 'Transaksi tidak ditemukan.');
redirect('transactions/');
