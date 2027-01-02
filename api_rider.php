<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/commission_helper.php';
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
    $pdo->exec("
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_speed VARCHAR(20) DEFAULT 'normal';
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS scheduled_for VARCHAR(80) DEFAULT NULL;
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_lat DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_lng DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS rider_lat DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS rider_lng DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE orders ADD COLUMN IF NOT EXISTS rider_loc_updated_at TIMESTAMP DEFAULT NULL;
        ALTER TABLE riders ADD COLUMN IF NOT EXISTS current_lat DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE riders ADD COLUMN IF NOT EXISTS current_lng DOUBLE PRECISION DEFAULT NULL;
        ALTER TABLE riders ADD COLUMN IF NOT EXISTS loc_updated_at TIMESTAMP DEFAULT NULL;
    ");
} catch (Throwable $e) {
    // Database connection fallback handled gracefully
}

// Resolve current rider ID
$riderId = 1;
if (!empty($_SESSION['rider_id'])) {
    $riderId = (int)$_SESSION['rider_id'];
} elseif (!empty($_SESSION['user_id']) && strpos($_SESSION['user_id'], 'rider_') === 0) {
    $riderId = (int)str_replace('rider_', '', $_SESSION['user_id']);
}

$action = $_REQUEST['action'] ?? 'list';
if ($action === 'vendor_status') {
    unifood_require_api_auth(['seller', 'vendor', 'admin', 'superadmin']);
} elseif (in_array($action, ['accept', 'pickup', 'deliver', 'toggle_duty', 'update_avatar', 'update_location'], true)) {
    unifood_require_api_auth(['rider', 'runner', 'admin', 'superadmin']);
}

// 0A. CUSTOMER LIVE ORDERS SYNC (returns real DB statuses + order_items for logged-in customer)
if ($action === 'my_orders') {
    if (!$pdo) {
        echo json_encode(['success' => true, 'orders' => []]);
        exit;
    }
    try {
        $uid = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 0;
        $fullName = trim((string)($_SESSION['full_name'] ?? ''));
        $where = [];
        $params = [];
        if ($uid > 0) { $where[] = 'o.user_id = :uid'; $params['uid'] = $uid; }
        if ($fullName !== '') { $where[] = 'lower(o.customer_name) = lower(:cn)'; $params['cn'] = $fullName; }
        if (empty($where)) {
            echo json_encode(['success' => true, 'orders' => []]);
            exit;
        }
        $st = $pdo->prepare("
            SELECT o.id, o.order_code, o.seller_id, o.rider_id, o.order_type, o.delivery_spot,
                   o.delivery_note, o.total_amount, o.delivery_fee, o.status, o.payment_method,
                   COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                   COALESCE(o.scheduled_for, '') AS scheduled_for,
                   o.customer_lat, o.customer_lng, o.rider_lat, o.rider_lng,
                   COALESCE(o.reject_reason, '') AS reject_reason,
                   o.customer_name, o.items_summary, COALESCE(o.stall_label, s.stall_name) AS stall_name,
                   r.rider_name, to_char(o.created_at, 'HH12:MI AM') AS created_time
            FROM orders o
            LEFT JOIN sellers s ON o.seller_id = s.id
            LEFT JOIN riders r ON o.rider_id = r.id
            WHERE " . implode(' OR ', $where) . "
            ORDER BY o.id DESC
            LIMIT 50
        ");
        $st->execute($params);
        $rows = $st->fetchAll();

        $orderIds = array_map(fn($x) => (int)$x['id'], $rows);
        $itemsByOrder = [];
        if (!empty($orderIds)) {
            $in = implode(',', $orderIds);
            $oi = $pdo->query("SELECT order_id, menu_item_id, item_name, quantity, unit_price FROM order_items WHERE order_id IN ($in) ORDER BY id ASC")->fetchAll();
            foreach ($oi as $it) {
                $itemsByOrder[(int)$it['order_id']][] = $it;
            }
        }
        foreach ($rows as &$r) {
            $r['items'] = $itemsByOrder[(int)$r['id']] ?? [];
        }
        unset($r);
        echo json_encode(['success' => true, 'orders' => $rows]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'orders' => [], 'error' => $e->getMessage()]);
        exit;
    }
}

