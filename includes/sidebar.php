<?php
$tab = $_GET['tab'] ?? '';
$nav = [
    ['dashboard',    'Dashboard',      'dashboard/',    'layout-dashboard'],
    ['transactions', 'Transactions',   'transactions/', 'arrow-left-right'],
    ['budgets',      'Monthly Budget', 'budgets/',      'wallet'],
    ['reports',      'Reports',        'reports/',      'chart-column'],
    ['categories',   'Categories',     'categories/',   'tags'],
    ['settings',     'Settings',       'settings/?tab=appearance', 'settings'],
    ['profile',      'Profile',        'settings/?tab=profile',    'user'],
];
if ($active === 'settings' && $tab === 'profile') $active = 'profile';
?>
<aside class="sidebar" id="sidebar">
  <a class="logo" href="<?= url('dashboard/') ?>">MONIFY</a>
  <nav class="nav">
    <?php foreach ($nav as [$key, $label, $href, $icon]): ?>
      <a href="<?= url($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><i data-lucide="<?= $icon ?>"></i><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-user">
    <span class="avatar"><?= e(initials($user['name'])) ?></span>
    <div class="who"><strong><?= e($user['name']) ?></strong><small><?= e($user['email']) ?></small></div>
    <a class="icon-btn" href="<?= url('logout.php') ?>" title="Logout" aria-label="Logout"><i data-lucide="log-out"></i></a>
  </div>
</aside>
