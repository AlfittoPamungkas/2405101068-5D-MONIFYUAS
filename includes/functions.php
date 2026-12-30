<?php
date_default_timezone_set('Asia/Jakarta');

const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rupiah($n): string { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function tgl(string $d): string { $t = strtotime($d); return date('j', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y', $t); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $i = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1));
    if (count($parts) > 1) $i .= mb_strtoupper(mb_substr(end($parts), 0, 1));
    return $i ?: '?';
}

// ---- CSRF ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

// ---- Flash message ----
function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---- Kategori default ----
function seed_default_categories(PDO $pdo, int $uid): void
{
    $defaults = [
        'income'  => ['Salary', 'Allowance', 'Freelance', 'Scholarship', 'Others'],
        'expense' => ['Food & Beverage', 'Transportation', 'Education', 'Entertainment', 'Shopping', 'Rent', 'Utilities', 'Health', 'Others'],
    ];
    $st = $pdo->prepare('INSERT IGNORE INTO categories (user_id, name, type) VALUES (?,?,?)');
    foreach ($defaults as $type => $names) foreach ($names as $n) $st->execute([$uid, $n, $type]);
}

// ---- Anggaran ----
function budget_status(float $pct): string { return $pct >= 100 ? 'exceeded' : ($pct >= 80 ? 'warning' : 'normal'); }
function budget_label(string $s): string { return ['normal' => 'Normal', 'warning' => 'Mendekati batas', 'exceeded' => 'Terlampaui'][$s]; }

function month_range(int $m, int $y): array
{
    $start = sprintf('%04d-%02d-01', $y, $m);
    return [$start, date('Y-m-t', strtotime($start))];
}

/** Daftar anggaran satu bulan beserta pengeluaran aktual per kategori. */
function budget_rows(PDO $pdo, int $uid, int $m, int $y): array
{
    [$s, $e] = month_range($m, $y);
    $st = $pdo->prepare(
        "SELECT b.id, b.category_id, b.amount, c.name,
                (SELECT COALESCE(SUM(t.amount),0) FROM transactions t
                  WHERE t.user_id = b.user_id AND t.category_id = b.category_id AND t.type='expense'
                    AND t.transaction_date BETWEEN ? AND ?) AS spent
           FROM budgets b JOIN categories c ON c.id = b.category_id
          WHERE b.user_id = ? AND b.month = ? AND b.year = ?
          ORDER BY c.name"
    );
    $st->execute([$s, $e, $uid, $m, $y]);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['amount'] = (float)$r['amount'];
        $r['spent'] = (float)$r['spent'];
        $r['left'] = $r['amount'] - $r['spent'];
        $r['pct'] = $r['amount'] > 0 ? ($r['spent'] / $r['amount']) * 100 : 0;
        $r['status'] = budget_status($r['pct']);
    }
    return $rows;
}

// ---- Validasi transaksi (dipakai create & edit) ----
function validate_transaction(PDO $pdo, int $uid, array $in): array
{
    $err = [];
    $type = $in['type'] ?? '';
    $title = trim($in['title'] ?? '');
    $amount = $in['amount'] ?? '';
    $date = $in['transaction_date'] ?? '';
    $cat = (int)($in['category_id'] ?? 0);
    $desc = trim($in['description'] ?? '');

    if (!in_array($type, ['income', 'expense'], true)) $err[] = 'Jenis transaksi tidak valid.';
    if ($title === '' || mb_strlen($title) > 150) $err[] = 'Nama transaksi wajib diisi (maks. 150 karakter).';
    if (!is_numeric($amount) || (float)$amount <= 0 || (float)$amount > 9999999999999) $err[] = 'Nominal harus berupa angka lebih dari 0.';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) $err[] = 'Tanggal tidak valid.';
    if (mb_strlen($desc) > 1000) $err[] = 'Deskripsi terlalu panjang.';

    if (!$err) {
        $st = $pdo->prepare('SELECT type FROM categories WHERE id = ? AND user_id = ?');
        $st->execute([$cat, $uid]);
        $c = $st->fetch();
        if (!$c) $err[] = 'Kategori tidak ditemukan.';
        elseif ($c['type'] !== $type) $err[] = 'Kategori tidak sesuai dengan jenis transaksi.';
    }
    return [$err, ['type' => $type, 'title' => $title, 'amount' => round((float)$amount, 2), 'date' => $date, 'category_id' => $cat, 'description' => $desc]];
}
