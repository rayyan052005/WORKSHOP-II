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
        CREATE TABLE IF NOT EXISTS reviews (
            id SERIAL PRIMARY KEY,
            order_code VARCHAR(50),
            user_id INTEGER,
            reviewer_name VARCHAR(150) NOT NULL,
            target_type VARCHAR(20) NOT NULL,
            target_id INTEGER NOT NULL,
            target_name VARCHAR(150),
            rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

$action = $_REQUEST['action'] ?? 'list';

// Helper: Recalculate average rating for a rider and sync into `riders.rating`
function syncRiderAverageRating(PDO $pdo, int $riderId): float {
    $st = $pdo->prepare("SELECT ROUND(AVG(rating)::numeric, 2) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE target_type = 'rider' AND target_id = :rid");
    $st->execute(['rid' => $riderId]);
    $row = $st->fetch();
    $avg = ($row && (int)$row['cnt'] > 0) ? (float)$row['avg_r'] : 5.00;
    try {
        $pdo->prepare("UPDATE riders SET rating = :r WHERE id = :rid")->execute(['r' => $avg, 'rid' => $riderId]);
        if (is_file(__DIR__ . '/db_sync.php')) {
            require_once __DIR__ . '/db_sync.php';
            @syncDeliveryFoodNode($pdo);
        }
    } catch (Throwable $e) {}
    return $avg;
}

// Helper: Compute delivered-order review eligibility for the logged-in customer
function getCustomerDeliveredEligibility(PDO $pdo): array {
    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    $isAdmin = in_array($role, ['admin', 'superadmin'], true);
    $uid = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 0;
    $fullName = trim((string)($_SESSION['full_name'] ?? ''));

    $result = [
        'is_admin' => $isAdmin,
        'delivered_orders' => [],
        'seller_ids' => [],
        'rider_ids' => [],
        'menu_ids' => [],
    ];

    if ($isAdmin) {
        $result['seller_ids'] = array_map('intval', $pdo->query("SELECT id FROM sellers")->fetchAll(PDO::FETCH_COLUMN));
        $result['rider_ids']  = array_map('intval', $pdo->query("SELECT id FROM riders")->fetchAll(PDO::FETCH_COLUMN));
        $result['menu_ids']   = array_map('intval', $pdo->query("SELECT id FROM menu_items")->fetchAll(PDO::FETCH_COLUMN));
        return $result;
    }

    $whereParts = [];
    $params = [];
    if ($uid > 0) {
        $whereParts[] = 'o.user_id = :uid';
        $params['uid'] = $uid;
    }
    if ($fullName !== '') {
        $whereParts[] = 'lower(o.customer_name) = lower(:cn)';
        $params['cn'] = $fullName;
    }
    if (empty($whereParts)) {
        return $result;
    }

    $sql = "
        SELECT o.id, o.order_code, o.seller_id, o.rider_id, o.order_type, o.items_summary
        FROM orders o
        WHERE (" . implode(' OR ', $whereParts) . ")
          AND lower(COALESCE(o.status, '')) IN ('completed', 'delivered')
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $orders = $st->fetchAll();

    $orderIds = [];
    $sellerSet = [];
    $riderSet = [];
    $menuSet = [];
    $summaries = [];

    foreach ($orders as $o) {
        $orderIds[] = (int)$o['id'];
        if (!empty($o['order_code'])) $result['delivered_orders'][] = (string)$o['order_code'];
        if (!empty($o['seller_id'])) $sellerSet[(int)$o['seller_id']] = true;
        if (!empty($o['rider_id'])) {
            $riderSet[(int)$o['rider_id']] = true;
        } elseif (strtolower((string)($o['order_type'] ?? '')) === 'delivery') {
            $riderSet[1] = true;
        }
        if (!empty($o['items_summary'])) $summaries[] = strtolower((string)$o['items_summary']);
    }

    if (!empty($orderIds)) {
        $in = implode(',', array_map('intval', $orderIds));
        $oiRows = $pdo->query("SELECT menu_item_id, item_name FROM order_items WHERE order_id IN ($in)")->fetchAll();
        $itemNames = [];
        foreach ($oiRows as $oi) {
            if (!empty($oi['menu_item_id'])) {
                $menuSet[(int)$oi['menu_item_id']] = true;
            }
            if (!empty($oi['item_name'])) {
                $itemNames[] = strtolower(trim((string)$oi['item_name']));
            }
        }
        // Fallback name matching against menu_items (handles orders before menu_item_id linkage)
        $allMenus = $pdo->query("SELECT id, name FROM menu_items")->fetchAll();
        foreach ($allMenus as $m) {
            $mName = strtolower(trim((string)$m['name']));
            if ($mName === '') continue;
            if (in_array($mName, $itemNames, true)) {
                $menuSet[(int)$m['id']] = true;
                continue;
            }
            foreach ($summaries as $sum) {
                if (strpos($sum, $mName) !== false) {
                    $menuSet[(int)$m['id']] = true;
                    break;
                }
            }
        }
    }

    $result['seller_ids'] = array_keys($sellerSet);
    $result['rider_ids']  = array_keys($riderSet);
    $result['menu_ids']   = array_keys($menuSet);
    return $result;
}

// ============================================================
// 0. CHECK REVIEW ELIGIBILITY (DELIVERED ORDERS ONLY)
// ============================================================
if ($action === 'eligibility') {
    try {
        $elig = getCustomerDeliveredEligibility($pdo);
        echo json_encode([
            'success' => true,
            'is_admin' => $elig['is_admin'],
            'has_delivered_orders' => $elig['is_admin'] || !empty($elig['delivered_orders']),
            'delivered_orders' => $elig['delivered_orders'],
            'seller_ids' => $elig['seller_ids'],
            'rider_ids' => $elig['rider_ids'],
            'menu_ids' => $elig['menu_ids']
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 1. LIST TARGETS (SELLERS, RIDERS & MENU ITEMS) FOR REVIEW PICKER
// ============================================================
if ($action === 'targets') {
    try {
        $elig = getCustomerDeliveredEligibility($pdo);
        $sellers = $pdo->query("SELECT id, stall_name, campus_location FROM sellers ORDER BY id ASC")->fetchAll();
        $riders  = $pdo->query("SELECT id, rider_name, vehicle_plate, rating FROM riders ORDER BY id ASC")->fetchAll();
        $menus   = $pdo->query("
            SELECT m.id, m.name, m.seller_id, COALESCE(s.stall_name, 'Campus Stall') AS stall_name
            FROM menu_items m
            LEFT JOIN sellers s ON m.seller_id = s.id
            ORDER BY s.stall_name ASC, m.name ASC
        ")->fetchAll();

        if (!$elig['is_admin']) {
            $sellers = array_values(array_filter($sellers, fn($s) => in_array((int)$s['id'], $elig['seller_ids'], true)));
            $riders  = array_values(array_filter($riders,  fn($r) => in_array((int)$r['id'], $elig['rider_ids'], true)));
            $menus   = array_values(array_filter($menus,   fn($m) => in_array((int)$m['id'], $elig['menu_ids'], true)));
        }

        echo json_encode([
            'success' => true,
            'has_delivered_orders' => $elig['is_admin'] || !empty($elig['delivered_orders']),
            'sellers' => $sellers,
            'riders' => $riders,
            'menus' => $menus
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 1B. MENU RATING SUMMARY MAP (LIVE AVG + COUNT PER DISH)
// ============================================================
if ($action === 'menu_summary') {
    try {
        $rows = $pdo->query("
            SELECT target_id AS menu_id,
                   ROUND(AVG(rating)::numeric, 1) AS avg_rating,
                   COUNT(*) AS review_count
            FROM reviews
            WHERE target_type = 'menu'
            GROUP BY target_id
        ")->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(string)$r['menu_id']] = [
                'avg'   => (float)$r['avg_rating'],
                'count' => (int)$r['review_count']
            ];
        }
        echo json_encode(['success' => true, 'summary' => $map]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'summary' => [], 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 2. LIST REVIEWS + AVERAGE RATING
// ============================================================
if ($action === 'list') {
    $targetType = strtolower(trim($_GET['target_type'] ?? 'all'));
    $targetId = isset($_GET['target_id']) && is_numeric($_GET['target_id']) ? (int)$_GET['target_id'] : null;
    $sellerScopeId = isset($_GET['seller_scope_id']) && is_numeric($_GET['seller_scope_id']) ? (int)$_GET['seller_scope_id'] : null;
    $orderCode = trim($_GET['order_code'] ?? '');

    try {
        $sql = "
            SELECT r.id, r.order_code, r.user_id, r.reviewer_name,
                   r.target_type, r.target_id,
                   COALESCE(
                       r.target_name,
                       CASE
                           WHEN r.target_type = 'seller' THEN s.stall_name
                           WHEN r.target_type = 'menu' THEN m.name
                           ELSE rd.rider_name
                       END,
                       'UniFood'
                   ) AS target_name,
                   r.rating, COALESCE(r.comment, '') AS comment,
                   COALESCE(r.vendor_reply, '') AS vendor_reply,
                   to_char(r.vendor_replied_at, 'DD Mon YYYY · HH12:MI AM') AS vendor_replied_fmt,
                   to_char(r.created_at, 'DD Mon YYYY · HH12:MI AM') AS created_fmt
            FROM reviews r
            LEFT JOIN sellers s ON r.target_type = 'seller' AND r.target_id = s.id
            LEFT JOIN riders rd ON r.target_type = 'rider' AND r.target_id = rd.id
            LEFT JOIN menu_items m ON r.target_type = 'menu' AND r.target_id = m.id
            WHERE 1=1
        ";
        $params = [];
        if ($sellerScopeId !== null && $sellerScopeId > 0) {
            $sql .= " AND ((r.target_type = 'seller' AND r.target_id = :ssid) OR (r.target_type = 'menu' AND m.seller_id = :ssid))";
            $params['ssid'] = $sellerScopeId;
        } else {
            if (in_array($targetType, ['seller', 'rider', 'menu'], true)) {
                $sql .= " AND r.target_type = :tt";
                $params['tt'] = $targetType;
            }
            if ($targetId !== null && $targetId > 0) {
                $sql .= " AND r.target_id = :tid";
                $params['tid'] = $targetId;
            }
        }
        if ($orderCode !== '') {
            $sql .= " AND r.order_code = :oc";
            $params['oc'] = $orderCode;
        }
        $sql .= " ORDER BY r.id DESC LIMIT 120";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reviews = $stmt->fetchAll();

        $total = count($reviews);
        $avg = 5.0;
        if ($total > 0) {
            $sum = 0;
            foreach ($reviews as $rv) $sum += (int)$rv['rating'];
            $avg = round($sum / $total, 1);
        }

        echo json_encode([
            'success' => true,
            'total_reviews' => $total,
            'average_rating' => $avg,
            'reviews' => $reviews
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'reviews' => []]);
        exit;
    }
}

// ============================================================
// 3. SUBMIT A REVIEW (FOR SELLER OR RIDER)
// ============================================================
if ($action === 'submit') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Please sign in to submit a review.']);
        exit;
    }

    $targetType = strtolower(trim($_POST['target_type'] ?? ''));
    $targetId = (int)($_POST['target_id'] ?? 1);
    $targetName = trim($_POST['target_name'] ?? '');
    $orderCode = trim($_POST['order_code'] ?? '');
    $rating = (int)($_POST['rating'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');
    $reviewerName = trim($_SESSION['full_name'] ?? 'Campus User');
    $userId = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : null;

    if (!in_array($targetType, ['menu', 'rider'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Only dishes (menu items) and riders can be reviewed.']);
        exit;
    }
    if ($targetId <= 0) $targetId = 1;
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'error' => 'Rating must be between 1 and 5 stars.']);
        exit;
    }

    try {
        // Strictly enforce: Customers can ONLY review after their order has been delivered
        $elig = getCustomerDeliveredEligibility($pdo);
        if (!$elig['is_admin']) {
            if ($orderCode !== '') {
                $stOrd = $pdo->prepare("
                    SELECT id, status, user_id, customer_name
                    FROM orders
                    WHERE order_code = :oc
                    LIMIT 1
                ");
                $stOrd->execute(['oc' => $orderCode]);
                $ordRow = $stOrd->fetch();
                $isOwner = $ordRow && (
                    ($userId !== null && (int)($ordRow['user_id'] ?? 0) === $userId) ||
                    (strtolower(trim((string)($ordRow['customer_name'] ?? ''))) === strtolower($reviewerName))
                );
                $isDelivered = $ordRow && in_array(strtolower(trim((string)($ordRow['status'] ?? ''))), ['completed', 'delivered'], true);
                if (!$isOwner || !$isDelivered) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'error' => 'You can only leave a review after your order has been delivered.'
                    ]);
                    exit;
                }
            } else {
                $allowedList = $targetType === 'menu'
                    ? $elig['menu_ids']
                    : ($targetType === 'seller' ? $elig['seller_ids'] : $elig['rider_ids']);
                if (!in_array($targetId, $allowedList, true)) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'error' => 'You can only review items, stalls, and riders from your delivered orders.'
                    ]);
                    exit;
                }
            }
        }

        // Resolve clean target_name from DB if not provided
        if ($targetName === '') {
            if ($targetType === 'seller') {
                $stN = $pdo->prepare("SELECT stall_name FROM sellers WHERE id = :id LIMIT 1");
                $stN->execute(['id' => $targetId]);
                $targetName = $stN->fetchColumn() ?: 'Campus Stall';
            } elseif ($targetType === 'menu') {
                $stN = $pdo->prepare("SELECT name FROM menu_items WHERE id = :id LIMIT 1");
                $stN->execute(['id' => $targetId]);
                $targetName = $stN->fetchColumn() ?: 'Menu Item';
            } else {
                $stN = $pdo->prepare("SELECT rider_name FROM riders WHERE id = :id LIMIT 1");
                $stN->execute(['id' => $targetId]);
                $targetName = $stN->fetchColumn() ?: 'Campus Runner';
            }
        }

        // If reviewing same order_code + target_type + reviewer, update existing review cleanly
        $updated = false;
        if ($orderCode !== '') {
            $chk = $pdo->prepare("SELECT id FROM reviews WHERE order_code = :oc AND target_type = :tt AND target_id = :tid AND lower(reviewer_name) = lower(:rn) LIMIT 1");
            $chk->execute(['oc' => $orderCode, 'tt' => $targetType, 'tid' => $targetId, 'rn' => $reviewerName]);
            $existId = $chk->fetchColumn();
            if ($existId) {
                $pdo->prepare("UPDATE reviews SET rating = :rt, comment = :cm, created_at = CURRENT_TIMESTAMP WHERE id = :id")
                    ->execute(['rt' => $rating, 'cm' => $comment, 'id' => $existId]);
                $updated = true;
            }
        }

        if (!$updated) {
            $pdo->prepare("
                INSERT INTO reviews (order_code, user_id, reviewer_name, target_type, target_id, target_name, rating, comment)
                VALUES (:oc, :uid, :rn, :tt, :tid, :tn, :rt, :cm)
            ")->execute([
                'oc' => $orderCode !== '' ? $orderCode : null,
                'uid' => $userId,
                'rn' => $reviewerName,
                'tt' => $targetType,
                'tid' => $targetId,
                'tn' => $targetName,
                'rt' => $rating,
                'cm' => $comment
            ]);
        }

        $newAvg = null;
        $reviewCount = null;
        if ($targetType === 'rider') {
            $newAvg = syncRiderAverageRating($pdo, $targetId);
        } elseif ($targetType === 'menu') {
            $stM = $pdo->prepare("SELECT ROUND(AVG(rating)::numeric, 1) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE target_type = 'menu' AND target_id = :mid");
            $stM->execute(['mid' => $targetId]);
            $mStat = $stM->fetch();
            if ($mStat) {
                $newAvg = (float)$mStat['avg_r'];
                $reviewCount = (int)$mStat['cnt'];
            }
        }

        echo json_encode([
            'success' => true,
            'updated' => $updated,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'new_avg' => $newAvg,
            'review_count' => $reviewCount,
            'message' => ($updated ? 'Review updated' : 'Thank you! Your ' . $rating . '★ review') . ' for ' . $targetName . ' has been saved.'
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 3B. VENDOR OFFICIAL REPLY TO DISH REVIEW
// ============================================================
if ($action === 'reply') {
    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    $isAdmin = in_array($role, ['admin', 'superadmin'], true);
    $isVendor = in_array($role, ['seller', 'vendor'], true);
    if (!$isAdmin && !$isVendor) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Only vendors or admins can reply to reviews.']);
        exit;
    }

    $reviewId = (int)($_POST['review_id'] ?? 0);
    $replyText = trim((string)($_POST['reply'] ?? ''));
    if ($reviewId <= 0 || $replyText === '') {
        echo json_encode(['success' => false, 'error' => 'Please enter a reply message.']);
        exit;
    }

    try {
        $st = $pdo->prepare("
            SELECT r.id, r.target_type, r.target_id, m.seller_id AS menu_seller_id
            FROM reviews r
            LEFT JOIN menu_items m ON r.target_type = 'menu' AND r.target_id = m.id
            WHERE r.id = :id
            LIMIT 1
        ");
        $st->execute(['id' => $reviewId]);
        $rev = $st->fetch();
        if (!$rev) {
            echo json_encode(['success' => false, 'error' => 'Review not found.']);
            exit;
        }
        $mySellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 0;
        if (!$isAdmin && (int)($rev['menu_seller_id'] ?? 0) !== $mySellerId && !($rev['target_type'] === 'seller' && (int)$rev['target_id'] === $mySellerId)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You can only reply to reviews for your own stall.']);
            exit;
        }

        $pdo->prepare("UPDATE reviews SET vendor_reply = :rp, vendor_replied_at = CURRENT_TIMESTAMP WHERE id = :id")
            ->execute(['rp' => mb_substr($replyText, 0, 500), 'id' => $reviewId]);

        echo json_encode(['success' => true, 'message' => 'Official stall reply published!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 4. DELETE REVIEW (SUPER ADMIN ONLY)
// ============================================================
if ($action === 'delete') {
    $role = strtolower(trim($_SESSION['role'] ?? ''));
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Super Admin access required to delete reviews.']);
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid review ID.']);
        exit;
    }
    try {
        $st = $pdo->prepare("SELECT target_type, target_id FROM reviews WHERE id = :id LIMIT 1");
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        $pdo->prepare("DELETE FROM reviews WHERE id = :id")->execute(['id' => $id]);
        if ($row && $row['target_type'] === 'rider') {
            syncRiderAverageRating($pdo, (int)$row['target_id']);
        }
        echo json_encode(['success' => true, 'message' => 'Review deleted.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
