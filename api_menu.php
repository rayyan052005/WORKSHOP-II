<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_api_auth();

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: '127.0.0.1',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_DATABASE') ?: 'unifood'
);

$pdo = null;
try {
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
} catch (Throwable $e) {
    // Database connection fallback handled gracefully
}

// Ensure uploads folder exists
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// Helper to handle uploaded photo
function processUploadedPhoto($fileKey, $dishId) {
    global $uploadDir;
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $tmpName = $_FILES[$fileKey]['tmp_name'];
    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed)) {
        return null;
    }
    $filename = 'dish_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $dishId) . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . '/' . $filename;
    if (move_uploaded_file($tmpName, $targetPath)) {
        return 'uploads/' . $filename;
    }
    return null;
}

$action = $_REQUEST['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'add' : 'list');
if (in_array($action, ['add', 'edit', 'toggle_stock', 'toggle_shop_status'], true)) {
    unifood_require_api_auth(['seller', 'vendor', 'admin', 'superadmin']);
}

// Helper: Auto open/close stalls that opted into operating-hours auto_schedule
function unifood_sync_auto_schedule(PDO $pdo): void {
    try {
        date_default_timezone_set('Asia/Kuala_Lumpur');
        $nowHm = date('H:i');
        $rows = $pdo->query("SELECT id, opening_time, closing_time, COALESCE(is_open, true) AS is_open FROM sellers WHERE COALESCE(auto_schedule, false) = true")->fetchAll();
        $upd = $pdo->prepare("UPDATE sellers SET is_open = :o WHERE id = :id");
        foreach ($rows as $r) {
            $openT = trim((string)($r['opening_time'] ?? '08:00'));
            $closeT = trim((string)($r['closing_time'] ?? '22:00'));
            $shouldBeOpen = ($openT <= $closeT)
                ? ($nowHm >= $openT && $nowHm < $closeT)
                : ($nowHm >= $openT || $nowHm < $closeT);
            if ((bool)$r['is_open'] !== $shouldBeOpen) {
                $upd->execute(['o' => $shouldBeOpen ? 'true' : 'false', 'id' => (int)$r['id']]);
            }
        }
    } catch (Throwable $e) {
        // Ignore if columns not yet migrated
    }
}

function sanitizeAddonsJson($raw): string {
    if (!is_string($raw) || trim($raw) === '') return '[]';
    $dec = json_decode($raw, true);
    if (!is_array($dec)) return '[]';
    $clean = [];
    foreach ($dec as $a) {
        if (!is_array($a)) continue;
        $nm = trim((string)($a['name'] ?? ''));
        if ($nm === '') continue;
        $pr = max(0.00, round((float)($a['price'] ?? 0), 2));
        $clean[] = ['name' => mb_substr($nm, 0, 80), 'price' => $pr];
    }
    return json_encode($clean);
}

// 1. LIST MENU ITEMS
if ($action === 'list') {
    if (!$pdo) {
        echo json_encode(['success' => false, 'items' => []]);
        exit;
    }

    unifood_sync_auto_schedule($pdo);

    $sellerFilter = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : null;
    $stallFilter = isset($_GET['stall']) ? trim($_GET['stall']) : null;
    $includeClosed = !empty($_GET['include_closed']);

    try {
        $sql = '
            SELECT m.id, m.seller_id, m.name AS title, m.category, m.price, m.prep_mins AS "prepMins",
                   m.badge, m.description AS desc, m.is_available AS available,
                   COALESCE(m.stock_quantity, 50) AS quantity,
                   m.image_url AS "imageUrl",
                   COALESCE(m.addons_json, \'[]\') AS "addonsJson",
                   s.stall_name AS stall, s.campus_location,
                   COALESCE(s.is_open, true) AS shop_open,
                   COALESCE(s.prep_offset_mins, 0) AS "prepOffset"
            FROM menu_items m
            LEFT JOIN sellers s ON m.seller_id = s.id
        ';
        $where = [];
        $params = [];
        if (!$includeClosed) {
            $where[] = 'COALESCE(s.is_open, true) = true';
        }
        if ($sellerFilter) {
            $where[] = 'm.seller_id = :sid';
            $params['sid'] = $sellerFilter;
        } elseif ($stallFilter) {
            $where[] = 'lower(s.stall_name) LIKE lower(:stall)';
            $params['stall'] = '%' . $stallFilter . '%';
        }
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY m.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        // Ensure sellerId integer is present on each item
        foreach ($items as &$it) {
            $it['sellerId'] = isset($it['seller_id']) ? (int)$it['seller_id'] : null;
        }
        unset($it);

        echo json_encode(['success' => true, 'items' => $items]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'items' => []]);
    }
    exit;
}

// 2. ADD NEW DISH
if ($action === 'add') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'local');
    $price = floatval($_POST['price'] ?? 5.0);
    $prep = intval($_POST['prep_mins'] ?? 8);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 50;
    $badge = trim($_POST['badge'] ?? 'NEW ITEM');
    $desc = trim($_POST['description'] ?? 'Freshly prepared at campus stall.');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $addonsJson = sanitizeAddonsJson($_POST['addons_json'] ?? '[]');

    if ($title === '') {
        echo json_encode(['success' => false, 'error' => 'Dish name is required.']);
        exit;
    }

    // Determine current seller ID accurately (Super Admin can specify seller_id)
    $sellerId = 1;
    $isAdminUser = in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true);
    if ($isAdminUser && !empty($_POST['seller_id']) && is_numeric($_POST['seller_id'])) {
        $sellerId = intval($_POST['seller_id']);
    } elseif (!empty($_SESSION['seller_id'])) {
        $sellerId = intval($_SESSION['seller_id']);
    } elseif (!empty($_SESSION['user_id']) && strpos($_SESSION['user_id'], 'seller_') === 0) {
        $sellerId = intval(str_replace('seller_', '', $_SESSION['user_id']));
    }

    $stallName = 'Cafe Abang Mirul';
    $campusLocation = 'Main Campus';
    if (!empty($_SESSION['stall_name'])) {
        $stallName = $_SESSION['stall_name'];
    }
    if (!empty($_SESSION['campus_location'])) {
        $campusLocation = $_SESSION['campus_location'];
    }

    // Lookup seller record in database for exact stall identity
    if ($pdo && $sellerId) {
        try {
            $stmtS = $pdo->prepare('SELECT id, stall_name, campus_location FROM sellers WHERE id = :id');
            $stmtS->execute(['id' => $sellerId]);
            $sRow = $stmtS->fetch();
            if ($sRow) {
                $stallName = $sRow['stall_name'];
                $campusLocation = $sRow['campus_location'];
            }
        } catch (Throwable $e) {
            // fallback to session info
        }
    }

    // Process photo if uploaded
    $uploadedPath = processUploadedPhoto('photo', 'new_' . time());
    if ($uploadedPath) {
        $imageUrl = $uploadedPath;
    }

    $dbId = null;
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO menu_items (seller_id, name, category, price, prep_mins, badge, description, stock_quantity, image_url, addons_json, is_available)
                VALUES (:seller_id, :name, :category, :price, :prep, :badge, :desc, :qty, :img, :addons, true)
                RETURNING id
            ');
            $stmt->execute([
                'seller_id' => $sellerId,
                'name' => $title,
                'category' => $category,
                'price' => $price,
                'prep' => $prep,
                'badge' => $badge,
                'desc' => $desc,
                'qty' => $quantity,
                'img' => $imageUrl,
                'addons' => $addonsJson
            ]);
            $row = $stmt->fetch();
            $dbId = $row['id'] ?? null;
        } catch (Throwable $e) {
            // Error inserting to PostgreSQL
        }
    }

    // Live sync to Friend's food_delivery_system (MySQL 8 @ 10.242.97.71) with Outbox fallback
    if ($pdo && is_file(__DIR__ . '/db_sync.php')) {
        require_once __DIR__ . '/db_sync.php';
        @dispatchNodeSync('food_delivery_mysql', 'menu_added', 'Added dish: ' . $title, $pdo);
    }

    $uniqueId = $dbId ? ('db_' . $dbId) : ('custom_' . time());

    echo json_encode([
        'success' => true,
        'message' => 'Dish added successfully to campus menu!',
        'item' => [
            'id' => $uniqueId,
            'sellerId' => $sellerId,
            'title' => $title,
            'stall' => $stallName . ' · ' . $campusLocation,
            'category' => $category,
            'badge' => $badge,
            'price' => $price,
            'prepMins' => $prep,
            'quantity' => $quantity,
            'imageUrl' => $imageUrl,
            'addonsJson' => $addonsJson,
            'rating' => 5.0,
            'popularRank' => 1,
            'desc' => $desc,
            'available' => true
        ]
    ]);
    exit;
}

