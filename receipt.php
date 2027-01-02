<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/commission_helper.php';
unifood_require_login();

$orderCode = trim((string)($_GET['code'] ?? $_GET['order_code'] ?? ''));
$autoPrint = !empty($_GET['autoprint']);

$roleRaw = strtolower(trim((string)($_SESSION['role'] ?? 'student')));
$isAdmin = in_array($roleRaw, ['admin', 'superadmin'], true);
$isVendor = !$isAdmin && (strpos($roleRaw, 'seller') !== false || strpos($roleRaw, 'vendor') !== false || strpos($roleRaw, 'stall') !== false);
$sessionUserId = is_numeric($_SESSION['user_id'] ?? null) ? (int)$_SESSION['user_id'] : 0;
$sessionSellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 0;
$sessionFullName = trim((string)($_SESSION['full_name'] ?? ''));
$sessionStallName = trim((string)($_SESSION['stall_name'] ?? ''));

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: '127.0.0.1',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_DATABASE') ?: 'unifood'
);

$order = null;
$items = [];
$vendorSettlement = null;
$errorMsg = '';
$httpStatus = 200;

if ($orderCode === '') {
    $errorMsg = 'No order code was specified.';
    $httpStatus = 400;
} else {
    try {
        $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 3
        ]);
        unifood_ensure_commission_schema($pdo);

        $pdo->exec("
            ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_speed VARCHAR(20) DEFAULT 'normal';
            ALTER TABLE orders ADD COLUMN IF NOT EXISTS scheduled_for VARCHAR(80) DEFAULT NULL;
        ");
        $st = $pdo->prepare("
            SELECT o.id, o.order_code, o.user_id, o.seller_id, o.rider_id,
                   o.order_type, o.delivery_spot, o.delivery_note,
                   COALESCE(o.delivery_speed, 'normal') AS delivery_speed,
                   COALESCE(o.scheduled_for, '') AS scheduled_for,
                   COALESCE(o.total_amount, 0.00) AS total_amount,
                   COALESCE(o.delivery_fee, 0.00) AS delivery_fee,
                   COALESCE(o.platform_commission, 0.00) AS platform_commission,
                   COALESCE(o.commission_charged, FALSE) AS commission_charged,
                   COALESCE(o.status, 'preparing') AS status,
                   COALESCE(o.payment_method, 'UniFood E-Wallet') AS payment_method,
                   COALESCE(o.customer_name, u.full_name, 'Campus Customer') AS customer_name,
                   COALESCE(u.email, '') AS customer_email,
                   COALESCE(u.phone, '') AS customer_phone,
                   COALESCE(o.items_summary, '') AS items_summary,
                   COALESCE(s.stall_name, o.stall_label, 'Campus Food Stall') AS stall_name,
                   COALESCE(s.campus_location, 'UTeM Kampus Induk') AS stall_location,
                   COALESCE(s.phone, '') AS stall_phone,
                   COALESCE(r.rider_name, '') AS rider_name,
                   COALESCE(r.vehicle_plate, '') AS rider_plate,
                   to_char(o.created_at, 'DD Mon YYYY · HH12:MI AM') AS formatted_date
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN sellers s ON o.seller_id = s.id
            LEFT JOIN riders r ON o.rider_id = r.id
            WHERE o.order_code = :code
            LIMIT 1
        ");
        $st->execute(['code' => $orderCode]);
        $order = $st->fetch();

        if (!$order) {
            $errorMsg = 'Order #' . htmlspecialchars($orderCode, ENT_QUOTES, 'UTF-8') . ' was not found.';
            $httpStatus = 404;
        } else {
            // Authorization check: only Admin, owning Vendor(s), or owning Customer can view/print receipt
            $authorized = $isAdmin;

            if (!$authorized && $isVendor && $sessionSellerId > 0) {
                if ((int)$order['seller_id'] === $sessionSellerId) {
                    $authorized = true;
                } else {
                    $stVChk = $pdo->prepare("SELECT 1 FROM wallet_transactions WHERE order_code = :c AND wallet_key = :wk LIMIT 1");
                    $stVChk->execute(['c' => $orderCode, 'wk' => 'seller_' . $sessionSellerId]);
                    if ($stVChk->fetchColumn()) {
                        $authorized = true;
                    } elseif ($sessionStallName !== '' && stripos((string)$order['stall_name'], $sessionStallName) !== false) {
                        $authorized = true;
                    }
                }
            }

            if (!$authorized && !$isVendor) {
                if ($sessionUserId > 0 && (int)($order['user_id'] ?? 0) === $sessionUserId) {
                    $authorized = true;
                } elseif ($sessionFullName !== '' && strtolower(trim((string)$order['customer_name'])) === strtolower($sessionFullName)) {
                    $authorized = true;
                }
            }

            if (!$authorized) {
                $order = null;
                $errorMsg = 'You do not have permission to view or print this order receipt.';
                $httpStatus = 403;
            } else {
                // Fetch normalized line items
                $stItems = $pdo->prepare("
                    SELECT item_name, quantity, unit_price, special_notes
                    FROM order_items
                    WHERE order_id = :oid
                    ORDER BY id ASC
                ");
                $stItems->execute(['oid' => (int)$order['id']]);
                $items = $stItems->fetchAll();

                // Fetch vendor settlement info for Vendor / Admin view
                if ($isVendor || $isAdmin) {
                    $isDeliveryOrd = strtolower((string)$order['order_type']) === 'delivery';
                    $delivFee = $isDeliveryOrd ? (float)$order['delivery_fee'] : 0.00;

                    if ($isVendor && $sessionSellerId > 0) {
                        $stVP = $pdo->prepare("
                            SELECT COALESCE(SUM(amount), 0.00)
                            FROM wallet_transactions
                            WHERE order_code = :c AND wallet_key = :wk AND tx_type = 'vendor_payout'
                        ");
                        $stVP->execute(['c' => $orderCode, 'wk' => 'seller_' . $sessionSellerId]);
                        $grossFood = (float)$stVP->fetchColumn();
                        if ($grossFood <= 0) {
                            $grossFood = max(0.00, (float)$order['total_amount'] - $delivFee);
                        }
                        $stVC = $pdo->prepare("
                            SELECT COALESCE(SUM(ABS(amount)), 0.00)
                            FROM wallet_transactions
                            WHERE order_code = :c AND wallet_key = :wk AND tx_type = 'commission_deduction'
                        ");
                        $stVC->execute(['c' => $orderCode, 'wk' => 'seller_' . $sessionSellerId]);
                        $chargedComm = (float)$stVC->fetchColumn();
                    } else {
                        $grossFood = max(0.00, (float)$order['total_amount'] - $delivFee);
                        $chargedComm = (float)$order['platform_commission'];
                    }

                    $isCharged = !empty($order['commission_charged']) || $chargedComm > 0;
                    $displayComm = $isCharged ? $chargedComm : round($grossFood * UNIFOOD_COMMISSION_RATE, 2);
                    $vendorSettlement = [
                        'gross' => round($grossFood, 2),
                        'commission' => round($displayComm, 2),
                        'charged' => $isCharged,
                        'net' => round(max(0.00, $grossFood - $displayComm), 2)
                    ];
                }
            }
        }
    } catch (Throwable $e) {
        $errorMsg = 'Unable to load order receipt: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $httpStatus = 500;
    }
}

if ($httpStatus !== 200) {
    http_response_code($httpStatus);
}

// Compute totals breakdown cleanly
$subtotal = 0.00;
$deliveryFee = 0.00;
$discount = 0.00;
$totalPaid = 0.00;
$isDelivery = false;

if ($order) {
    $isDelivery = strtolower((string)$order['order_type']) === 'delivery';
    $deliveryFee = $isDelivery ? (float)$order['delivery_fee'] : 0.00;
    $totalPaid = (float)$order['total_amount'];

    if (!empty($items)) {
        foreach ($items as $it) {
            $subtotal += ((int)$it['quantity']) * ((float)$it['unit_price']);
        }
    } else {
        $subtotal = max(0.00, $totalPaid - $deliveryFee);
    }

    $rawDiff = round(($subtotal + $deliveryFee) - $totalPaid, 2);
    if ($rawDiff > 0.009) {
        $discount = $rawDiff;
    }
}

$statusLabel = 'Preparing';
$statusColor = '#8c6a27';
$statusBg = '#f5eedc';
if ($order) {
    $stLow = strtolower((string)$order['status']);
    if ($stLow === 'completed' || $stLow === 'delivered') {
        $statusLabel = $isDelivery ? 'Delivered' : 'Completed';
        $statusColor = '#1e462c';
        $statusBg = '#e8f3eb';
    } elseif ($stLow === 'delivering') {
        $statusLabel = 'Out for Delivery';
        $statusColor = '#1d4ed8';
        $statusBg = '#e8f0fe';
    } elseif ($stLow === 'ready') {
        $statusLabel = $isDelivery ? 'Ready for Runner' : 'Ready for Pickup';
        $statusColor = '#1e462c';
        $statusBg = '#eef6f0';
    } elseif ($stLow === 'cancelled') {
        $statusLabel = 'Cancelled';
        $statusColor = '#b42318';
        $statusBg = '#fef3f2';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt <?= $order ? '#' . htmlspecialchars($order['order_code'], ENT_QUOTES, 'UTF-8') : '' ?> | UniFood</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f5f1e8;
            color: #181b18;
            min-height: 100vh;
            padding: 28px 16px 48px;
            -webkit-font-smoothing: antialiased;
        }
        .toolbar {
            max-width: 680px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #dfd6c3;
            background: #fffdf9;
            color: #181b18;
            transition: all 0.15s ease;
        }
        .btn:hover { background: #f2ece0; }
        .btn-primary {
            background: #1e462c;
            border-color: #1e462c;
            color: #f4dfab;
        }
        .btn-primary:hover { background: #112a1a; }

        .receipt-sheet {
            max-width: 680px;
            margin: 0 auto;
            background: #fffdf9;
            border: 1px solid #e4dccb;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 18px 46px rgba(17, 42, 26, 0.1);
        }
        .receipt-header {
            background: radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
            color: #fbf8f0;
            padding: 28px 32px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 3px solid #c6a052;
        }
        .brand-name {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }
        .brand-name span { color: #c6a052; }
        .brand-sub {
            font-size: 11px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: rgba(244, 223, 171, 0.85);
            margin-top: 5px;
        }
        .receipt-meta-right {
            text-align: right;
        }
        .receipt-code {
            font-size: 20px;
            font-weight: 700;
            color: #f4dfab;
            font-variant-numeric: tabular-nums;
        }
        .receipt-date {
            font-size: 12px;
            color: rgba(251, 248, 240, 0.8);
            margin-top: 4px;
        }
        .status-pill {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .receipt-body {
            padding: 28px 32px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding-bottom: 22px;
            border-bottom: 1px dashed #d8cfc0;
            margin-bottom: 22px;
        }
        .info-block h4 {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #8c6a27;
            margin-bottom: 8px;
        }
        .info-block .primary-val {
            font-size: 15px;
            font-weight: 700;
            color: #181b18;
            margin-bottom: 4px;
        }
        .info-block p {
            font-size: 12.5px;
            color: #5b554a;
            line-height: 1.55;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.items-table th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #686256;
            padding: 10px 8px;
            border-bottom: 1.5px solid #e4dccb;
        }
        table.items-table td {
            padding: 12px 8px;
            font-size: 13.5px;
            border-bottom: 1px solid #f0e9db;
            vertical-align: top;
        }
        table.items-table th.num,
        table.items-table td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .item-note {
            font-size: 11.5px;
            color: #7a7365;
            margin-top: 3px;
        }

        .totals-box {
            margin-left: auto;
            max-width: 310px;
            padding-top: 4px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            font-size: 13.5px;
            color: #4f4a40;
            font-variant-numeric: tabular-nums;
        }
        .total-row.discount {
            color: #1e462c;
            font-weight: 600;
        }
        .total-row.grand {
            margin-top: 8px;
            padding-top: 12px;
            border-top: 2px solid #1e462c;
            font-size: 17px;
            font-weight: 700;
            color: #1e462c;
        }

        .settlement-box {
            margin-top: 24px;
            background: #f8f4ea;
            border: 1px solid #e4dccb;
            border-left: 4px solid #c6a052;
            border-radius: 10px;
            padding: 16px 18px;
        }
        .settlement-box h4 {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #8c6a27;
            margin-bottom: 10px;
        }
        .settlement-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 4px 0;
            color: #3f3a32;
            font-variant-numeric: tabular-nums;
        }
        .settlement-row.net {
            margin-top: 6px;
            padding-top: 8px;
            border-top: 1px dashed #d6cbb5;
            font-weight: 700;
            color: #1e462c;
            font-size: 14px;
        }

        .receipt-footer {
            background: #f8f5ee;
            border-top: 1px solid #e9e2d2;
            padding: 18px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: #686256;
            flex-wrap: wrap;
        }
        .error-card {
            max-width: 520px;
            margin: 60px auto;
            background: #fffdf9;
            border: 1px solid #e4dccb;
            border-radius: 14px;
            padding: 32px;
            text-align: center;
        }
        .error-card h2 {
            font-size: 20px;
            color: #1e462c;
            margin-bottom: 8px;
        }
        .error-card p {
            font-size: 13.5px;
            color: #686256;
            margin-bottom: 20px;
        }

        @media (max-width: 560px) {
            .receipt-header { flex-direction: column; padding: 22px; }
            .receipt-meta-right { text-align: left; }
            .receipt-body { padding: 20px 22px; }
            .info-grid { grid-template-columns: 1fr; gap: 14px; }
            .receipt-footer { padding: 16px 22px; }
        }

        @media print {
            @page { margin: 12mm; }
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .toolbar { display: none !important; }
            .receipt-sheet {
                box-shadow: none !important;
                border: 1px solid #cccccc !important;
                border-radius: 0 !important;
                max-width: 100% !important;
            }
            .receipt-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .status-pill, .settlement-box, .receipt-footer {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<?php if ($errorMsg !== ''): ?>
    <div class="error-card">
        <h2>Receipt Unavailable</h2>
        <p><?= $errorMsg ?></p>
        <a href="<?= $isVendor ? 'vendor.php' : ($isAdmin ? 'admin.php' : 'orders.php') ?>" class="btn btn-primary">← Back to Orders</a>
    </div>
<?php else: ?>
    <div class="toolbar">
        <a href="<?= $isVendor ? 'vendor.php' : ($isAdmin ? 'admin.php' : 'orders.php') ?>" class="btn">← Back</a>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                Print / Save PDF
            </button>
        </div>
    </div>

    <article class="receipt-sheet">
        <header class="receipt-header">
            <div>
                <div class="brand-name">UniFood<span>.</span></div>
                <div class="brand-sub">UTeM Kampus Induk · Official Order Receipt</div>
            </div>
            <div class="receipt-meta-right">
                <div class="receipt-code">#<?= htmlspecialchars($order['order_code'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="receipt-date"><?= htmlspecialchars($order['formatted_date'] ?: date('d M Y · h:i A'), ENT_QUOTES, 'UTF-8') ?></div>
                <span class="status-pill" style="background:<?= $statusBg ?>; color:<?= $statusColor ?>;"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </header>

        <div class="receipt-body">
            <div class="info-grid">
                <div class="info-block">
                    <h4>Customer &amp; Fulfillment</h4>
                    <div class="primary-val"><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <p>
                        <strong>Mode:</strong> <?= $isDelivery ? 'Campus Runner Delivery' : 'Self-Pickup at Counter' ?><br>
                        <?php if ($isDelivery):
                            $spRaw = strtolower((string)($order['delivery_speed'] ?? 'normal'));
                            $spLabel = $spRaw === 'fast' ? 'Fast Delivery (10–15 mins)' : ($spRaw === 'slower' ? 'Slower Delivery (30–45 mins)' : 'Normal Delivery (18–25 mins)');
                        ?>
                            <strong>Speed:</strong> <?= htmlspecialchars($spLabel, ENT_QUOTES, 'UTF-8') ?><br>
                            <strong>Drop-off:</strong> <?= htmlspecialchars($order['delivery_spot'] ?: 'UTeM Campus', ENT_QUOTES, 'UTF-8') ?><br>
                            <?php if (!empty($order['scheduled_for'])): ?>
                                <strong>Scheduled:</strong> <?= htmlspecialchars($order['scheduled_for'], ENT_QUOTES, 'UTF-8') ?><br>
                            <?php endif; ?>
                            <?php if (!empty($order['delivery_note'])): ?>
                                <strong>Note:</strong> <?= htmlspecialchars($order['delivery_note'], ENT_QUOTES, 'UTF-8') ?><br>
                            <?php endif; ?>
                            <?php if (!empty($order['rider_name'])): ?>
                                <strong>Runner:</strong> <?= htmlspecialchars($order['rider_name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($order['rider_plate']) ? ' (' . htmlspecialchars($order['rider_plate'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <strong>Collect at:</strong> <?= htmlspecialchars($order['stall_name'], ENT_QUOTES, 'UTF-8') ?> Counter
                            <?php if (!empty($order['scheduled_for'])): ?>
                                <br><strong>Scheduled:</strong> <?= htmlspecialchars($order['scheduled_for'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="info-block">
                    <h4>Vendor / Stall</h4>
                    <div class="primary-val"><?= htmlspecialchars($order['stall_name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <p>
                        <?= htmlspecialchars($order['stall_location'], ENT_QUOTES, 'UTF-8') ?><br>
                        <?php if (!empty($order['stall_phone'])): ?>
                            <strong>Tel:</strong> <?= htmlspecialchars($order['stall_phone'], ENT_QUOTES, 'UTF-8') ?><br>
                        <?php endif; ?>
                        <strong>Payment:</strong> <?= htmlspecialchars($order['payment_method'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width:48px;">Qty</th>
                        <th>Item Description</th>
                        <th class="num" style="width:105px;">Unit Price</th>
                        <th class="num" style="width:110px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $it): ?>
                        <?php
                            $qty = max(1, (int)$it['quantity']);
                            $unit = (float)$it['unit_price'];
                            $line = $qty * $unit;
                        ?>
                        <tr>
                            <td><strong><?= $qty ?>x</strong></td>
                            <td>
                                <strong><?= htmlspecialchars($it['item_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($it['special_notes'])): ?>
                                    <div class="item-note">Note: <?= htmlspecialchars($it['special_notes'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="num">RM <?= number_format($unit, 2) ?></td>
                            <td class="num"><strong>RM <?= number_format($line, 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td><strong>1x</strong></td>
                        <td><strong><?= htmlspecialchars($order['items_summary'] ?: 'Campus Meal Order', ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="num">RM <?= number_format($subtotal, 2) ?></td>
                        <td class="num"><strong>RM <?= number_format($subtotal, 2) ?></strong></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>

            <div class="totals-box">
                <div class="total-row">
                    <span>Food Subtotal</span>
                    <span>RM <?= number_format($subtotal, 2) ?></span>
                </div>
                <?php if ($discount > 0): ?>
                <div class="total-row discount">
                    <span>Promo / Container Discount</span>
                    <span>-RM <?= number_format($discount, 2) ?></span>
                </div>
                <?php endif; ?>
                <div class="total-row">
                    <span><?= $isDelivery ? 'Campus Runner Delivery Fee' : 'Self-Pickup Fee' ?></span>
                    <span><?= $isDelivery ? ('RM ' . number_format($deliveryFee, 2)) : 'Free' ?></span>
                </div>
                <div class="total-row grand">
                    <span>Total Paid</span>
                    <span>RM <?= number_format($totalPaid, 2) ?></span>
                </div>
            </div>

            <?php if ($vendorSettlement !== null): ?>
            <div class="settlement-box">
                <h4>Vendor Settlement Summary (<?= $isVendor ? 'Stall Copy' : 'Admin Copy' ?>)</h4>
                <div class="settlement-row">
                    <span>Vendor Gross Food Sales</span>
                    <span>RM <?= number_format($vendorSettlement['gross'], 2) ?></span>
                </div>
                <div class="settlement-row">
                    <span>UniFood Platform Commission (10%<?= $vendorSettlement['charged'] ? ' · Charged' : ' · Pending Completion' ?>)</span>
                    <span style="color:#b42318;">-RM <?= number_format($vendorSettlement['commission'], 2) ?></span>
                </div>
                <div class="settlement-row net">
                    <span>Net Vendor Earnings</span>
                    <span>RM <?= number_format($vendorSettlement['net'], 2) ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <footer class="receipt-footer">
            <span>Thank you for ordering with <strong>UniFood UTeM</strong>.</span>
            <span>Receipt ID: <?= htmlspecialchars($order['order_code'], ENT_QUOTES, 'UTF-8') ?> · Computer-generated receipt</span>
        </footer>
    </article>

    <?php if ($autoPrint): ?>
    <script>
        window.addEventListener('load', () => { setTimeout(() => window.print(), 250); });
    </script>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
