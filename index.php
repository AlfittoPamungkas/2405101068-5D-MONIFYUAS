<?php
// Halaman utama: landing page. Pengguna yang sudah login tetap bisa melihatnya
// dan diarahkan langsung ke dashboard lewat tombol CTA.
require_once __DIR__ . '/includes/auth.php';
if (!current_user()) try_remember_login();
$user = current_user();
$theme = $user['theme_preference'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= e($theme) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MONIFY — Take Control of Your Money.</title>
<meta name="description" content="MONIFY membantu mahasiswa mencatat transaksi, mengatur anggaran bulanan, dan memantau laporan keuangan dengan mudah.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/landing.css') ?>">
</head>
<body class="lp">

<header class="lp-nav" id="top">
  <div class="lp-wrap lp-nav-in">
    <a class="logo" href="<?= url('') ?>" aria-label="MONIFY">MONIFY</a>
    <nav class="lp-links" id="lpMenu" aria-label="Navigasi utama">
      <a href="#fitur">Fitur</a>
      <a href="#cara-kerja">Cara Kerja</a>
      <a href="#manfaat">Manfaat</a>
      <span class="lp-links-cta">
        <?php if ($user): ?>
          <a class="btn btn-primary" href="<?= url('dashboard/') ?>">Buka Dashboard</a>
        <?php else: ?>
          <a class="btn btn-ghost" href="<?= url('login.php') ?>">Login</a>
          <a class="btn btn-primary" href="<?= url('register.php') ?>">Get Started</a>
        <?php endif; ?>
      </span>
    </nav>
    <button class="icon-btn lp-burger" id="lpBurger" aria-label="Menu" aria-expanded="false" aria-controls="lpMenu"><i data-lucide="menu"></i></button>
  </div>
</header>

<main>
  <!-- Hero -->
  <section class="lp-hero">
    <div class="lp-wrap lp-hero-in">
      <div class="lp-hero-copy">
        <span class="badge lp-eyebrow">Untuk mahasiswa kos</span>
        <h1>Take Control<br>of Your Money.</h1>
        <p class="lp-lead">Catat pemasukan dan pengeluaran, atur anggaran bulanan, dan pantau ke mana uangmu pergi — semuanya dalam satu tempat yang sederhana.</p>
        <div class="lp-cta">
          <?php if ($user): ?>
            <a class="btn btn-primary lp-btn-lg" href="<?= url('dashboard/') ?>">Buka Dashboard <i data-lucide="arrow-right"></i></a>
            <a class="btn btn-ghost lp-btn-lg" href="<?= url('reports/') ?>">Lihat Laporan</a>
          <?php else: ?>
            <a class="btn btn-primary lp-btn-lg" href="<?= url('register.php') ?>">Get Started <i data-lucide="arrow-right"></i></a>
            <a class="btn btn-ghost lp-btn-lg" href="<?= url('login.php') ?>">Login</a>
          <?php endif; ?>
        </div>
        <ul class="lp-points">
          <li><i data-lucide="check"></i>Catat transaksi dalam hitungan detik</li>
          <li><i data-lucide="check"></i>Peringatan saat anggaran hampir habis</li>
          <li><i data-lucide="check"></i>Unduh laporan PDF, Excel, atau CSV</li>
        </ul>
      </div>

      <!-- Ilustrasi tampilan aplikasi (contoh, bukan data pengguna) -->
      <div class="lp-preview" aria-hidden="true">
        <div class="card lp-mock">
          <div class="lp-mock-top">
            <span class="stat-label"><i data-lucide="landmark"></i>Total Balance</span>
            <span class="badge b-normal">Contoh tampilan</span>
          </div>
          <strong class="lp-mock-balance">Rp3.450.000</strong>
          <div class="lp-mock-split">
            <span class="amt-inc"><i data-lucide="arrow-down-left"></i>Rp5.000.000</span>
            <span class="amt-exp"><i data-lucide="arrow-up-right"></i>Rp1.550.000</span>
          </div>
          <div class="lp-mock-budget">
            <div class="budget-top"><strong>Food &amp; Beverage</strong><span class="badge b-warning">Mendekati batas</span></div>
            <div class="progress s-warning"><span style="width:82%"></span></div>
            <div class="budget-meta"><span>82% terpakai</span><span>Sisa Rp270.000</span></div>
          </div>
          <ul class="tx-list">
            <li><span class="tx-ico income"><i data-lucide="arrow-down-left"></i></span><span class="tx-info"><strong>Uang Saku Bulanan</strong><small>Allowance</small></span><span class="tx-amt amt-inc">+Rp2.500.000</span></li>
            <li><span class="tx-ico expense"><i data-lucide="arrow-up-right"></i></span><span class="tx-info"><strong>Makan Siang</strong><small>Food &amp; Beverage</small></span><span class="tx-amt amt-exp">−Rp25.000</span></li>
            <li><span class="tx-ico expense"><i data-lucide="arrow-up-right"></i></span><span class="tx-info"><strong>Bayar Kos</strong><small>Rent</small></span><span class="tx-amt amt-exp">−Rp850.000</span></li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- Fitur -->
  <section class="lp-section" id="fitur">
    <div class="lp-wrap">
      <div class="lp-head">
        <span class="lp-kicker">Fitur</span>
        <h2>Semua yang kamu butuhkan untuk mengatur uang bulanan</h2>
        <p class="muted">Sederhana, rapi, dan fokus pada kebiasaan finansial yang lebih sehat.</p>
      </div>
      <div class="lp-grid">
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="arrow-left-right"></i></span><h3>Pencatatan Transaksi</h3><p class="muted">Catat pemasukan dan pengeluaran, lalu cari, saring, dan urutkan kapan saja.</p></article>
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="wallet"></i></span><h3>Monthly Budget</h3><p class="muted">Tentukan limit tiap kategori. Dapatkan peringatan saat penggunaan mencapai 80% dan saat terlampaui.</p></article>
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="chart-column"></i></span><h3>Laporan &amp; Grafik</h3><p class="muted">Lihat perbandingan income vs expense, distribusi pengeluaran, dan tren tahunan.</p></article>
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="tags"></i></span><h3>Kategori Fleksibel</h3><p class="muted">Gunakan kategori bawaan atau kelola kategori sesuai kebutuhanmu.</p></article>
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="download"></i></span><h3>Export Data</h3><p class="muted">Unduh transaksi dan laporan bulanan dalam format PDF, Excel (.xlsx), atau CSV.</p></article>
        <article class="card lp-feat"><span class="lp-ico"><i data-lucide="moon"></i></span><h3>Mode Terang &amp; Gelap</h3><p class="muted">Tampilan nyaman di laptop maupun ponsel, dengan pilihan tema sesuai seleramu.</p></article>
      </div>
    </div>
  </section>

  <!-- Cara kerja -->
  <section class="lp-section lp-alt" id="cara-kerja">
    <div class="lp-wrap">
      <div class="lp-head">
        <span class="lp-kicker">Cara Kerja</span>
        <h2>Mulai dalam tiga langkah</h2>
      </div>
      <ol class="lp-steps">
        <li class="card"><span class="lp-num">1</span><h3>Buat akun</h3><p class="muted">Daftar dengan email, lalu kategori bawaan langsung tersedia.</p></li>
        <li class="card"><span class="lp-num">2</span><h3>Catat transaksi</h3><p class="muted">Masukkan pemasukan dan pengeluaranmu setiap hari agar datanya selalu lengkap.</p></li>
        <li class="card"><span class="lp-num">3</span><h3>Atur &amp; pantau</h3><p class="muted">Tetapkan anggaran, cek laporan, dan unduh rekap saat dibutuhkan.</p></li>
      </ol>
    </div>
  </section>

  <!-- Manfaat -->
  <section class="lp-benefit" id="manfaat">
    <div class="lp-wrap lp-benefit-in">
      <div>
        <span class="lp-kicker">Manfaat</span>
        <h2>Uang saku cukup sampai akhir bulan.</h2>
        <p>MONIFY membantumu membangun kebiasaan finansial yang lebih baik, mulai dari hal kecil yang dicatat setiap hari.</p>
      </div>
      <ul class="lp-benefit-list">
        <li><i data-lucide="eye"></i><div><strong>Tahu ke mana uang pergi</strong><span>Distribusi pengeluaran per kategori terlihat jelas.</span></div></li>
        <li><i data-lucide="bell-ring"></i><div><strong>Terhindar dari boros</strong><span>Peringatan anggaran muncul sebelum limit terlampaui.</span></div></li>
        <li><i data-lucide="file-text"></i><div><strong>Rekap siap dipakai</strong><span>Laporan bulanan bisa diunduh untuk arsip atau dibagikan.</span></div></li>
      </ul>
    </div>
  </section>

  <!-- CTA akhir -->
  <section class="lp-section lp-final">
    <div class="lp-wrap">
      <h2>Siap mengatur keuanganmu?</h2>
      <p class="muted">Mulai catat hari ini dan lihat perbedaannya bulan depan.</p>
      <div class="lp-cta lp-cta-center">
        <?php if ($user): ?>
          <a class="btn btn-primary lp-btn-lg" href="<?= url('dashboard/') ?>">Buka Dashboard <i data-lucide="arrow-right"></i></a>
        <?php else: ?>
          <a class="btn btn-primary lp-btn-lg" href="<?= url('register.php') ?>">Get Started <i data-lucide="arrow-right"></i></a>
          <a class="btn btn-ghost lp-btn-lg" href="<?= url('login.php') ?>">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<footer class="lp-footer">
  <div class="lp-wrap lp-footer-in">
    <span class="logo">MONIFY</span>
    <small>© <?= date('Y') ?> MONIFY. Take Control of Your Money.</small>
    <nav>
      <a href="#top">Kembali ke atas</a>
      <?php if ($user): ?><a href="<?= url('dashboard/') ?>">Dashboard</a><?php else: ?><a href="<?= url('login.php') ?>">Login</a><a href="<?= url('register.php') ?>">Daftar</a><?php endif; ?>
    </nav>
  </div>
</footer>

<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script src="<?= url('assets/js/landing.js') ?>"></script>
</body>
</html>