// 0B. CUSTOMER CONFIRMS ORDER DELIVERED / RECEIVED
if ($action === 'customer_confirm') {
    $orderCode = trim($_POST['order_code'] ?? '');
    if (!$pdo || $orderCode === '') {
        echo json_encode(['success' => false, 'error' => 'Missing order code.']);
        exit;
    }
    try {
        $uid = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 0;
        $fullName = trim((string)($_SESSION['full_name'] ?? ''));
        $st = $pdo->prepare("SELECT id, user_id, customer_name, status FROM orders WHERE order_code = :oc LIMIT 1");
        $st->execute(['oc' => $orderCode]);
        $ord = $st->fetch();
        $isOwner = $ord && (
            ($uid > 0 && (int)($ord['user_id'] ?? 0) === $uid) ||
            ($fullName !== '' && strtolower(trim((string)($ord['customer_name'] ?? ''))) === strtolower($fullName))
        );
        if (!$isOwner) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Order not found for your account.']);
            exit;
        }
        $pdo->prepare("UPDATE orders SET status = 'completed' WHERE id = :id")->execute(['id' => (int)$ord['id']]);
        $commRes = unifood_apply_order_commission($pdo, $orderCode);
        echo json_encode([
            'success' => true,
            'order_code' => $orderCode,
            'status' => 'completed',
            'platform_commission' => $commRes['total_commission'] ?? 0.00
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($pdo) {
    try {
        $pdo->exec('ALTER TABLE orders ADD COLUMN IF NOT EXISTS customer_name VARCHAR(150)');
        $pdo->exec('ALTER TABLE orders ADD COLUMN IF NOT EXISTS items_summary TEXT');
        $pdo->exec('ALTER TABLE orders ADD COLUMN IF NOT EXISTS stall_label VARCHAR(150)');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wallets (
                wallet_key VARCHAR(120) PRIMARY KEY,
                owner_name VARCHAR(150) NOT NULL,
                role_type VARCHAR(40) NOT NULL,
                balance NUMERIC(10, 2) NOT NULL DEFAULT 0.00,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS wallet_transactions (
                id SERIAL PRIMARY KEY,
                wallet_key VARCHAR(120) NOT NULL,
                tx_type VARCHAR(40) NOT NULL,
                amount NUMERIC(10, 2) NOT NULL,
                description TEXT NOT NULL,
                order_code VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } catch (Throwable $e) {
        // Ignore if already exists
    }
}

// Distance + Speed-based delivery fee calculator (UTeM Durian Tunggal GPS coordinates)
// Supports 3 tiers: slower (-RM 1.00, min RM 1.00), normal (base), fast (+RM 2.50 priority)
function unifood_calculate_delivery_quote(string $stallLabel, string $destination, string $speed = 'normal', ?float $custLat = null, ?float $custLng = null): array {
    $coords = [
        // Drop-off destinations
        'FTMK'                      => ['lat' => 2.3145, 'lng' => 102.3218],
        'STEP'                      => ['lat' => 2.3132, 'lng' => 102.3195],
        'Kolej Kediaman Al-Jazari'  => ['lat' => 2.3168, 'lng' => 102.3215],
        'FTKEK'                     => ['lat' => 2.3118, 'lng' => 102.3252],
        'FTKE'                      => ['lat' => 2.3112, 'lng' => 102.3270],
        'FTKM'                      => ['lat' => 2.3105, 'lng' => 102.3292],
        'FTKIP'                     => ['lat' => 2.3095, 'lng' => 102.3315],
        'Kolej Kediaman Satria'     => ['lat' => 2.3090, 'lng' => 102.3135],
        'Kolej Kediaman Lestari'    => ['lat' => 2.3155, 'lng' => 102.3350],
        // Stall / Cafe origins
        'Cafe Abang Mirul'          => ['lat' => 2.3138, 'lng' => 102.3210],
        'LAPAU LAB'                 => ['lat' => 2.3138, 'lng' => 102.3210],
        'AL Baek Cafe'              => ['lat' => 2.3112, 'lng' => 102.3270],
        'ZUS Coffee Durian Tunggal' => ['lat' => 2.3125, 'lng' => 102.2830],
        "McDonald's Taman Buaya DT" => ['lat' => 2.2755, 'lng' => 102.2975],
    ];

    $s = strtolower($stallLabel);
    if (strpos($s, 'mcdonald') !== false || strpos($s, 'mcd') !== false) {
        $origin = $coords["McDonald's Taman Buaya DT"];
    } elseif (strpos($s, 'zus') !== false) {
        $origin = $coords['ZUS Coffee Durian Tunggal'];
    } elseif (strpos($s, 'baek') !== false || strpos($s, 'engineering') !== false) {
        $origin = $coords['AL Baek Cafe'];
    } elseif (strpos($s, 'lapau') !== false) {
        $origin = $coords['LAPAU LAB'];
    } else {
        $origin = $coords['Cafe Abang Mirul'];
    }

    if ($custLat !== null && $custLng !== null && abs($custLat) > 0.01 && abs($custLng) > 0.01) {
        $dest = ['lat' => $custLat, 'lng' => $custLng];
    } else {
        $dest = $coords[$destination] ?? $coords['Kolej Kediaman Satria'];
    }

    $dLat = deg2rad($dest['lat'] - $origin['lat']);
    $dLng = deg2rad($dest['lng'] - $origin['lng']);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($origin['lat'])) * cos(deg2rad($dest['lat'])) * sin($dLng / 2) ** 2;
    $straightKm = 2 * 6371 * atan2(sqrt($a), sqrt(1 - $a));
    $roadKm = max(0.4, round($straightKm * 1.35, 1));

    if ($roadKm <= 0.5)      $baseFee = 2.00;
    elseif ($roadKm <= 0.9)  $baseFee = 2.50;
    elseif ($roadKm <= 1.4)  $baseFee = 3.00;
    elseif ($roadKm <= 2.0)  $baseFee = 3.50;
    elseif ($roadKm <= 3.0)  $baseFee = 4.00;
    elseif ($roadKm <= 5.0)  $baseFee = 5.50;
    elseif ($roadKm <= 6.0)  $baseFee = 6.50;
    elseif ($roadKm <= 7.0)  $baseFee = 7.50;
    else                     $baseFee = 8.50;

    $normSpeed = strtolower(trim($speed));
    if (!in_array($normSpeed, ['slower', 'normal', 'fast'], true)) {
        $normSpeed = 'normal';
    }

    if ($normSpeed === 'slower') {
        $fee = max(1.00, round($baseFee - 1.00, 2));
        $speedLabel = 'Slower Delivery';
        $etaLabel = '30–45 mins';
    } elseif ($normSpeed === 'fast') {
        $fee = round($baseFee + 2.50, 2);
        $speedLabel = 'Fast Delivery';
        $etaLabel = '10–15 mins';
    } else {
        $fee = $baseFee;
        $speedLabel = 'Normal Delivery';
        $etaLabel = '18–25 mins';
    }

    return [
        'distance_km' => $roadKm,
        'base_fee'    => $baseFee,
        'fee'         => $fee,
        'speed'       => $normSpeed,
        'speed_label' => $speedLabel,
        'eta_label'   => $etaLabel,
        'origin'      => $origin,
        'dest'        => $dest,
    ];
}

// 0. CREATE NEW ORDER (from Student Checkout or Sync)
if ($action === 'create_order') {
    $sessRoleCreate = strtolower(trim((string)($_SESSION['role'] ?? '')));
    if (in_array($sessRoleCreate, ['seller', 'vendor', 'admin', 'superadmin'], true)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Vendor and Admin accounts are for business management only and cannot place customer orders.'
        ]);
        exit;
    }
    $orderCode = trim($_POST['order_code'] ?? '');
    $orderType = trim($_POST['order_type'] ?? 'delivery');
    $deliverySpot = trim($_POST['delivery_spot'] ?? 'Kolej Kediaman Satria');
    $deliveryNote = trim($_POST['delivery_note'] ?? '');
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $postedDeliveryFee = (float)($_POST['delivery_fee'] ?? 0.00);
    $customerName = trim($_POST['customer_name'] ?? 'Campus Student');
    $itemsSummary = trim($_POST['items_summary'] ?? 'Prepared campus meal package');
    $stallLabel = trim($_POST['stall_name'] ?? 'Cafe Abang Mirul');
    $postedUserId = trim($_POST['student_user_id'] ?? '');
    $isBackfill = !empty($_POST['is_backfill']);
    $vendorPayoutsJson = $_POST['vendor_payouts'] ?? '';
    $userId = is_numeric($postedUserId) ? (int)$postedUserId : (is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 1);

    $deliverySpeed = strtolower(trim((string)($_POST['delivery_speed'] ?? 'normal')));
    if (!in_array($deliverySpeed, ['slower', 'normal', 'fast'], true)) {
        $deliverySpeed = 'normal';
    }
    $scheduledFor = trim((string)($_POST['scheduled_for'] ?? ''));
    if (strlen($scheduledFor) > 80) {
        $scheduledFor = substr($scheduledFor, 0, 80);
    }

    $custLatRaw = $_POST['customer_lat'] ?? '';
    $custLngRaw = $_POST['customer_lng'] ?? '';
    $custLat = (is_numeric($custLatRaw) && abs((float)$custLatRaw) > 0.01) ? (float)$custLatRaw : null;
    $custLng = (is_numeric($custLngRaw) && abs((float)$custLngRaw) > 0.01) ? (float)$custLngRaw : null;

    // Server-side enforcement of distance + speed-based delivery fee (supports real customer GPS coords)
    $distanceKm = 0.0;
    if ($orderType === 'delivery') {
        $quote = unifood_calculate_delivery_quote($stallLabel, $deliverySpot, $deliverySpeed, $custLat, $custLng);
        $deliveryFee = $quote['fee'];
        $distanceKm = $quote['distance_km'];
        if (abs($postedDeliveryFee - $deliveryFee) > 0.001) {
            $totalAmount = max($deliveryFee, ($totalAmount - $postedDeliveryFee) + $deliveryFee);
        }
    } else {
        $deliveryFee = 0.00;
        $deliverySpeed = 'pickup';
    }

    if ($pdo && $orderCode !== '') {
        try {
            $stmtChk = $pdo->prepare('SELECT id FROM orders WHERE order_code = :code LIMIT 1');
            $stmtChk->execute(['code' => $orderCode]);
            $existing = $stmtChk->fetch();

            if (!$existing) {
                $cleanStallName = trim(explode('·', $stallLabel)[0]);
                $stmtS = $pdo->prepare('SELECT id, stall_name, COALESCE(is_open, true) AS is_open FROM sellers WHERE lower(stall_name) LIKE lower(:st) LIMIT 1');
                $stmtS->execute(['st' => '%' . ($cleanStallName !== '' ? $cleanStallName : $stallLabel) . '%']);
                $sRow = $stmtS->fetch();
                $sellerId = $sRow ? (int)$sRow['id'] : (stripos($stallLabel, 'baek') !== false ? 2 : 1);

                // Enforce shop open status BEFORE charging E-Wallet or creating the order
                if (!$isBackfill) {
                    $sellerIdsToCheck = [$sellerId];
                    $payoutCheck = json_decode($vendorPayoutsJson, true);
                    if (is_array($payoutCheck)) {
                        foreach ($payoutCheck as $vp) {
                            if (!empty($vp['seller_id']) && is_numeric($vp['seller_id'])) {
                                $sellerIdsToCheck[] = (int)$vp['seller_id'];
                            }
                        }
                    }
                    $orderItemsCheckRaw = $_POST['order_items'] ?? '';
                    $orderItemsCheck = is_string($orderItemsCheckRaw) && $orderItemsCheckRaw !== '' ? json_decode($orderItemsCheckRaw, true) : [];
                    if (is_array($orderItemsCheck) && !empty($orderItemsCheck)) {
                        $stItemSeller = $pdo->prepare('SELECT seller_id, name, COALESCE(stock_quantity, 50) AS stock_quantity, COALESCE(is_available, true) AS is_available FROM menu_items WHERE id = :mid LIMIT 1');
                        foreach ($orderItemsCheck as $oic) {
                            $rawMid = preg_replace('/^db_/', '', trim((string)($oic['menu_item_id'] ?? '')));
                            $reqQty = max(1, (int)($oic['quantity'] ?? 1));
                            if (is_numeric($rawMid) && (int)$rawMid > 0) {
                                $stItemSeller->execute(['mid' => (int)$rawMid]);
                                $itemRow = $stItemSeller->fetch();
                                if ($itemRow) {
                                    if (!empty($itemRow['seller_id'])) $sellerIdsToCheck[] = (int)$itemRow['seller_id'];
                                    if (empty($itemRow['is_available']) || (int)$itemRow['stock_quantity'] < $reqQty) {
                                        echo json_encode([
                                            'success' => false,
                                            'out_of_stock' => true,
                                            'error' => 'Sorry, "' . $itemRow['name'] . '" only has ' . max(0, (int)$itemRow['stock_quantity']) . ' left in stock.'
                                        ]);
                                        exit;
                                    }
                                }
                            }
                        }
                    }
                    $sellerIdsToCheck = array_values(array_unique(array_filter($sellerIdsToCheck, fn($v) => $v > 0)));
                    if (!empty($sellerIdsToCheck)) {
                        $inSellers = implode(',', array_map('intval', $sellerIdsToCheck));
                        $closedRow = $pdo->query("SELECT id, stall_name FROM sellers WHERE id IN ($inSellers) AND COALESCE(is_open, true) = false LIMIT 1")->fetch();
                        if ($closedRow) {
                            echo json_encode([
                                'success' => false,
                                'shop_closed' => true,
                                'seller_id' => (int)$closedRow['id'],
                                'stall_name' => $closedRow['stall_name'],
                                'error' => 'Sorry, ' . $closedRow['stall_name'] . ' is currently closed and not accepting orders.'
                            ]);
                            exit;
                        }
                    }
                }

                $sessRoleOrder = strtolower(trim($_SESSION['role'] ?? ''));
                if ($sessRoleOrder === 'admin' || $sessRoleOrder === 'superadmin') {
                    $rawAdminUid = (string)($_SESSION['user_id'] ?? '1');
                    $studentWalletKey = strpos($rawAdminUid, 'admin_') === 0 ? $rawAdminUid : ('admin_' . $rawAdminUid);
                    $defaultStartBal = 999.00;
                    $walletRoleType = 'admin';
                } else {
                    $studentWalletKey = 'student_' . ($postedUserId !== '' ? $postedUserId : '1');
                    $defaultStartBal = 50.00;
                    $walletRoleType = 'student';
                }
                $newStudentBalance = $defaultStartBal;

                if (!$isBackfill) {
                    // 1. Ensure Buyer E-Wallet exists
                    $stmtW = $pdo->prepare('SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1');
                    $stmtW->execute(['k' => $studentWalletKey]);
                    $wRow = $stmtW->fetch();
                    if (!$wRow) {
                        $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, :rt, :bal)')
                            ->execute(['k' => $studentWalletKey, 'n' => $customerName, 'rt' => $walletRoleType, 'bal' => $defaultStartBal]);
                        $pdo->prepare('INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description) VALUES (:k, \'topup\', :bal, \'UniFood E-Wallet Starter Credit\')')
                            ->execute(['k' => $studentWalletKey, 'bal' => $defaultStartBal]);
                        $curStudentBalance = $defaultStartBal;
                    } else {
                        $curStudentBalance = (float)$wRow['balance'];
                    }

                    // Check sufficient Student E-Wallet balance
                    if ($curStudentBalance < $totalAmount) {
                        echo json_encode([
                            'success' => false,
                            'insufficient_wallet' => true,
                            'balance' => $curStudentBalance,
                            'error' => 'Insufficient UniFood E-Wallet balance (RM ' . number_format($curStudentBalance, 2) . '). Please top up your E-Wallet first!'
                        ]);
                        exit;
                    }

                    // 2. Deduct total order amount from Student E-Wallet
                    $stmtDed = $pdo->prepare('UPDATE wallets SET balance = balance - :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance');
                    $stmtDed->execute(['amt' => $totalAmount, 'k' => $studentWalletKey]);
                    $newStudentBalance = (float)$stmtDed->fetchColumn();

                    $pdo->prepare('INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, \'payment\', :amt, :desc, :code)')
                        ->execute([
                            'k' => $studentWalletKey,
                            'amt' => -$totalAmount,
                            'desc' => 'Paid via UniFood E-Wallet · Order #' . $orderCode . ' (' . $itemsSummary . ')',
                            'code' => $orderCode
                        ]);

                    // 3. Automatically transfer food payment directly into Vendor's UniFood E-Wallet
                    $payoutList = json_decode($vendorPayoutsJson, true);
                    if (!is_array($payoutList) || empty($payoutList)) {
                        $actualDeliveryFee = ($orderType === 'delivery') ? $deliveryFee : 0.00;
                        $vendorFoodAmount = max(0.00, $totalAmount - $actualDeliveryFee);
                        $payoutList = [
                            [
                                'seller_id' => $sellerId,
                                'stall_name' => $sellerId === 2 ? 'AL Baek Cafe' : 'Cafe Abang Mirul',
                                'amount' => $vendorFoodAmount
                            ]
                        ];
                    }

                    foreach ($payoutList as $vp) {
                        $vSid = (int)($vp['seller_id'] ?? $sellerId);
                        if ($vSid <= 0) $vSid = 1;
                        $vStallName = $vp['stall_name'] ?? ($vSid === 2 ? 'AL Baek Cafe' : 'Cafe Abang Mirul');
                        $vAmt = (float)($vp['amount'] ?? 0);
                        if ($vAmt <= 0) continue;

                        $vendorWalletKey = 'seller_' . $vSid;
                        $stmtVW = $pdo->prepare('SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1');
                        $stmtVW->execute(['k' => $vendorWalletKey]);
                        if (!$stmtVW->fetch()) {
                            $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, \'seller\', 0.00)')
                                ->execute(['k' => $vendorWalletKey, 'n' => $vStallName . ' (Vendor E-Wallet)']);
                        }

                        $pdo->prepare('UPDATE wallets SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k')
                            ->execute(['amt' => $vAmt, 'k' => $vendorWalletKey]);

                        $pdo->prepare('INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, \'vendor_payout\', :amt, :desc, :code)')
                            ->execute([
                                'k' => $vendorWalletKey,
                                'amt' => $vAmt,
                                'desc' => 'Auto-Transfer from Customer (' . $customerName . ') · Order #' . $orderCode,
                                'code' => $orderCode
                            ]);
                    }
                }

                $stmtIns = $pdo->prepare("
                    INSERT INTO orders (
                        order_code, user_id, seller_id, order_type,
                        delivery_spot, delivery_note, total_amount, delivery_fee,
                        delivery_speed, scheduled_for, customer_lat, customer_lng,
                        status, payment_method, customer_name, items_summary, stall_label
                    ) VALUES (
                        :code, :uid, :sid, :otype,
                        :spot, :note, :total, :fee,
                        :dspeed, :sched, :clat, :clng,
                        'preparing', 'UniFood E-Wallet', :cname, :items, :stall
                    ) RETURNING id
                ");
                $stmtIns->execute([
                    'code' => $orderCode,
                    'uid' => $userId,
                    'sid' => $sellerId,
                    'otype' => $orderType,
                    'spot' => $deliverySpot,
                    'note' => $deliveryNote,
                    'total' => $totalAmount,
                    'fee' => $orderType === 'delivery' ? $deliveryFee : 0.00,
                    'dspeed' => $deliverySpeed,
                    'sched' => $scheduledFor !== '' ? $scheduledFor : null,
                    'clat' => $custLat,
                    'clng' => $custLng,
                    'cname' => $customerName,
                    'items' => $itemsSummary,
                    'stall' => $stallLabel
                ]);
                $newId = $stmtIns->fetchColumn();

                // 3. Persist normalized line items into `order_items` table
                $orderItemsRaw = $_POST['order_items'] ?? '';
                $orderItemsArr = is_string($orderItemsRaw) && $orderItemsRaw !== '' ? json_decode($orderItemsRaw, true) : [];
                if (is_array($orderItemsArr) && !empty($orderItemsArr)) {
                    $stChkMenu = $pdo->prepare('SELECT id FROM menu_items WHERE id = :mid LIMIT 1');
                    $stFindByName = $pdo->prepare('SELECT id FROM menu_items WHERE lower(name) = lower(:nm) LIMIT 1');
                    $stInsItem = $pdo->prepare('
                        INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, unit_price, special_notes)
                        VALUES (:oid, :mid, :name, :qty, :price, :notes)
                    ');
                    foreach ($orderItemsArr as $oi) {
                        $itemName = trim((string)($oi['item_name'] ?? 'Campus Meal'));
                        $qty = max(1, (int)($oi['quantity'] ?? 1));
                        $unitPrice = (float)($oi['unit_price'] ?? 0);
                        $notes = trim((string)($oi['special_notes'] ?? ''));

                        $resolvedMenuId = null;
                        $rawMid = preg_replace('/^db_/', '', trim((string)($oi['menu_item_id'] ?? '')));
                        if (is_numeric($rawMid) && (int)$rawMid > 0) {
                            $stChkMenu->execute(['mid' => (int)$rawMid]);
                            if ($stChkMenu->fetchColumn()) {
                                $resolvedMenuId = (int)$rawMid;
                            }
                        }
                        if ($resolvedMenuId === null && $itemName !== '') {
                            $stFindByName->execute(['nm' => $itemName]);
                            $foundId = $stFindByName->fetchColumn();
                            if ($foundId) {
                                $resolvedMenuId = (int)$foundId;
                            }
                        }

                        $stInsItem->execute([
                            'oid' => $newId,
                            'mid' => $resolvedMenuId,
                            'name' => $itemName,
                            'qty' => $qty,
                            'price' => $unitPrice,
                            'notes' => $notes !== '' ? $notes : null
                        ]);

                        // Auto-decrement dish stock & mark Sold Out if stock hits 0
                        if ($resolvedMenuId !== null && !$isBackfill) {
                            $pdo->prepare("
                                UPDATE menu_items
                                SET stock_quantity = GREATEST(0, COALESCE(stock_quantity, 50) - :q),
                                    is_available = CASE WHEN GREATEST(0, COALESCE(stock_quantity, 50) - :q) <= 0 THEN FALSE ELSE is_available END
                                WHERE id = :mid
                            ")->execute(['q' => $qty, 'mid' => $resolvedMenuId]);
                        }
                    }
                }

                // Live sync to Friend's DB_orderfood (MS SQL Server @ 10.242.97.69) with Outbox fallback
                if (is_file(__DIR__ . '/db_sync.php')) {
                    require_once __DIR__ . '/db_sync.php';
                    @dispatchNodeSync('orderfood_mssql', 'order_created', 'Order #' . $orderCode, $pdo);
                }

                echo json_encode([
                    'success' => true,
                    'order_id' => $newId,
                    'order_code' => $orderCode,
                    'delivery_fee' => $deliveryFee,
                    'distance_km' => $distanceKm,
                    'total_amount' => $totalAmount,
                    'student_wallet_balance' => $newStudentBalance
                ]);
                exit;
            }
            echo json_encode(['success' => true, 'order_id' => $existing['id'], 'order_code' => $orderCode, 'existing' => true]);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => true, 'order_code' => $orderCode]);
    exit;
}

// 1. LIST RIDER ORDERS & JOBS
if ($action === 'list') {
    $availableJobs = [];
    $activeDeliveries = [];
    $completedDeliveries = [];
    $earnings = 0.00;
    $isOnline = true;

    if ($pdo) {
        try {
            // Fetch rider profile info
            $stmtR = $pdo->prepare('SELECT earnings_today, total_delivered, is_online FROM riders WHERE id = :rid OR user_id = :rid LIMIT 1');
            $stmtR->execute(['rid' => $riderId]);
            $rProfile = $stmtR->fetch();
            if ($rProfile) {
                $earnings = (float)($rProfile['earnings_today'] ?? 0.00);
                $isOnline = (bool)($rProfile['is_online'] ?? true);
            }

            // Available jobs: delivery orders not yet claimed by any rider (Fast Priority shown first!)
            $stmtAvail = $pdo->query("
                SELECT o.id, o.order_code, o.order_type, o.delivery_spot, o.delivery_note, 
                       o.total_amount, COALESCE(o.delivery_fee, 2.00) AS delivery_fee,
                       COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                       COALESCE(o.scheduled_for, '') AS scheduled_for,
                       o.customer_lat, o.customer_lng,
                       o.status, o.payment_method, to_char(o.created_at, 'HH12:MI AM') as placed_at,
                       COALESCE(o.stall_label, s.stall_name, 'Cafe Abang Mirul') AS stall_name,
                       COALESCE(s.campus_location, 'Main Campus') AS campus_location,
                       COALESCE(o.customer_name, u.full_name, 'Campus Student') AS customer_name,
                       COALESCE(o.items_summary, 'Prepared campus meal package') AS items_summary
                FROM orders o
                LEFT JOIN sellers s ON o.seller_id = s.id
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.order_type = 'delivery' 
                  AND (o.rider_id IS NULL OR o.rider_id = 0)
                  AND o.status IN ('ready', 'preparing', 'received')
                ORDER BY o.id DESC
            ");
            $availableJobs = $stmtAvail->fetchAll();

            // Active deliveries assigned to this rider
            $stmtActive = $pdo->prepare("
                SELECT o.id, o.order_code, o.order_type, o.delivery_spot, o.delivery_note, 
                       o.total_amount, COALESCE(o.delivery_fee, 2.00) AS delivery_fee,
                       COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                       COALESCE(o.scheduled_for, '') AS scheduled_for,
                       o.customer_lat, o.customer_lng, o.rider_lat, o.rider_lng,
                       o.status, o.payment_method, to_char(o.created_at, 'HH12:MI AM') as placed_at,
                       COALESCE(o.stall_label, s.stall_name, 'Cafe Abang Mirul') AS stall_name,
                       COALESCE(s.campus_location, 'Main Campus') AS campus_location,
                       COALESCE(o.customer_name, u.full_name, 'Campus Student') AS customer_name,
                       COALESCE(o.items_summary, 'Prepared campus meal package') AS items_summary
                FROM orders o
                LEFT JOIN sellers s ON o.seller_id = s.id
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.rider_id = :rid 
                  AND o.status IN ('delivering', 'ready', 'preparing', 'received')
                ORDER BY o.id DESC
            ");
            $stmtActive->execute(['rid' => $riderId]);
            $activeDeliveries = $stmtActive->fetchAll();

            // Completed deliveries for this rider
            $stmtComp = $pdo->prepare("
                SELECT o.id, o.order_code, o.delivery_spot, o.total_amount, 
                       COALESCE(o.delivery_fee, 2.00) AS delivery_fee, o.status,
                       to_char(o.created_at, 'HH12:MI AM') as placed_at,
                       COALESCE(o.stall_label, s.stall_name, 'Cafe Abang Mirul') AS stall_name,
                       COALESCE(s.campus_location, 'Main Campus') AS campus_location,
                       COALESCE(o.customer_name, u.full_name, 'Campus Student') AS customer_name,
                       COALESCE(o.items_summary, 'Prepared campus meal package') AS items_summary
                FROM orders o
                LEFT JOIN sellers s ON o.seller_id = s.id
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.rider_id = :rid AND o.status = 'completed'
                ORDER BY o.id DESC
                LIMIT 15
            ");
            $stmtComp->execute(['rid' => $riderId]);
            $completedDeliveries = $stmtComp->fetchAll();

        } catch (Throwable $e) {
            // fallback
        }
    }

    echo json_encode([
        'success' => true,
        'rider_id' => $riderId,
        'is_online' => $isOnline,
        'earnings' => $earnings,
        'available' => $availableJobs,
        'active' => $activeDeliveries,
        'completed' => $completedDeliveries
    ]);
    exit;
}

// 1B. VENDOR UPDATES ORDER STATUS (e.g., preparing -> ready -> completed)
if ($action === 'vendor_status') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $newStatus = trim($_POST['status'] ?? 'ready');

    if ($pdo && $orderCode !== '') {
        try {
            $stmt = $pdo->prepare('UPDATE orders SET status = :st WHERE order_code = :code');
            $stmt->execute(['st' => $newStatus, 'code' => $orderCode]);
            $commRes = null;
            if (in_array(strtolower($newStatus), ['completed', 'delivered'], true)) {
                $commRes = unifood_apply_order_commission($pdo, $orderCode);
            }
            echo json_encode([
                'success' => true,
                'order_code' => $orderCode,
                'status' => $newStatus,
                'platform_commission' => $commRes['total_commission'] ?? 0.00
            ]);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => true, 'order_code' => $orderCode, 'status' => $newStatus]);
    exit;
}

// 2. ACCEPT DELIVERY JOB (Only allowed once vendor has marked order as 'ready')
if ($action === 'accept') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $orderId = intval($_POST['order_id'] ?? 0);

    if ($pdo && ($orderCode !== '' || $orderId > 0)) {
        try {
            $stmtChk = $pdo->prepare('SELECT status FROM orders WHERE (order_code = :code OR id = :id) LIMIT 1');
            $stmtChk->execute(['code' => $orderCode, 'id' => $orderId]);
            $ordRow = $stmtChk->fetch();
            if ($ordRow && $ordRow['status'] !== 'ready') {
                echo json_encode([
                    'success' => false,
                    'error' => 'Vendor has not marked this order as Ready yet! Please wait for the stall to finish preparing the meal.'
                ]);
                exit;
            }

            $stmt = $pdo->prepare('
                UPDATE orders 
                SET rider_id = :rid 
                WHERE (order_code = :code OR id = :id) AND (rider_id IS NULL OR rider_id = 0) AND status = \'ready\'
            ');
            $stmt->execute(['rid' => $riderId, 'code' => $orderCode, 'id' => $orderId]);
            echo json_encode(['success' => true, 'message' => 'Job accepted! Head to stall for pickup.']);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => true, 'message' => 'Job accepted (client mode)']);
    exit;
}

// 3. PICK UP ORDER FROM STALL (Only allowed when status is 'ready')
if ($action === 'pickup') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $orderId = intval($_POST['order_id'] ?? 0);

    if ($pdo && ($orderCode !== '' || $orderId > 0)) {
        try {
            $stmtChk = $pdo->prepare('SELECT status FROM orders WHERE (order_code = :code OR id = :id) LIMIT 1');
            $stmtChk->execute(['code' => $orderCode, 'id' => $orderId]);
            $ordRow = $stmtChk->fetch();
            if ($ordRow && !in_array($ordRow['status'], ['ready', 'delivering'], true)) {
                echo json_encode([
                    'success' => false,
                    'error' => 'Cannot pick up yet! Wait for the vendor to mark this order as Ready.'
                ]);
                exit;
            }

            $stmt = $pdo->prepare('
                UPDATE orders 
                SET status = \'delivering\', rider_id = :rid
                WHERE (order_code = :code OR id = :id)
            ');
            $stmt->execute(['code' => $orderCode, 'id' => $orderId, 'rid' => $riderId]);
            echo json_encode(['success' => true, 'message' => 'Order picked up! Now on the way to student.']);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => true, 'message' => 'Order in transit']);
    exit;
}

// 3B. RIDER LIVE GPS LOCATION UPDATE (Broadcasted every few seconds while out for delivery)
if ($action === 'update_location') {
    $lat = isset($_POST['lat']) && is_numeric($_POST['lat']) ? (float)$_POST['lat'] : null;
    $lng = isset($_POST['lng']) && is_numeric($_POST['lng']) ? (float)$_POST['lng'] : null;
    $orderCode = trim((string)($_POST['order_code'] ?? ''));

    if ($lat === null || $lng === null || abs($lat) < 0.01 || abs($lng) < 0.01) {
        echo json_encode(['success' => false, 'error' => 'Invalid GPS coordinates.']);
        exit;
    }

    if ($pdo) {
        try {
            $pdo->prepare('
                UPDATE riders
                SET current_lat = :lat, current_lng = :lng, loc_updated_at = CURRENT_TIMESTAMP
                WHERE id = :rid OR user_id = :rid
            ')->execute(['lat' => $lat, 'lng' => $lng, 'rid' => $riderId]);

            if ($orderCode !== '') {
                $pdo->prepare("
                    UPDATE orders
                    SET rider_lat = :lat, rider_lng = :lng, rider_loc_updated_at = CURRENT_TIMESTAMP
                    WHERE order_code = :code AND status = 'delivering'
                ")->execute(['lat' => $lat, 'lng' => $lng, 'code' => $orderCode]);
            } else {
                $pdo->prepare("
                    UPDATE orders
                    SET rider_lat = :lat, rider_lng = :lng, rider_loc_updated_at = CURRENT_TIMESTAMP
                    WHERE rider_id = :rid AND status = 'delivering'
                ")->execute(['lat' => $lat, 'lng' => $lng, 'rid' => $riderId]);
            }

            echo json_encode(['success' => true, 'lat' => $lat, 'lng' => $lng, 'updated_at' => date('h:i:s A')]);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit;
}

// 3C. LIVE RIDER TRACKING TELEMETRY (Customer / Admin / Rider polls this for live map)
if ($action === 'track_order') {
    $orderCode = trim((string)($_REQUEST['order_code'] ?? ''));
    if (!$pdo || $orderCode === '') {
        echo json_encode(['success' => false, 'error' => 'Missing order code.']);
        exit;
    }

    try {
        $st = $pdo->prepare("
            SELECT o.id, o.order_code, o.user_id, o.rider_id, o.order_type, o.status,
                   o.delivery_spot, o.delivery_note, COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                   COALESCE(o.scheduled_for, '') AS scheduled_for,
                   o.customer_name, COALESCE(o.stall_label, s.stall_name, 'Cafe Abang Mirul') AS stall_name,
                   o.customer_lat, o.customer_lng,
                   COALESCE(o.rider_lat, r.current_lat) AS live_rider_lat,
                   COALESCE(o.rider_lng, r.current_lng) AS live_rider_lng,
                   COALESCE(o.rider_loc_updated_at, r.loc_updated_at) AS live_loc_ts,
                   COALESCE(r.rider_name, 'Campus Runner') AS rider_name,
                   COALESCE(r.vehicle_plate, 'UTeM Runner') AS vehicle_plate,
                   COALESCE(r.phone, '') AS rider_phone,
                   EXTRACT(EPOCH FROM (NOW() - COALESCE(o.created_at, NOW())))::int AS age_secs
            FROM orders o
            LEFT JOIN sellers s ON o.seller_id = s.id
            LEFT JOIN riders r ON o.rider_id = r.id
            WHERE o.order_code = :code
            LIMIT 1
        ");
        $st->execute(['code' => $orderCode]);
        $ord = $st->fetch();
        if (!$ord) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Order not found.']);
            exit;
        }

        // Verify caller is authorized (Admin, assigned Rider, or owning Customer)
        $sessRole = strtolower(trim((string)($_SESSION['role'] ?? '')));
        $isAdmin = in_array($sessRole, ['admin', 'superadmin'], true);
        $isRider = in_array($sessRole, ['rider', 'runner'], true);
        $uid = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 0;
        $fullName = trim((string)($_SESSION['full_name'] ?? ''));
        $isOwner = ($uid > 0 && (int)($ord['user_id'] ?? 0) === $uid)
            || ($fullName !== '' && strtolower(trim((string)$ord['customer_name'])) === strtolower($fullName));

        if (!$isAdmin && !$isRider && !$isOwner) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Not authorized to track this order.']);
            exit;
        }

        $cLat = $ord['customer_lat'] !== null ? (float)$ord['customer_lat'] : null;
        $cLng = $ord['customer_lng'] !== null ? (float)$ord['customer_lng'] : null;
        $quote = unifood_calculate_delivery_quote(
            (string)$ord['stall_name'],
            (string)($ord['delivery_spot'] ?: 'Kolej Kediaman Satria'),
            (string)($ord['delivery_speed'] ?: 'normal'),
            $cLat,
            $cLng
        );
        $origin = $quote['origin'];
        $dest   = $quote['dest'];

        $stLow = strtolower((string)$ord['status']);
        $hasRealGps = ($ord['live_rider_lat'] !== null && $ord['live_rider_lng'] !== null);
        $gpsSource = 'live_gps';
        if ($stLow === 'completed' || $stLow === 'delivered') {
            $rLat = $dest['lat'];
            $rLng = $dest['lng'];
            $gpsSource = 'delivered';
        } elseif ($hasRealGps && $stLow === 'delivering') {
            $rLat = (float)$ord['live_rider_lat'];
            $rLng = (float)$ord['live_rider_lng'];
        } elseif ($stLow === 'delivering') {
            // Smooth live route estimation until rider's phone/browser sends first GPS ping
            $phase = (time() % 120) / 120.0;
            $progress = 0.20 + ($phase * 0.65);
            $rLat = $origin['lat'] + ($dest['lat'] - $origin['lat']) * $progress;
            $rLng = $origin['lng'] + ($dest['lng'] - $origin['lng']) * $progress;
            $gpsSource = 'route_estimate';
        } else {
            $rLat = $origin['lat'];
            $rLng = $origin['lng'];
            $gpsSource = 'at_stall';
        }

        // Remaining road distance from rider to customer drop-off
        $dLat = deg2rad($dest['lat'] - $rLat);
        $dLng = deg2rad($dest['lng'] - $rLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($rLat)) * cos(deg2rad($dest['lat'])) * sin($dLng / 2) ** 2;
        $remKm = round(2 * 6371 * atan2(sqrt($a), sqrt(1 - $a)) * 1.35, 2);
        if ($stLow === 'completed' || $stLow === 'delivered') $remKm = 0.0;
        $etaMins = ($stLow === 'completed' || $stLow === 'delivered') ? 0 : max(2, (int)ceil($remKm * 3.8));

        echo json_encode([
            'success'          => true,
            'order_code'       => $ord['order_code'],
            'status'           => $stLow,
            'stall_name'       => $ord['stall_name'],
            'delivery_spot'    => $ord['delivery_spot'],
            'delivery_speed'   => $ord['delivery_speed'],
            'scheduled_for'    => $ord['scheduled_for'],
            'rider_name'       => $ord['rider_name'],
            'vehicle_plate'    => $ord['vehicle_plate'],
            'rider_phone'      => $ord['rider_phone'],
            'origin'           => $origin,
            'destination'      => $dest,
            'customer_has_gps' => ($cLat !== null && $cLng !== null),
            'rider'            => ['lat' => $rLat, 'lng' => $rLng],
            'gps_source'       => $gpsSource,
            'remaining_km'     => $remKm,
            'eta_mins'         => $etaMins,
            'updated_at'       => $ord['live_loc_ts'] ? date('h:i:s A', strtotime((string)$ord['live_loc_ts'])) : date('h:i:s A'),
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// 4. COMPLETE DELIVERY (Automatically transfers delivery fee into Rider's UniFood E-Wallet)
if ($action === 'deliver') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $orderId = intval($_POST['order_id'] ?? 0);
    $feeAmount = 2.00;

    if ($pdo && ($orderCode !== '' || $orderId > 0)) {
        try {
            $stmtOrd = $pdo->prepare('SELECT order_code, COALESCE(delivery_fee, 2.00) AS delivery_fee, customer_name FROM orders WHERE (order_code = :code OR id = :id) LIMIT 1');
            $stmtOrd->execute(['code' => $orderCode, 'id' => $orderId]);
            $ordInfo = $stmtOrd->fetch();
            if ($ordInfo) {
                $feeAmount = (float)($ordInfo['delivery_fee'] ?? 2.00);
                if ($feeAmount <= 0) $feeAmount = 2.00;
                if ($orderCode === '') $orderCode = $ordInfo['order_code'];
            }

            $stmt = $pdo->prepare('
                UPDATE orders 
                SET status = \'completed\' 
                WHERE (order_code = :code OR id = :id)
            ');
            $stmt->execute(['code' => $orderCode, 'id' => $orderId]);

            // 1. Add delivery fee to rider earnings_today
            $stmtR = $pdo->prepare('
                UPDATE riders 
                SET earnings_today = earnings_today + :fee, total_delivered = total_delivered + 1
                WHERE id = :rid OR user_id = :rid
            ');
            $stmtR->execute(['fee' => $feeAmount, 'rid' => $riderId]);

            // 2. Automatically transfer delivery fee into Rider's UniFood E-Wallet
            $riderWalletKey = 'rider_' . $riderId;
            $stmtRW = $pdo->prepare('SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1');
            $stmtRW->execute(['k' => $riderWalletKey]);
            if (!$stmtRW->fetch()) {
                $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, \'Muhammad Alif (Rider E-Wallet)\', \'rider\', 0.00)')
                    ->execute(['k' => $riderWalletKey]);
            }

            $stmtUpdRW = $pdo->prepare('UPDATE wallets SET balance = balance + :fee, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance');
            $stmtUpdRW->execute(['fee' => $feeAmount, 'k' => $riderWalletKey]);
            $newRiderWalletBalance = (float)$stmtUpdRW->fetchColumn();

            $pdo->prepare('INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, \'rider_payout\', :fee, :desc, :code)')
                ->execute([
                    'k' => $riderWalletKey,
                    'fee' => $feeAmount,
                    'desc' => 'Automatic Delivery Fee Transfer · Order #' . $orderCode,
                    'code' => $orderCode
                ]);

            // 3. Automatically deduct 10% platform commission from every vendor on this delivered order
            $commRes = unifood_apply_order_commission($pdo, $orderCode);

            echo json_encode([
                'success' => true,
                'message' => 'Order delivered! +RM ' . number_format($feeAmount, 2) . ' automatically transferred to your UniFood E-Wallet.',
                'fee_transferred' => $feeAmount,
                'rider_wallet_balance' => $newRiderWalletBalance,
                'platform_commission' => $commRes['total_commission'] ?? 0.00
            ]);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => true, 'message' => 'Order completed']);
    exit;
}

// 5. TOGGLE ONLINE / OFFLINE DUTY
if ($action === 'toggle_duty') {
    $isOnline = filter_var($_POST['online'] ?? true, FILTER_VALIDATE_BOOLEAN);
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('UPDATE riders SET is_online = :online WHERE id = :rid OR user_id = :rid');
            $stmt->execute(['online' => $isOnline ? 'true' : 'false', 'rid' => $riderId]);
        } catch (Throwable $e) {
            // Ignore
        }
    }
    echo json_encode(['success' => true, 'is_online' => $isOnline]);
    exit;
}

// 6. UPLOAD / UPDATE RIDER PROFILE PICTURE
if ($action === 'update_avatar') {
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $avatarUrl = trim($_POST['avatar_url'] ?? '');

    // Check if file uploaded
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['avatar']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($ext, $allowed)) {
            $filename = 'rider_' . $riderId . '_' . time() . '.' . $ext;
            $targetPath = $uploadDir . '/' . $filename;
            if (move_uploaded_file($tmpName, $targetPath)) {
                $avatarUrl = 'uploads/' . $filename;
            }
        }
    }

    $isRemove = isset($_POST['remove']) && ($_POST['remove'] === 'true' || $_POST['remove'] === '1');
    if ($isRemove) {
        $avatarUrl = null;
    } elseif ($avatarUrl === '') {
        echo json_encode(['success' => false, 'error' => 'Please select a photo or enter an image URL.']);
        exit;
    }

    if ($pdo) {
        try {
            $stmt = $pdo->prepare('UPDATE riders SET avatar_url = :url WHERE id = :rid OR user_id = :rid');
            $stmt->execute(['url' => $avatarUrl, 'rid' => $riderId]);

            $stmt2 = $pdo->prepare('UPDATE users SET avatar_url = :url WHERE lower(role) = \'rider\' OR email = (SELECT email FROM riders WHERE id = :rid)');
            $stmt2->execute(['url' => $avatarUrl, 'rid' => $riderId]);

            $stmt3 = $pdo->prepare('UPDATE user_profiles SET avatar_url = :url, updated_at = CURRENT_TIMESTAMP WHERE profile_key = :pk');
            $stmt3->execute(['url' => $avatarUrl, 'pk' => 'rider_' . $riderId]);
        } catch (Throwable $e) {
            // Ignore
        }
    }

    $_SESSION['avatar_url'] = $avatarUrl;

    echo json_encode([
        'success' => true,
        'message' => $avatarUrl ? 'Profile photo updated successfully!' : 'Profile photo removed.',
        'avatar_url' => $avatarUrl
    ]);
    exit;
}

