<?php
/**
 * UniFood Partner REST Integration API
 * Authenticated via either active UniFood session OR Partner API Key header (`X-UniFood-Key` / `?api_key=`).
 * Endpoints:
 *   GET api_integration.php?resource=health   -> Master DB & distributed integration health summary
 *   GET api_integration.php?resource=stalls   -> All verified campus stalls + live open/closed & busy status
 *   GET api_integration.php?resource=catalog  -> Live open-stall menu catalog with prices, stock & add-ons
 *   GET api_integration.php?resource=promos   -> Active campus voucher codes & eligible dishes
 *   GET api_integration.php?resource=summary  -> High-level federated platform statistics
 */
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db_sync.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

const UNIFOOD_PARTNER_API_KEY = 'unifood-utem-2026';

$providedKey = trim((string)($_SERVER['HTTP_X_UNIFOOD_KEY'] ?? $_GET['api_key'] ?? ''));
$hasValidKey = ($providedKey !== '' && hash_equals(UNIFOOD_PARTNER_API_KEY, $providedKey));
$hasSession = !empty($_SESSION['logged_in']) && !empty($_SESSION['username']);

if (!$hasValidKey && !$hasSession) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Unauthorized. Sign in or supply header X-UniFood-Key.'
    ]);
    exit;
}

$pg = getMasterPgPdo();
if (!$pg) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Master PostgreSQL hub is unreachable.']);
    exit;
}

$resource = strtolower(trim((string)($_GET['resource'] ?? 'health')));

try {
    if ($resource === 'health') {
        ensureSyncTelemetryTables($pg);
        $pendingOutbox = (int)$pg->query("SELECT COUNT(*) FROM sync_outbox WHERE status = 'pending'")->fetchColumn();
        $recentSuccess = (int)$pg->query("SELECT COUNT(*) FROM sync_logs WHERE status = 'success' AND created_at >= NOW() - INTERVAL '24 hours'")->fetchColumn();
        $recentFailed  = (int)$pg->query("SELECT COUNT(*) FROM sync_logs WHERE status = 'failed' AND created_at >= NOW() - INTERVAL '24 hours'")->fetchColumn();

        echo json_encode([
            'success' => true,
            'service' => 'UniFood UTeM Campus Food Hub',
            'master_db' => 'PostgreSQL (Online)',
            'timestamp' => date('c'),
            'integration' => [
                'configured_nodes' => count(getDbNodesConfig()),
                'pending_outbox' => $pendingOutbox,
                'sync_24h_success' => $recentSuccess,
                'sync_24h_failed' => $recentFailed
            ],
            'available_resources' => ['health', 'stalls', 'catalog', 'promos', 'summary']
        ]);
        exit;
    }

    if ($resource === 'stalls') {
        $rows = $pg->query("
            SELECT id, stall_name, campus_location,
                   COALESCE(is_open, true) AS is_open,
                   COALESCE(prep_offset_mins, 0) AS prep_offset_mins,
                   COALESCE(operating_hours, '8:00 AM - 10:00 PM') AS operating_hours,
                   (SELECT COUNT(*) FROM menu_items m WHERE m.seller_id = sellers.id AND COALESCE(m.is_available, true) = true) AS active_dishes
            FROM sellers
            ORDER BY id DESC
        ")->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['is_open'] = (bool)$r['is_open'];
            $r['prep_offset_mins'] = (int)$r['prep_offset_mins'];
            $r['active_dishes'] = (int)$r['active_dishes'];
        }
        unset($r);
        echo json_encode(['success' => true, 'count' => count($rows), 'stalls' => $rows]);
        exit;
    }

    if ($resource === 'catalog') {
        $rows = $pg->query("
            SELECT m.id, m.seller_id, s.stall_name, s.campus_location,
                   m.name AS title, m.category, m.price,
                   (COALESCE(m.prep_mins, 8) + COALESCE(s.prep_offset_mins, 0)) AS est_prep_mins,
                   COALESCE(m.stock_quantity, 50) AS stock_quantity,
                   COALESCE(m.is_available, true) AS is_available,
                   COALESCE(m.image_url, '') AS image_url,
                   COALESCE(m.addons_json, '[]') AS addons_json
            FROM menu_items m
            INNER JOIN sellers s ON m.seller_id = s.id
            WHERE COALESCE(s.is_open, true) = true
            ORDER BY m.id DESC
        ")->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['seller_id'] = (int)$r['seller_id'];
            $r['price'] = (float)$r['price'];
            $r['est_prep_mins'] = (int)$r['est_prep_mins'];
            $r['stock_quantity'] = (int)$r['stock_quantity'];
            $r['is_available'] = (bool)$r['is_available'];
            $r['addons'] = json_decode((string)$r['addons_json'], true) ?: [];
            unset($r['addons_json']);
        }
        unset($r);
        echo json_encode(['success' => true, 'count' => count($rows), 'catalog' => $rows]);
        exit;
    }

    if ($resource === 'promos') {
        $rows = $pg->query("
            SELECT p.promo_id, p.seller_id, COALESCE(s.stall_name, 'All Stalls') AS stall_name,
                   p.promo_name, p.discount_value, p.start_date, p.end_date, COALESCE(p.is_active, true) AS is_active
            FROM promos p
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE COALESCE(p.is_active, true) = true
              AND CURRENT_DATE BETWEEN p.start_date AND p.end_date
            ORDER BY p.created_at DESC, p.promo_id DESC
        ")->fetchAll();
        echo json_encode(['success' => true, 'count' => count($rows), 'promos' => $rows]);
        exit;
    }

    if ($resource === 'summary') {
        $stats = [
            'customers' => (int)$pg->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'vendors_total' => (int)$pg->query("SELECT COUNT(*) FROM sellers")->fetchColumn(),
            'vendors_open' => (int)$pg->query("SELECT COUNT(*) FROM sellers WHERE COALESCE(is_open, true) = true")->fetchColumn(),
            'riders' => (int)$pg->query("SELECT COUNT(*) FROM riders")->fetchColumn(),
            'menu_items' => (int)$pg->query("SELECT COUNT(*) FROM menu_items")->fetchColumn(),
            'orders_total' => (int)$pg->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
            'orders_completed' => (int)$pg->query("SELECT COUNT(*) FROM orders WHERE lower(status) IN ('completed','delivered')")->fetchColumn(),
            'gross_volume_rm' => round((float)$pg->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE lower(status) <> 'cancelled'")->fetchColumn(), 2)
        ];
        echo json_encode(['success' => true, 'summary' => $stats]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown resource. Use: health, stalls, catalog, promos, or summary.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
