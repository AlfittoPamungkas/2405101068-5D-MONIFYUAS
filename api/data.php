<?php
// Endpoint JSON untuk grafik (dashboard & laporan). Semua query dibatasi user_id.
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }
$pdo = db();
$uid = (int)$user['id'];
$action = $_GET['action'] ?? '';

/** Total per hari antara dua tanggal, diisi 0 untuk hari kosong. */
function daily_flow(PDO $pdo, int $uid, string $from, string $to): array
{
    $st = $pdo->prepare("SELECT transaction_date d, type, SUM(amount) total FROM transactions
                          WHERE user_id = ? AND transaction_date BETWEEN ? AND ? GROUP BY d, type");
    $st->execute([$uid, $from, $to]);
    $map = [];
    foreach ($st->fetchAll() as $r) $map[$r['d']][$r['type']] = (float)$r['total'];
    $labels = $inc = $exp = [];
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
        $d = date('Y-m-d', $t);
        $labels[] = date('j', $t) . ' ' . substr(BULAN[(int)date('n', $t)], 0, 3);
        $inc[] = $map[$d]['income'] ?? 0;
        $exp[] = $map[$d]['expense'] ?? 0;
    }
    return ['labels' => $labels, 'income' => $inc, 'expense' => $exp];
}

function expense_by_category(PDO $pdo, int $uid, string $from, string $to): array
{
    $st = $pdo->prepare("SELECT c.name, SUM(t.amount) total FROM transactions t JOIN categories c ON c.id = t.category_id
                          WHERE t.user_id = ? AND t.type='expense' AND t.transaction_date BETWEEN ? AND ?
                          GROUP BY c.id, c.name ORDER BY total DESC");
    $st->execute([$uid, $from, $to]);
    $rows = $st->fetchAll();
    $sum = array_sum(array_column($rows, 'total'));
    $out = [];
    foreach ($rows as $r) $out[] = ['name' => $r['name'], 'total' => (float)$r['total'], 'pct' => $sum > 0 ? round($r['total'] / $sum * 100, 1) : 0];
    return $out;
}

$m = max(1, min(12, (int)($_GET['month'] ?? date('n'))));
$y = max(2000, min(2100, (int)($_GET['year'] ?? date('Y'))));

switch ($action) {
    case 'flow':
        $range = $_GET['range'] ?? 'month';
        if ($range === '7d') { $from = date('Y-m-d', strtotime('-6 days')); $to = date('Y-m-d'); }
        elseif ($range === 'last') { $from = date('Y-m-01', strtotime('first day of last month')); $to = date('Y-m-t', strtotime($from)); }
        else { $from = date('Y-m-01'); $to = date('Y-m-t'); }
        echo json_encode(daily_flow($pdo, $uid, $from, $to));
        break;

    case 'donut':
        [$from, $to] = month_range($m, $y);
        echo json_encode(['items' => expense_by_category($pdo, $uid, $from, $to)]);
        break;

    case 'report':
        [$from, $to] = month_range($m, $y);
        $st = $pdo->prepare("SELECT type, COALESCE(SUM(amount),0) total FROM transactions WHERE user_id=? AND transaction_date BETWEEN ? AND ? GROUP BY type");
        $st->execute([$uid, $from, $to]);
        $tot = ['income' => 0, 'expense' => 0];
        foreach ($st->fetchAll() as $r) $tot[$r['type']] = (float)$r['total'];

        $st = $pdo->prepare("SELECT MONTH(transaction_date) mo, type, SUM(amount) total FROM transactions
                              WHERE user_id=? AND transaction_date BETWEEN ? AND ? GROUP BY mo, type");
        $st->execute([$uid, "$y-01-01", "$y-12-31"]);
        $inc = array_fill(0, 12, 0); $exp = array_fill(0, 12, 0);
        foreach ($st->fetchAll() as $r) { if ($r['type'] === 'income') $inc[$r['mo'] - 1] = (float)$r['total']; else $exp[$r['mo'] - 1] = (float)$r['total']; }

        echo json_encode([
            'totals' => $tot,
            'donut' => expense_by_category($pdo, $uid, $from, $to),
            'trend' => ['labels' => array_map(fn($n) => substr($n, 0, 3), array_values(BULAN)), 'income' => $inc, 'expense' => $exp],
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Aksi tidak dikenal']);
}
