<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('dashboard/');

$errors = [];
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Nama lengkap harus 2–100 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Format email tidak valid.';
    if (strlen($pass) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($pass !== $conf) $errors[] = 'Konfirmasi password tidak cocok.';

    if (!$errors) {
        $pdo = db();
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?,?,?)')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                seed_default_categories($pdo, (int)$pdo->lastInsertId());
                $pdo->commit();
                flash('success', 'Registrasi berhasil. Silakan masuk.');
                redirect('login.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Registrasi gagal. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar — MONIFY</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/auth.css') ?>">
</head>
<body class="auth-body">
<div class="auth-wrap">
  <aside class="auth-side">
    <div class="logo">MONIFY</div>
    <div>
      <h1>Take Control<br>of Your Money.</h1>
      <p>Manage your money, track your spending, and build better financial habits.</p>
    </div>
    <small>© <?= date('Y') ?> MONIFY</small>
  </aside>
  <section class="auth-main">
    <form class="auth-card" method="post" novalidate>
      <div class="logo auth-logo-mobile">MONIFY</div>
      <h2>Buat akun baru</h2>
      <p class="muted">Gratis. Kategori dasar disiapkan otomatis.</p>
      <?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
      <?= csrf_field() ?>
      <label class="field"><span>Nama lengkap</span><input type="text" name="name" value="<?= e($name) ?>" required autofocus></label>
      <label class="field"><span>Email</span><input type="email" name="email" value="<?= e($email) ?>" required></label>
      <label class="field"><span>Password</span><input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required></label>
      <label class="field"><span>Konfirmasi password</span><input type="password" name="confirm" required></label>
      <button class="btn btn-primary btn-block" type="submit">Daftar</button>
      <p class="auth-alt">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
    </form>
  </section>
</div>
</body>
</html>
