<?php
/**
 * API Admin Stats - GET /api/admin/stats.php
 * Ringkasan dashboard dihitung di server (tidak bergantung pada halaman pertama daftar pesanan).
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    require_admin();
    $pdo = db();

    $one = static fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();

    $totals = [
        'orders'           => $one("SELECT COUNT(*) FROM orders"),
        'revenue'          => $one("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.status = 'verified' AND o.status <> 'cancelled'"),
        'pending_payments' => $one("SELECT COUNT(*) FROM payments WHERE status = 'pending_verification'"),
        'pending_custom'   => $one("SELECT COUNT(*) FROM custom_requests WHERE status IN ('submitted','under_review')"),
        'products'         => $one("SELECT COUNT(*) FROM products WHERE is_active = 1"),
    ];

    // Pendapatan terverifikasi 7 hari terakhir (hari tanpa transaksi tetap muncul = 0)
    $rows = $pdo->query("
        SELECT DATE(p.verified_at) AS d, COALESCE(SUM(p.amount),0) AS total
        FROM payments p JOIN orders o ON o.id = p.order_id
        WHERE p.status = 'verified' AND o.status <> 'cancelled' AND p.verified_at >= (CURDATE() - INTERVAL 6 DAY)
        GROUP BY DATE(p.verified_at)
    ")->fetchAll();
    $byDay = [];
    foreach ($rows as $r) {
        $byDay[$r['d']] = (int) $r['total'];
    }
    $revenue7 = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $revenue7[] = ['date' => $d, 'total' => $byDay[$d] ?? 0];
    }

    $top = $pdo->query("
        SELECT oi.product_name_snapshot AS name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
        FROM order_items oi JOIN orders o ON o.id = oi.order_id
        WHERE o.status IN ('processing','shipped','completed')
        GROUP BY oi.product_name_snapshot
        ORDER BY qty DESC, revenue DESC
        LIMIT 5
    ")->fetchAll();
    foreach ($top as &$t) {
        $t['qty'] = (int) $t['qty'];
        $t['revenue'] = (int) $t['revenue'];
    }
    unset($t);

    mv_json(['success' => true, 'data' => ['totals' => $totals, 'revenue_7d' => $revenue7, 'top_products' => $top]]);
} catch (Throwable $e) {
    mv_server_error($e, 'Admin Stats');
}
