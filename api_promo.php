<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_api_auth();

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: '127.0.0.1',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_DATABASE') ?: 'unifood'
);

try {
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3
    ]);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS promos (
            promo_id VARCHAR(20) PRIMARY KEY,
            seller_id INTEGER NOT NULL REFERENCES sellers(id) ON DELETE CASCADE,
            promo_name VARCHAR(100) NOT NULL,
            discount_value NUMERIC(6,2) NOT NULL DEFAULT 0.00,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS promo_items (
            promo_id VARCHAR(20) NOT NULL REFERENCES promos(promo_id) ON DELETE CASCADE,
            menu_item_id INTEGER NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (promo_id, menu_item_id)
        );
    ");
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = in_array($role, ['admin', 'superadmin'], true);
$isSeller = in_array($role, ['seller', 'vendor'], true);
$action = $_REQUEST['action'] ?? 'list';
if (!in_array($action, ['list', 'validate'], true)) {
    unifood_require_api_auth(['seller', 'vendor', 'admin', 'superadmin']);
}

// Helper to fetch attached promo_items grouped by promo_id
function fetchPromoItemsMap(PDO $pdo): array {
    $rows = $pdo->query("
        SELECT pi.promo_id, pi.menu_item_id, m.name AS title, m.price, m.seller_id
        FROM promo_items pi
        JOIN menu_items m ON pi.menu_item_id = m.id
        ORDER BY m.name ASC
    ")->fetchAll();

    $map = [];
    foreach ($rows as $r) {
        $pid = $r['promo_id'];
        if (!isset($map[$pid])) $map[$pid] = [];
        $map[$pid][] = [
            'menu_item_id' => (int)$r['menu_item_id'],
            'title' => $r['title'],
            'price' => (float)$r['price'],
            'seller_id' => (int)$r['seller_id']
        ];
    }
    return $map;
}

// ============================================================
// 1. LIST PROMOS WITH THEIR PROMO ITEMS
// ============================================================
if ($action === 'list') {
    $activeOnly = filter_var($_GET['active_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $sellerFilter = isset($_GET['seller_id']) && is_numeric($_GET['seller_id']) ? (int)$_GET['seller_id'] : null;

    try {
        $sql = "
            SELECT p.promo_id, p.seller_id, p.promo_name, p.discount_value,
                   to_char(p.start_date, 'YYYY-MM-DD') AS start_date,
                   to_char(p.end_date, 'YYYY-MM-DD') AS end_date,
                   COALESCE(p.is_active, true) AS is_active,
                   COALESCE(s.stall_name, 'Campus Stall') AS stall_name
            FROM promos p
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE 1=1
        ";
        $params = [];
        if ($sellerFilter) {
            $sql .= " AND p.seller_id = :sid";
            $params['sid'] = $sellerFilter;
        }
        if ($activeOnly) {
            $sql .= " AND COALESCE(p.is_active, true) = true AND CURRENT_DATE BETWEEN p.start_date AND p.end_date";
        }
        $sql .= " ORDER BY p.created_at DESC, p.promo_id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $promos = $stmt->fetchAll();

        $itemsMap = fetchPromoItemsMap($pdo);
        foreach ($promos as &$p) {
            $p['seller_id'] = (int)$p['seller_id'];
            $p['discount_value'] = (float)$p['discount_value'];
            $p['is_active'] = (bool)$p['is_active'];
            $p['items'] = $itemsMap[$p['promo_id']] ?? [];
        }
        unset($p);

        echo json_encode(['success' => true, 'promos' => $promos]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'promos' => []]);
        exit;
    }
}

// ============================================================
// 2. VALIDATE PROMO CODE & ELIGIBLE PROMO ITEMS AT CHECKOUT
// ============================================================
if ($action === 'validate') {
    $code = strtoupper(trim($_REQUEST['promo_id'] ?? ($_REQUEST['code'] ?? '')));
    $cartIdsRaw = $_REQUEST['cart_item_ids'] ?? '';
    $cartNumericIds = [];
    if ($cartIdsRaw !== '') {
        $decoded = json_decode($cartIdsRaw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $cid) {
                $num = preg_replace('/^db_/', '', (string)$cid);
                if (is_numeric($num)) $cartNumericIds[] = (int)$num;
            }
        }
    }

    if ($code === '') {
        echo json_encode(['success' => false, 'error' => 'Please enter a promo code.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT p.promo_id, p.seller_id, p.promo_name, p.discount_value,
                   to_char(p.start_date, 'YYYY-MM-DD') AS start_date,
                   to_char(p.end_date, 'YYYY-MM-DD') AS end_date,
                   COALESCE(p.is_active, true) AS is_active,
                   COALESCE(s.stall_name, 'UniFood') AS stall_name
            FROM promos p
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE upper(p.promo_id) = upper(:code)
            LIMIT 1
        ");
        $stmt->execute(['code' => $code]);
        $promo = $stmt->fetch();

        if (!$promo) {
            echo json_encode(['success' => false, 'error' => "Promo code \"$code\" not found."]);
            exit;
        }
        if (!$promo['is_active']) {
            echo json_encode(['success' => false, 'error' => "Promo \"$code\" is currently paused."]);
            exit;
        }
        $today = date('Y-m-d');
        if ($today < $promo['start_date']) {
            echo json_encode(['success' => false, 'error' => "Promo \"$code\" starts on {$promo['start_date']}."]);
            exit;
        }
        if ($today > $promo['end_date']) {
            echo json_encode(['success' => false, 'error' => "Promo \"$code\" expired on {$promo['end_date']}."]);
            exit;
        }

        // Check attached promo_items if any are specified
        $stItems = $pdo->prepare("
            SELECT pi.menu_item_id, m.name AS title
            FROM promo_items pi
            JOIN menu_items m ON pi.menu_item_id = m.id
            WHERE pi.promo_id = :pid
        ");
        $stItems->execute(['pid' => $promo['promo_id']]);
        $linkedItems = $stItems->fetchAll();

        if (!empty($linkedItems) && !empty($cartNumericIds)) {
            $eligibleIds = array_map(fn($x) => (int)$x['menu_item_id'], $linkedItems);
            $matched = array_intersect($cartNumericIds, $eligibleIds);
            if (empty($matched)) {
                $dishNames = implode(', ', array_map(fn($x) => $x['title'], $linkedItems));
                echo json_encode([
                    'success' => false,
                    'error' => "Promo \"{$promo['promo_id']}\" only applies to: $dishNames."
                ]);
                exit;
            }
        }

        echo json_encode([
            'success' => true,
            'promo' => [
                'promo_id' => $promo['promo_id'],
                'seller_id' => (int)$promo['seller_id'],
                'stall_name' => $promo['stall_name'],
                'promo_name' => $promo['promo_name'],
                'discount_value' => (float)$promo['discount_value'],
                'start_date' => $promo['start_date'],
                'end_date' => $promo['end_date'],
                'items' => $linkedItems
            ]
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// WRITE GUARD: VENDOR OR SUPER ADMIN ONLY
// ============================================================
if (!$isAdmin && !$isSeller) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Only Stall Vendors or Super Admin can manage promos and promo items.']);
    exit;
}

// Helper to verify ownership for Vendor (Admin owns all)
function assertCanManagePromo(PDO $pdo, string $promoId, bool $isAdmin): ?array {
    $st = $pdo->prepare("SELECT * FROM promos WHERE upper(promo_id) = upper(:id) LIMIT 1");
    $st->execute(['id' => $promoId]);
    $row = $st->fetch();
    if (!$row) return null;
    if (!$isAdmin) {
        $mySellerId = (int)($_SESSION['seller_id'] ?? 1);
        if ((int)$row['seller_id'] !== $mySellerId) return null;
    }
    return $row;
}

// ============================================================
// 3. CREATE OR UPDATE PROMO (WITH OPTIONAL INITIAL PROMO ITEMS)
// ============================================================
if ($action === 'store' || $action === 'update') {
    $promoId = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($_POST['promo_id'] ?? '')));
    $promoName = trim($_POST['promo_name'] ?? '');
    $discountValue = (float)($_POST['discount_value'] ?? 0);
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? date('Y-m-d', strtotime('+30 days')));
    $isActive = filter_var($_POST['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);

    if ($isAdmin && !empty($_POST['seller_id']) && is_numeric($_POST['seller_id'])) {
        $sellerId = (int)$_POST['seller_id'];
    } else {
        $sellerId = (int)($_SESSION['seller_id'] ?? 1);
        if ($sellerId <= 0) $sellerId = 1;
    }

    if ($promoId === '' || strlen($promoId) > 20) {
        echo json_encode(['success' => false, 'error' => 'Promo Code is required (max 20 alphanumeric characters).']);
        exit;
    }
    if ($promoName === '') {
        echo json_encode(['success' => false, 'error' => 'Promo name is required.']);
        exit;
    }
    if ($discountValue < 0 || $discountValue > 999.99) {
        echo json_encode(['success' => false, 'error' => 'Discount must be between RM 0.00 and RM 999.99.']);
        exit;
    }
    if ($endDate < $startDate) {
        echo json_encode(['success' => false, 'error' => 'End date must be on or after start date.']);
        exit;
    }

    // Optional array of menu_item_ids to link in promo_items
    $menuItemIds = [];
    if (isset($_POST['menu_item_ids'])) {
        $raw = $_POST['menu_item_ids'];
        if (is_array($raw)) {
            $menuItemIds = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            $menuItemIds = is_array($dec) ? $dec : explode(',', $raw);
        }
    }

    try {
        if ($action === 'store') {
            $chk = $pdo->prepare("SELECT promo_id FROM promos WHERE upper(promo_id) = upper(:id) LIMIT 1");
            $chk->execute(['id' => $promoId]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'error' => "Promo code \"$promoId\" already exists."]);
                exit;
            }
            $pdo->prepare("
                INSERT INTO promos (promo_id, seller_id, promo_name, discount_value, start_date, end_date, is_active)
                VALUES (:id, :sid, :nm, :val, :sd, :ed, :act)
            ")->execute([
                'id' => $promoId, 'sid' => $sellerId, 'nm' => $promoName,
                'val' => $discountValue, 'sd' => $startDate, 'ed' => $endDate,
                'act' => $isActive ? 'true' : 'false'
            ]);
        } else {
            $existing = assertCanManagePromo($pdo, $promoId, $isAdmin);
            if (!$existing) {
                echo json_encode(['success' => false, 'error' => 'Promo not found or not authorized.']);
                exit;
            }
            $promoId = $existing['promo_id'];
            $pdo->prepare("
                UPDATE promos
                SET seller_id = :sid, promo_name = :nm, discount_value = :val,
                    start_date = :sd, end_date = :ed, is_active = :act
                WHERE promo_id = :id
            ")->execute([
                'sid' => $sellerId, 'nm' => $promoName, 'val' => $discountValue,
                'sd' => $startDate, 'ed' => $endDate, 'act' => $isActive ? 'true' : 'false',
                'id' => $promoId
            ]);
            if (isset($_POST['menu_item_ids'])) {
                $pdo->prepare("DELETE FROM promo_items WHERE promo_id = :id")->execute(['id' => $promoId]);
            }
        }

        // Insert selected promo_items
        if (!empty($menuItemIds)) {
            $insItem = $pdo->prepare("INSERT INTO promo_items (promo_id, menu_item_id) VALUES (:pid, :mid) ON CONFLICT DO NOTHING");
            foreach ($menuItemIds as $rawMid) {
                $mid = (int)preg_replace('/^db_/', '', trim((string)$rawMid));
                if ($mid > 0) {
                    $insItem->execute(['pid' => $promoId, 'mid' => $mid]);
                }
            }
        }

        // Live sync to Friend's project_db (MySQL 8 @ 10.242.97.70)
        if (is_file(__DIR__ . '/db_sync.php')) {
            require_once __DIR__ . '/db_sync.php';
            @syncProjectDbNode($pdo);
        }

        echo json_encode([
            'success' => true,
            'promo_id' => $promoId,
            'message' => ($action === 'store' ? "Promo \"$promoId\" created" : "Promo \"$promoId\" updated") . ' successfully!'
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 4. ADD A SINGLE PROMO ITEM TO AN EXISTING PROMO
// ============================================================
if ($action === 'add_item') {
    $promoId = strtoupper(trim($_POST['promo_id'] ?? ''));
    $menuItemId = (int)preg_replace('/^db_/', '', trim((string)($_POST['menu_item_id'] ?? '0')));

    if ($promoId === '' || $menuItemId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Promo ID and Dish are required.']);
        exit;
    }
    $existing = assertCanManagePromo($pdo, $promoId, $isAdmin);
    if (!$existing) {
        echo json_encode(['success' => false, 'error' => 'Promo not found or unauthorized.']);
        exit;
    }
    try {
        $pdo->prepare("INSERT INTO promo_items (promo_id, menu_item_id) VALUES (:pid, :mid) ON CONFLICT DO NOTHING")
            ->execute(['pid' => $existing['promo_id'], 'mid' => $menuItemId]);
        if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncProjectDbNode($pdo); }
        echo json_encode(['success' => true, 'message' => 'Dish added to promo ' . $existing['promo_id'] . '!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 5. REMOVE A PROMO ITEM FROM A PROMO
// ============================================================
if ($action === 'remove_item') {
    $promoId = strtoupper(trim($_POST['promo_id'] ?? ''));
    $menuItemId = (int)preg_replace('/^db_/', '', trim((string)($_POST['menu_item_id'] ?? '0')));

    $existing = assertCanManagePromo($pdo, $promoId, $isAdmin);
    if (!$existing) {
        echo json_encode(['success' => false, 'error' => 'Promo not found or unauthorized.']);
        exit;
    }
    try {
        $pdo->prepare("DELETE FROM promo_items WHERE promo_id = :pid AND menu_item_id = :mid")
            ->execute(['pid' => $existing['promo_id'], 'mid' => $menuItemId]);
        if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncProjectDbNode($pdo); }
        echo json_encode(['success' => true, 'message' => 'Dish removed from promo ' . $existing['promo_id'] . '.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 6. TOGGLE PROMO ACTIVE / PAUSED
// ============================================================
if ($action === 'toggle') {
    $promoId = strtoupper(trim($_POST['promo_id'] ?? ''));
    $isActive = filter_var($_POST['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $existing = assertCanManagePromo($pdo, $promoId, $isAdmin);
    if (!$existing) {
        echo json_encode(['success' => false, 'error' => 'Promo not found or unauthorized.']);
        exit;
    }
    try {
        $pdo->prepare("UPDATE promos SET is_active = :act WHERE promo_id = :pid")
            ->execute(['act' => $isActive ? 'true' : 'false', 'pid' => $existing['promo_id']]);
        if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncProjectDbNode($pdo); }
        echo json_encode(['success' => true, 'is_active' => $isActive]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 7. DELETE PROMO (CASCADES PROMO ITEMS)
// ============================================================
if ($action === 'delete') {
    $promoId = strtoupper(trim($_POST['promo_id'] ?? ''));
    $existing = assertCanManagePromo($pdo, $promoId, $isAdmin);
    if (!$existing) {
        echo json_encode(['success' => false, 'error' => 'Promo not found or unauthorized.']);
        exit;
    }
    try {
        $pdo->prepare("DELETE FROM promos WHERE promo_id = :pid")->execute(['pid' => $existing['promo_id']]);
        if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncProjectDbNode($pdo); }
        echo json_encode(['success' => true, 'message' => 'Promo "' . $existing['promo_id'] . '" deleted.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
