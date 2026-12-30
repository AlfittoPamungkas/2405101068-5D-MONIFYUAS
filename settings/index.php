<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();
$pdo = db();
$uid = (int)$user['id'];
$tab = in_array($_GET['tab'] ?? '', ['profile', 'password', 'appearance'], true) ? $_GET['tab'] : 'appearance';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) flash('error', 'Nama harus 2–100 karakter.');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) flash('error', 'Format email tidak valid.');
        else {
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $st->execute([$email, $uid]);
            if ($st->fetch()) flash('error', 'Email sudah dipakai akun lain.');
            else { $pdo->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, $uid]); flash('success', 'Profil disimpan.'); }
        }
        redirect('settings/?tab=profile');
    }
    if ($action === 'password') {
        $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
        $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$uid]);
        $hash = $st->fetchColumn();
        if (!password_verify($cur, $hash)) flash('error', 'Password saat ini salah.');
        elseif (strlen($new) < 8) flash('error', 'Password baru minimal 8 karakter.');
        elseif ($new !== $conf) flash('error', 'Konfirmasi password baru tidak cocok.');
        else { $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]); flash('success', 'Password berhasil diubah.'); }
        redirect('settings/?tab=password');
    }
    if ($action === 'theme') {
        $theme = ($_POST['theme'] ?? '') === 'dark' ? 'dark' : 'light';
        $pdo->prepare('UPDATE users SET theme_preference=? WHERE id=?')->execute([$theme, $uid]);
        flash('success', 'Tampilan disimpan.');
        redirect('settings/?tab=appearance');
    }
}

$pageTitle = $tab === 'profile' ? 'Profile' : 'Settings'; $active = 'settings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= $tab === 'profile' ? 'Profile' : 'Settings' ?></h1><p class="muted">Kelola akun dan tampilan aplikasi.</p></div></div>
<div class="tabs">
  <a class="<?= $tab === 'profile' ? 'on' : '' ?>" href="?tab=profile">Profile</a>
  <a class="<?= $tab === 'password' ? 'on' : '' ?>" href="?tab=password">Password</a>
  <a class="<?= $tab === 'appearance' ? 'on' : '' ?>" href="?tab=appearance">Appearance</a>
</div>

<div class="card form-card">
<?php if ($tab === 'profile'): ?>
  <div class="profile-id"><span class="avatar lg"><?= e(initials($user['name'])) ?></span><div><strong><?= e($user['name']) ?></strong><small class="muted block"><?= e($user['email']) ?></small></div></div>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <label class="field"><span>Nama lengkap</span><input type="text" name="name" value="<?= e($user['name']) ?>" required></label>
    <label class="field"><span>Email</span><input type="email" name="email" value="<?= e($user['email']) ?>" required></label>
    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
  </form>
<?php elseif ($tab === 'password'): ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label class="field"><span>Current Password</span><input type="password" name="current" required autocomplete="current-password"></label>
    <label class="field"><span>New Password</span><input type="password" name="new" minlength="8" required autocomplete="new-password"></label>
    <label class="field"><span>Confirm New Password</span><input type="password" name="confirm" required autocomplete="new-password"></label>
    <button class="btn btn-primary" type="submit">Ubah Password</button>
  </form>
<?php else: ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="theme">
    <p class="muted">Pilih tema tampilan. Pilihan disimpan di akunmu.</p>
    <div class="theme-options">
      <label class="theme-opt"><input type="radio" name="theme" value="light" <?= $user['theme_preference'] === 'light' ? 'checked' : '' ?>><span><i data-lucide="sun"></i>Light Mode</span></label>
      <label class="theme-opt"><input type="radio" name="theme" value="dark" <?= $user['theme_preference'] === 'dark' ? 'checked' : '' ?>><span><i data-lucide="moon"></i>Dark Mode</span></label>
    </div>
    <button class="btn btn-primary" type="submit">Simpan Tampilan</button>
  </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