// 3. EDIT EXISTING DISH (Title, Price, Quantity/Stock, Description, Category, Photo)
if ($action === 'edit') {
    $dishId = trim($_POST['id'] ?? '');
    $rawId = str_replace('db_', '', $dishId);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'local');
    $price = floatval($_POST['price'] ?? 5.0);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 50;
    $badge = trim($_POST['badge'] ?? 'SPECIAL');
    $desc = trim($_POST['description'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $addonsJson = isset($_POST['addons_json']) ? sanitizeAddonsJson($_POST['addons_json']) : null;
    $available = filter_var($_POST['available'] ?? ($quantity > 0), FILTER_VALIDATE_BOOLEAN);

    if ($title === '') {
        echo json_encode(['success' => false, 'error' => 'Dish name is required.']);
        exit;
    }

    // Process photo if uploaded
    $uploadedPath = processUploadedPhoto('photo', $rawId ?: time());
    if ($uploadedPath) {
        $imageUrl = $uploadedPath;
    }

    if ($pdo && is_numeric($rawId)) {
        try {
            $stmt = $pdo->prepare('
                UPDATE menu_items
                SET name = :title,
                    category = :category,
                    price = :price,
                    stock_quantity = :quantity,
                    description = :desc,
                    badge = CASE WHEN :badge != \'\' THEN :badge ELSE badge END,
                    image_url = CASE WHEN :img != \'\' THEN :img ELSE image_url END,
                    addons_json = COALESCE(:addons, addons_json),
                    is_available = :avail
                WHERE id = :id
            ');
            $stmt->execute([
                'title' => $title,
                'category' => $category,
                'price' => $price,
                'quantity' => $quantity,
                'desc' => $desc,
                'badge' => $badge,
                'img' => $imageUrl,
                'addons' => $addonsJson,
                'avail' => ($available && $quantity > 0) ? 'true' : 'false',
                'id' => intval($rawId)
            ]);

            // Re-fetch updated image_url if updated from existing
            if ($imageUrl === '') {
                $stmtImg = $pdo->prepare('SELECT image_url FROM menu_items WHERE id = :id');
                $stmtImg->execute(['id' => intval($rawId)]);
                $row = $stmtImg->fetch();
                $imageUrl = $row['image_url'] ?? '';
            }
        } catch (Throwable $e) {
            // Ignore
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Dish updated successfully!',
        'item' => [
            'id' => $dishId,
            'title' => $title,
            'category' => $category,
            'price' => $price,
            'quantity' => $quantity,
            'badge' => $badge,
            'desc' => $desc,
            'imageUrl' => $imageUrl,
            'available' => ($available && $quantity > 0)
        ]
    ]);
    exit;
}

// 4. TOGGLE DISH AVAILABILITY (IN STOCK / SOLD OUT)
if ($action === 'toggle_stock') {
    $dishId = $_POST['id'] ?? '';
    $rawId = str_replace('db_', '', $dishId);
    $available = filter_var($_POST['available'] ?? true, FILTER_VALIDATE_BOOLEAN);

    if ($pdo && is_numeric($rawId)) {
        try {
            $stmt = $pdo->prepare('UPDATE menu_items SET is_available = :avail WHERE id = :id');
            $stmt->execute(['avail' => $available ? 'true' : 'false', 'id' => intval($rawId)]);
        } catch (Throwable $e) {
            // Ignore
        }
    }

    echo json_encode(['success' => true, 'available' => $available]);
    exit;
}

// 5. TOGGLE SHOP OPEN / CLOSED STATUS (persisted in PostgreSQL sellers.is_open)
if ($action === 'toggle_shop_status') {
    $isOpen = filter_var($_POST['is_open'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $isAdminUser = in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true);

    $targetSellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
    if ($isAdminUser && !empty($_POST['seller_id']) && is_numeric($_POST['seller_id'])) {
        $targetSellerId = (int)$_POST['seller_id'];
    }

    if (!$pdo) {
        echo json_encode(['success' => false, 'error' => 'Database unavailable.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare('UPDATE sellers SET is_open = :o WHERE id = :id RETURNING id, stall_name, is_open');
        $stmt->execute(['o' => $isOpen ? 'true' : 'false', 'id' => $targetSellerId]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'error' => 'Vendor stall not found.']);
            exit;
        }
        echo json_encode([
            'success' => true,
            'seller_id' => (int)$row['id'],
            'stall_name' => $row['stall_name'],
            'is_open' => (bool)$row['is_open']
        ]);
        // Queue/sync stall open/close status to MariaDB node
        if (is_file(__DIR__ . '/db_sync.php')) {
            require_once __DIR__ . '/db_sync.php';
            @dispatchNodeSync('deliveryfood_mariadb', 'shop_status', $row['stall_name'] . ' -> ' . ($row['is_open'] ? 'OPEN' : 'CLOSED'), $pdo);
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 6. GET ALL SHOPS OPEN/CLOSED STATUS
if ($action === 'shop_statuses') {
    if (!$pdo) {
        echo json_encode(['success' => true, 'sellers' => []]);
        exit;
    }
    try {
        $rows = $pdo->query('SELECT id, stall_name, COALESCE(is_open, true) AS is_open FROM sellers ORDER BY id DESC')->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['is_open'] = (bool)$r['is_open'];
        }
        unset($r);
        echo json_encode(['success' => true, 'sellers' => $rows]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'sellers' => [], 'error' => $e->getMessage()]);
    }
    exit;
}
