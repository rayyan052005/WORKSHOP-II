<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_login();

// Vendor and Admin accounts are strictly for business/management, not customer saved meals
$curRoleFav = strtolower(trim((string)($_SESSION['role'] ?? '')));
if (in_array($curRoleFav, ['admin', 'superadmin'], true)) {
    header('Location: admin.php');
    exit;
}
if (in_array($curRoleFav, ['seller', 'vendor'], true)) {
    header('Location: vendor.php');
    exit;
}

$pageTitle = 'UniFood | Favorites';
$activePage = 'favorites';

$serverMenuItems = [];
$closedSellers = [];
$hasLiveServerMenu = false;
try {
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_PORT') ?: '5432',
        getenv('DB_DATABASE') ?: 'unifood'
    );
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
    $stmt = $pdo->query("
        SELECT m.id, m.seller_id, m.name AS title, m.category, m.price, m.prep_mins AS \"prepMins\",
               m.badge, m.description AS desc, m.is_available AS available,
               COALESCE(m.stock_quantity, 50) AS quantity,
               m.image_url AS \"imageUrl\",
               s.stall_name AS stall, s.campus_location,
               COALESCE(s.is_open, true) AS shop_open,
               COALESCE(rv.avg_rating, 5.0) AS rating,
               COALESCE(rv.review_count, 0) AS \"reviewCount\"
        FROM menu_items m
        INNER JOIN sellers s ON m.seller_id = s.id
        LEFT JOIN (
            SELECT target_id, ROUND(AVG(rating)::numeric, 1) AS avg_rating, COUNT(*) AS review_count
            FROM reviews
            WHERE target_type = 'menu'
            GROUP BY target_id
        ) rv ON rv.target_id = m.id
        WHERE COALESCE(s.is_open, true) = true
        ORDER BY m.id DESC
    ");
    $serverMenuItems = $stmt->fetchAll();
    $closedRows = $pdo->query('SELECT id, stall_name FROM sellers WHERE COALESCE(is_open, true) = false ORDER BY id DESC')->fetchAll();
    foreach ($closedRows as $cr) {
        $closedSellers[] = ['id' => (int)$cr['id'], 'stall_name' => $cr['stall_name']];
    }
    $hasLiveServerMenu = true;
} catch (Throwable $e) {
    $serverMenuItems = [];
    $closedSellers = [];
}

require_once 'header.php';
?>
<script>
window.HAS_LIVE_SERVER_MENU = <?= $hasLiveServerMenu ? 'true' : 'false' ?>;
window.SERVER_MENU_ITEMS = <?= json_encode($serverMenuItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
window.CLOSED_SELLERS = <?= json_encode($closedSellers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<div class="page-header">
    <div class="header-title">
        <h1>Saved meals</h1>
        <p>Meals you bookmarked for quick reordering.</p>
    </div>
    <a href="index.php" class="header-tag">← Browse menu</a>
</div>

<div class="products-grid" id="favorites-grid"></div>

<?php require_once 'footer.php'; ?>

