<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_api_auth(['seller', 'vendor', 'admin', 'superadmin']);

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
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$roleLower = strtolower(trim((string)($_SESSION['role'] ?? '')));
$isAdmin = in_array($roleLower, ['admin', 'superadmin'], true);

$sellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
if ($isAdmin && !empty($_REQUEST['seller_id']) && is_numeric($_REQUEST['seller_id'])) {
    $sellerId = (int)$_REQUEST['seller_id'];
}

$action = trim((string)($_REQUEST['action'] ?? 'get_orders'));

// 1. LIVE VENDOR ORDERS POLLING (powers real-time new order sound alert + queue sync)
if ($action === 'get_orders') {
    try {
        $pdo->exec("
            ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_speed VARCHAR(20) DEFAULT 'normal';
            ALTER TABLE orders ADD COLUMN IF NOT EXISTS scheduled_for VARCHAR(80) DEFAULT NULL;
        ");
        $st = $pdo->prepare("
            SELECT o.id, o.order_code, o.user_id, o.seller_id, o.order_type,
                   COALESCE(o.delivery_spot, 'Counter Pickup') AS delivery_spot,
                   COALESCE(o.delivery_note, '') AS delivery_note,
                   COALESCE(o.total_amount, 0.00) AS total_amount,
                   COALESCE(o.delivery_fee, 0.00) AS delivery_fee,
                   COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                   COALESCE(o.scheduled_for, '') AS scheduled_for,
                   COALESCE(o.status, 'preparing') AS status,
                   COALESCE(o.reject_reason, '') AS reject_reason,
                   COALESCE(o.customer_name, u.full_name, 'Campus Student') AS customer_name,
                   COALESCE(o.items_summary, '') AS items_summary,
                   COALESCE(o.stall_label, s.stall_name, '') AS stall_name,
                   to_char(o.created_at, 'HH12:MI AM') AS placed_at,
                   EXTRACT(EPOCH FROM o.created_at)::bigint * 1000 AS created_ts
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN sellers s ON o.seller_id = s.id
            WHERE o.seller_id = :sid
               OR EXISTS (
                   SELECT 1 FROM order_items oi
                   INNER JOIN menu_items m ON oi.menu_item_id = m.id
                   WHERE oi.order_id = o.id AND m.seller_id = :sid
               )
            ORDER BY o.id DESC
            LIMIT 60
        ");
        $st->execute(['sid' => $sellerId]);
        $rows = $st->fetchAll();

        $orderIds = array_map(fn($r) => (int)$r['id'], $rows);
        $itemsByOrder = [];
        if (!empty($orderIds)) {
            $in = implode(',', $orderIds);
            $stOi = $pdo->prepare("
                SELECT oi.order_id, oi.menu_item_id, oi.item_name, oi.quantity, oi.unit_price, oi.special_notes,
                       COALESCE(m.seller_id, o.seller_id) AS item_seller_id
                FROM order_items oi
                INNER JOIN orders o ON oi.order_id = o.id
                LEFT JOIN menu_items m ON oi.menu_item_id = m.id
                WHERE oi.order_id IN ($in)
                ORDER BY oi.id ASC
            ");
            $stOi->execute();
            foreach ($stOi->fetchAll() as $it) {
                if ((int)$it['item_seller_id'] === $sellerId) {
                    $itemsByOrder[(int)$it['order_id']][] = [
                        'menu_item_id' => (int)($it['menu_item_id'] ?? 0),
                        'title' => $it['item_name'],
                        'qty' => (int)$it['quantity'],
                        'price' => (float)$it['unit_price'],
                        'notes' => (string)($it['special_notes'] ?? '')
                    ];
                }
            }
        }

        foreach ($rows as &$r) {
            $oid = (int)$r['id'];
            $r['items'] = $itemsByOrder[$oid] ?? [];
            $r['total_amount'] = (float)$r['total_amount'];
            $r['delivery_fee'] = (float)$r['delivery_fee'];
        }
        unset($r);

        echo json_encode(['success' => true, 'seller_id' => $sellerId, 'orders' => $rows]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'orders' => []]);
    }
    exit;
}

// 2. REJECT ORDER WITH REASON + AUTOMATIC E-WALLET REFUND & STOCK RESTORATION
if ($action === 'reject_order') {
    $orderCode = trim((string)($_POST['order_code'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? 'Kitchen unable to fulfill order'));
    if ($orderCode === '') {
        echo json_encode(['success' => false, 'error' => 'Missing order code.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stOrd = $pdo->prepare("
            SELECT id, order_code, user_id, seller_id, order_type, total_amount, delivery_fee, status, customer_name
            FROM orders
            WHERE order_code = :c
            LIMIT 1
            FOR UPDATE
        ");
        $stOrd->execute(['c' => $orderCode]);
        $ord = $stOrd->fetch();

        if (!$ord) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Order not found.']);
            exit;
        }
        if (!$isAdmin && (int)$ord['seller_id'] !== $sellerId) {
            // Check if vendor has any item in this order
            $stOwn = $pdo->prepare("SELECT 1 FROM order_items oi JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = :oid AND m.seller_id = :sid LIMIT 1");
            $stOwn->execute(['oid' => (int)$ord['id'], 'sid' => $sellerId]);
            if (!$stOwn->fetchColumn()) {
                $pdo->rollBack();
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'This order does not belong to your stall.']);
                exit;
            }
        }

        $curStatus = strtolower((string)$ord['status']);
        if (in_array($curStatus, ['completed', 'delivered', 'delivering'], true)) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Cannot reject an order that is already delivering or completed.']);
            exit;
        }
        if ($curStatus === 'cancelled') {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Order is already cancelled and refunded.']);
            exit;
        }

        // 1. Mark order cancelled + store reject_reason
        $pdo->prepare("UPDATE orders SET status = 'cancelled', reject_reason = :r WHERE id = :id")
            ->execute(['r' => $reason, 'id' => (int)$ord['id']]);

        // 2. Restore menu_items stock_quantity for all items in this order
        $stItems = $pdo->prepare("SELECT menu_item_id, quantity FROM order_items WHERE order_id = :oid AND menu_item_id IS NOT NULL");
        $stItems->execute(['oid' => (int)$ord['id']]);
        $stRestock = $pdo->prepare("UPDATE menu_items SET stock_quantity = COALESCE(stock_quantity, 0) + :q, is_available = TRUE WHERE id = :mid");
        foreach ($stItems->fetchAll() as $it) {
            $stRestock->execute(['q' => max(1, (int)$it['quantity']), 'mid' => (int)$it['menu_item_id']]);
        }

        // 3. Reverse vendor food payouts from vendor wallet(s)
        $stPayouts = $pdo->prepare("SELECT wallet_key, SUM(amount) AS amt FROM wallet_transactions WHERE order_code = :c AND tx_type = 'vendor_payout' AND amount > 0 GROUP BY wallet_key");
        $stPayouts->execute(['c' => $orderCode]);
        $payoutRows = $stPayouts->fetchAll();
        foreach ($payoutRows as $pr) {
            $vAmt = (float)$pr['amt'];
            if ($vAmt <= 0) continue;
            $pdo->prepare("UPDATE wallets SET balance = GREATEST(0.00, balance - :amt), updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k")
                ->execute(['amt' => $vAmt, 'k' => $pr['wallet_key']]);
            $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, 'refund_reversal', :amt, :d, :c)")
                ->execute([
                    'k' => $pr['wallet_key'],
                    'amt' => -$vAmt,
                    'd' => 'Order Rejected (' . $reason . ') · Reversed Order #' . $orderCode,
                    'c' => $orderCode
                ]);
        }

        // 4. Refund 100% of total_amount back to Customer E-Wallet
        $refundAmt = (float)$ord['total_amount'];
        $buyerWalletKey = '';
        $stBuyerTx = $pdo->prepare("SELECT wallet_key FROM wallet_transactions WHERE order_code = :c AND tx_type = 'payment' LIMIT 1");
        $stBuyerTx->execute(['c' => $orderCode]);
        $buyerWalletKey = (string)$stBuyerTx->fetchColumn();
        if ($buyerWalletKey === '') {
            $buyerWalletKey = 'student_' . max(1, (int)($ord['user_id'] ?? 1));
        }

        if ($refundAmt > 0) {
            $stBW = $pdo->prepare("SELECT wallet_key FROM wallets WHERE wallet_key = :k LIMIT 1");
            $stBW->execute(['k' => $buyerWalletKey]);
            if (!$stBW->fetchColumn()) {
                $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'student', 0.00)")
                    ->execute(['k' => $buyerWalletKey, 'n' => $ord['customer_name'] ?: 'Campus Student']);
            }
            $pdo->prepare("UPDATE wallets SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k")
                ->execute(['amt' => $refundAmt, 'k' => $buyerWalletKey]);
            $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, 'refund', :amt, :d, :c)")
                ->execute([
                    'k' => $buyerWalletKey,
                    'amt' => $refundAmt,
                    'd' => 'Auto-Refund: Vendor rejected Order #' . $orderCode . ' (' . $reason . ')',
                    'c' => $orderCode
                ]);
        }

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'order_code' => $orderCode,
            'refund_amount' => round($refundAmt, 2),
            'reason' => $reason,
            'message' => 'Order #' . $orderCode . ' rejected. RM ' . number_format($refundAmt, 2) . ' refunded to customer E-Wallet and stock restored.'
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 3. UPDATE BUSY MODE (PREP OFFSET) & OPERATING HOURS SCHEDULE
if ($action === 'update_settings') {
    $prepOffset = isset($_POST['prep_offset_mins']) ? (int)$_POST['prep_offset_mins'] : 0;
    if (!in_array($prepOffset, [0, 10, 20, 30], true)) $prepOffset = 0;

    $openingTime = trim((string)($_POST['opening_time'] ?? '08:00'));
    $closingTime = trim((string)($_POST['closing_time'] ?? '22:00'));
    if (!preg_match('/^\d{2}:\d{2}$/', $openingTime)) $openingTime = '08:00';
    if (!preg_match('/^\d{2}:\d{2}$/', $closingTime)) $closingTime = '22:00';
    $autoSchedule = filter_var($_POST['auto_schedule'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        $hoursLabel = date('g:i A', strtotime($openingTime)) . ' – ' . date('g:i A', strtotime($closingTime));
        $st = $pdo->prepare("
            UPDATE sellers
            SET prep_offset_mins = :po,
                opening_time = :ot,
                closing_time = :ct,
                auto_schedule = :as,
                operating_hours = :oh
            WHERE id = :id
            RETURNING id, prep_offset_mins, opening_time, closing_time, auto_schedule, operating_hours
        ");
        $st->execute([
            'po' => $prepOffset,
            'ot' => $openingTime,
            'ct' => $closingTime,
            'as' => $autoSchedule ? 'true' : 'false',
            'oh' => $hoursLabel,
            'id' => $sellerId
        ]);
        $row = $st->fetch();
        echo json_encode([
            'success' => true,
            'settings' => $row,
            'message' => 'Stall settings updated (Busy Mode: +' . $prepOffset . ' min · Hours: ' . $hoursLabel . ').'
        ]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 4. VENDOR PAYOUT / BANK WITHDRAWAL REQUEST
if ($action === 'request_payout') {
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $bankName = trim((string)($_POST['bank_name'] ?? ''));
    $accNumber = preg_replace('/[^0-9A-Za-z\- ]/', '', trim((string)($_POST['account_number'] ?? '')));
    $accHolder = trim((string)($_POST['account_holder'] ?? ''));

    if ($amount < 10.00) {
        echo json_encode(['success' => false, 'error' => 'Minimum withdrawal amount is RM 10.00.']);
        exit;
    }
    if ($bankName === '' || $accNumber === '' || $accHolder === '') {
        echo json_encode(['success' => false, 'error' => 'Please complete bank name, account number, and account holder name.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stSeller = $pdo->prepare("SELECT stall_name FROM sellers WHERE id = :id LIMIT 1");
        $stSeller->execute(['id' => $sellerId]);
        $stallName = (string)($stSeller->fetchColumn() ?: 'Campus Stall');

        $walletKey = 'seller_' . $sellerId;
        $stW = $pdo->prepare("SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1 FOR UPDATE");
        $stW->execute(['k' => $walletKey]);
        $curBal = (float)$stW->fetchColumn();

        if ($curBal < $amount) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Insufficient Vendor E-Wallet balance (RM ' . number_format($curBal, 2) . ').']);
            exit;
        }

        // Hold funds from Vendor E-Wallet
        $stDed = $pdo->prepare("UPDATE wallets SET balance = balance - :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance");
        $stDed->execute(['amt' => $amount, 'k' => $walletKey]);
        $newBal = (float)$stDed->fetchColumn();

        $stIns = $pdo->prepare("
            INSERT INTO vendor_payouts (seller_id, stall_name, amount, bank_name, account_number, account_holder, status)
            VALUES (:sid, :sn, :amt, :bn, :an, :ah, 'pending')
            RETURNING id
        ");
        $stIns->execute([
            'sid' => $sellerId,
            'sn' => $stallName,
            'amt' => $amount,
            'bn' => $bankName,
            'an' => $accNumber,
            'ah' => $accHolder
        ]);
        $payoutId = (int)$stIns->fetchColumn();

        $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, 'payout_request', :amt, :d, :c)")
            ->execute([
                'k' => $walletKey,
                'amt' => -$amount,
                'd' => 'Bank Withdrawal Request #' . $payoutId . ' (' . $bankName . ' · ' . $accNumber . ')',
                'c' => 'PAYOUT-' . $payoutId
            ]);

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'payout_id' => $payoutId,
            'new_balance' => round($newBal, 2),
            'message' => 'Withdrawal request of RM ' . number_format($amount, 2) . ' submitted to Admin for bank transfer!'
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 5. LIST VENDOR PAYOUTS (Vendor sees own stall; Admin sees all stalls)
if ($action === 'list_payouts') {
    try {
        if ($isAdmin && empty($_GET['seller_id'])) {
            $rows = $pdo->query("
                SELECT id, seller_id, stall_name, amount, bank_name, account_number, account_holder,
                       status, COALESCE(admin_note, '') AS admin_note,
                       to_char(created_at, 'DD Mon YYYY · HH12:MI AM') AS created_fmt,
                       to_char(processed_at, 'DD Mon YYYY · HH12:MI AM') AS processed_fmt
                FROM vendor_payouts
                ORDER BY CASE WHEN status = 'pending' THEN 0 ELSE 1 END, id DESC
                LIMIT 80
            ")->fetchAll();
        } else {
            $st = $pdo->prepare("
                SELECT id, seller_id, stall_name, amount, bank_name, account_number, account_holder,
                       status, COALESCE(admin_note, '') AS admin_note,
                       to_char(created_at, 'DD Mon YYYY · HH12:MI AM') AS created_fmt,
                       to_char(processed_at, 'DD Mon YYYY · HH12:MI AM') AS processed_fmt
                FROM vendor_payouts
                WHERE seller_id = :sid
                ORDER BY id DESC
                LIMIT 50
            ");
            $st->execute(['sid' => $sellerId]);
            $rows = $st->fetchAll();
        }
        echo json_encode(['success' => true, 'payouts' => $rows]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'payouts' => []]);
    }
    exit;
}

// 6. ADMIN APPROVE OR REJECT PAYOUT REQUEST
if ($action === 'process_payout') {
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Only Super Admin can process payout requests.']);
        exit;
    }
    $payoutId = (int)($_POST['id'] ?? 0);
    $decision = strtolower(trim((string)($_POST['decision'] ?? 'paid')));
    $adminNote = trim((string)($_POST['admin_note'] ?? ''));

    if ($payoutId <= 0 || !in_array($decision, ['paid', 'rejected'], true)) {
        echo json_encode(['success' => false, 'error' => 'Invalid payout decision.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT * FROM vendor_payouts WHERE id = :id LIMIT 1 FOR UPDATE");
        $st->execute(['id' => $payoutId]);
        $pRow = $st->fetch();
        if (!$pRow) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Payout request not found.']);
            exit;
        }
        if ($pRow['status'] !== 'pending') {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Payout request has already been processed (' . $pRow['status'] . ').']);
            exit;
        }

        $pdo->prepare("UPDATE vendor_payouts SET status = :st, admin_note = :n, processed_at = CURRENT_TIMESTAMP WHERE id = :id")
            ->execute(['st' => $decision, 'n' => $adminNote, 'id' => $payoutId]);

        if ($decision === 'rejected') {
            // Refund held amount back into Vendor E-Wallet
            $vKey = 'seller_' . (int)$pRow['seller_id'];
            $amt = (float)$pRow['amount'];
            $pdo->prepare("UPDATE wallets SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k")
                ->execute(['amt' => $amt, 'k' => $vKey]);
            $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code) VALUES (:k, 'payout_refund', :amt, :d, :c)")
                ->execute([
                    'k' => $vKey,
                    'amt' => $amt,
                    'd' => 'Withdrawal #' . $payoutId . ' Rejected & Refunded' . ($adminNote !== '' ? ' (' . $adminNote . ')' : ''),
                    'c' => 'PAYOUT-' . $payoutId
                ]);
        }

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'status' => $decision,
            'message' => $decision === 'paid'
                ? ('Payout #' . $payoutId . ' (RM ' . number_format((float)$pRow['amount'], 2) . ') marked as PAID!')
                : ('Payout #' . $payoutId . ' rejected and RM ' . number_format((float)$pRow['amount'], 2) . ' refunded to vendor wallet.')
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unknown action.']);
