<?php
require_once __DIR__ . '/includes/auth.php';
if (!current_user()) try_remember_login();
if (current_user()) redirect('dashboard/');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = db()->prepare('SELECT id, password FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        login_user((int)$u['id'], !empty($_POST['remember']));
        redirect('dashboard/');
    }
    $error = 'Email atau password salah.';
}
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — MONIFY</title>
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
      <h2>Masuk ke akun</h2>
      <p class="muted">Selamat datang kembali. Lanjutkan mengatur keuanganmu.</p>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label class="field"><span>Email</span>
        <input type="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus></label>
      <label class="field"><span>Password</span>
        <input type="password" name="password" placeholder="Password" required></label>
      <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya selama 30 hari</label>
      <button class="btn btn-primary btn-block" type="submit">Masuk</button>
      <p class="auth-alt">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar</a></p>
    </form>
  </section>
</div>
</body>
</html>
