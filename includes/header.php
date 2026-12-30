<?php
// Layout atas: <html>, sidebar, topbar. Variabel opsional sebelum include: $pageTitle, $active, $useCharts
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();
$pdo = db();
$pageTitle = $pageTitle ?? 'Dashboard';
$active = $active ?? 'dashboard';

// Jumlah anggaran bulan ini yang sudah >= 80% (untuk ikon notifikasi)
$alertCount = 0;
foreach (budget_rows($pdo, (int)$user['id'], (int)date('n'), (int)date('Y')) as $b) if ($b['pct'] >= 80) $alertCount++;
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= e($user['theme_preference']) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — MONIFY</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<div class="app">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="sidebar-backdrop" data-toggle-sidebar></div>
<div class="main">
  <header class="topbar">
    <button class="icon-btn menu-btn" data-toggle-sidebar aria-label="Menu"><i data-lucide="menu"></i></button>
    <div class="crumb"><span>MONIFY</span><i data-lucide="chevron-right"></i><strong><?= e($pageTitle) ?></strong></div>
    <div class="topbar-right">
      <span class="top-date"><i data-lucide="calendar"></i><?= tgl(date('Y-m-d')) ?></span>
      <a class="icon-btn bell" href="<?= url('budgets/') ?>" title="<?= $alertCount ? $alertCount . ' anggaran perlu perhatian' : 'Tidak ada peringatan' ?>">
        <i data-lucide="bell"></i><?php if ($alertCount): ?><span class="dot"></span><?php endif; ?>
      </a>
      <a class="avatar" href="<?= url('settings/?tab=profile') ?>" title="<?= e($user['name']) ?>"><?= e(initials($user['name'])) ?></a>
    </div>
  </header>
  <main class="content">
    <?php if ($flash): ?>
      <div class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
