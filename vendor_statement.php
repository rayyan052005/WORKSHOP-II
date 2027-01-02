<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/commission_helper.php';
unifood_require_login(['seller', 'vendor', 'admin', 'superadmin']);

$roleLower = strtolower(trim((string)($_SESSION['role'] ?? '')));
$isAdmin = in_array($roleLower, ['admin', 'superadmin'], true);

$sellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
if ($isAdmin && isset($_GET['seller_id']) && is_numeric($_GET['seller_id']) && (int)$_GET['seller_id'] > 0) {
    $sellerId = (int)$_GET['seller_id'];
}

$monthParam = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    $monthParam = date('Y-m');
}
$monthStart = $monthParam . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));
$monthLabel = date('F Y', strtotime($monthStart));

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: '127.0.0.1',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_DATABASE') ?: 'unifood'
);

$seller = ['id' => $sellerId, 'stall_name' => 'Campus Stall', 'owner_name' => '', 'email' => '', 'phone' => '', 'campus_location' => 'UTeM Kampus Induk'];
$orders = [];
$payouts = [];
$walletBalance = 0.0;
$totalGross = 0.0;
$totalCommission = 0.0;
$totalNet = 0.0;
$totalWithdrawn = 0.0;

try {
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3
    ]);
    unifood_ensure_commission_schema($pdo);

    $stS = $pdo->prepare('SELECT id, stall_name, owner_name, email, phone, campus_location FROM sellers WHERE id = :id LIMIT 1');
    $stS->execute(['id' => $sellerId]);
    if ($r = $stS->fetch()) $seller = $r;

    $stW = $pdo->prepare('SELECT COALESCE(balance, 0.00) FROM wallets WHERE wallet_key = :k LIMIT 1');
    $stW->execute(['k' => 'seller_' . $sellerId]);
    $walletBalance = (float)($stW->fetchColumn() ?: 0.0);

    // Fetch all non-cancelled orders in this month for this vendor
    $stOrd = $pdo->prepare("
        SELECT o.id, o.order_code, o.order_type, o.status, o.customer_name,
               COALESCE(o.total_amount, 0.00) AS total_amount,
               COALESCE(o.delivery_fee, 0.00) AS delivery_fee,
               COALESCE(o.items_summary, '') AS items_summary,
               COALESCE(o.commission_charged, FALSE) AS commission_charged,
               to_char(o.created_at, 'DD Mon YYYY · HH12:MI AM') AS created_fmt,
               COALESCE((
                   SELECT SUM(oi.quantity * oi.unit_price)
                   FROM order_items oi
                   LEFT JOIN menu_items m ON oi.menu_item_id = m.id
                   WHERE oi.order_id = o.id AND COALESCE(m.seller_id, o.seller_id) = :sid
               ), 0.00) AS line_food_total
        FROM orders o
        WHERE (o.seller_id = :sid OR EXISTS (
                  SELECT 1 FROM order_items oi
                  INNER JOIN menu_items m ON oi.menu_item_id = m.id
                  WHERE oi.order_id = o.id AND m.seller_id = :sid
              ))
          AND LOWER(COALESCE(o.status, '')) <> 'cancelled'
          AND o.created_at::date BETWEEN :ms::date AND :me::date
        ORDER BY o.created_at DESC, o.id DESC
    ");
    $stOrd->execute(['sid' => $sellerId, 'ms' => $monthStart, 'me' => $monthEnd]);
    foreach ($stOrd->fetchAll() as $o) {
        $isDeliv = strtolower((string)$o['order_type']) === 'delivery';
        $gross = (float)$o['line_food_total'];
        if ($gross <= 0) {
            $gross = max(0.0, (float)$o['total_amount'] - ($isDeliv ? (float)$o['delivery_fee'] : 0.0));
        }
        $comm = round($gross * UNIFOOD_COMMISSION_RATE, 2);
        $net = round($gross - $comm, 2);
        $o['vendor_gross'] = round($gross, 2);
        $o['vendor_comm'] = $comm;
        $o['vendor_net'] = $net;
        $orders[] = $o;
        $totalGross += $gross;
        $totalCommission += $comm;
        $totalNet += $net;
    }

    $stP = $pdo->prepare("
        SELECT id, amount, bank_name, account_number, status,
               to_char(created_at, 'DD Mon YYYY') AS created_fmt
        FROM vendor_payouts
        WHERE seller_id = :sid
          AND created_at::date BETWEEN :ms::date AND :me::date
        ORDER BY id DESC
    ");
    $stP->execute(['sid' => $sellerId, 'ms' => $monthStart, 'me' => $monthEnd]);
    $payouts = $stP->fetchAll();
    foreach ($payouts as $p) {
        if ($p['status'] === 'paid') {
            $totalWithdrawn += (float)$p['amount'];
        }
    }
} catch (Throwable $e) {
    // Graceful fallback
}

// Month selector options (last 6 months)
$monthOpts = [];
for ($i = 0; $i < 6; $i++) {
    $ts = strtotime("-{$i} months", strtotime(date('Y-m-01')));
    $monthOpts[] = ['val' => date('Y-m', $ts), 'label' => date('F Y', $ts)];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monthly Settlement Statement (<?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>) | UniFood</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f5f1e8;
            color: #181b18;
            padding: 24px 16px 48px;
        }
        .toolbar {
            max-width: 860px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #dfd6c3;
            background: #fffdf9;
            color: #181b18;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary { background: #1e462c; border-color: #1e462c; color: #f4dfab; }
        .sel {
            height: 38px;
            border: 1px solid #d7ccb6;
            border-radius: 9px;
            padding: 0 12px;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            background: #fffdf9;
        }
        .sheet {
            max-width: 860px;
            margin: 0 auto;
            background: #fffdf9;
            border: 1px solid #e4dccb;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 18px 46px rgba(17, 42, 26, 0.1);
        }
        .sheet-head {
            background: radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
            color: #fbf8f0;
            padding: 28px 34px;
            border-bottom: 3px solid #c6a052;
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .sheet-body { padding: 28px 34px; }
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .kpi {
            background: #f8f4ea;
            border: 1px solid #e4dccb;
            border-radius: 10px;
            padding: 14px;
        }
        .kpi .lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.1em; color: #7a7365; font-weight: 700; }
        .kpi .val { font-size: 20px; font-weight: 700; color: #1e462c; margin-top: 5px; font-variant-numeric: tabular-nums; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 12.5px; }
        th { text-align: left; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.08em; color: #686256; padding: 9px 8px; border-bottom: 1.5px solid #e4dccb; }
        td { padding: 10px 8px; border-bottom: 1px solid #f0e9db; }
        th.num, td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .sheet-foot {
            background: #f8f5ee;
            border-top: 1px solid #e9e2d2;
            padding: 16px 34px;
            display: flex;
            justify-content: space-between;
            font-size: 11.5px;
            color: #686256;
            flex-wrap: wrap;
            gap: 10px;
        }
        @media (max-width: 680px) { .kpi-row { grid-template-columns: repeat(2, 1fr); } }
        @media print {
            @page { margin: 12mm; }
            body { background: #fff !important; padding: 0 !important; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none !important; border: 1px solid #ccc !important; border-radius: 0 !important; max-width: 100% !important; }
            .sheet-head, .kpi, .sheet-foot { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="vendor_analytics.php?seller_id=<?= (int)$sellerId ?>" class="btn">← Back to Analytics</a>
        <div style="display:flex; gap:8px; align-items:center;">
            <form method="get" style="display:inline-flex; gap:8px; align-items:center;">
                <input type="hidden" name="seller_id" value="<?= (int)$sellerId ?>">
                <select name="month" class="sel" onchange="this.form.submit()">
                    <?php foreach ($monthOpts as $mo): ?>
                        <?php $selAttr = ($mo['val'] === $monthParam) ? ' selected' : ''; ?>
                        <option value="<?= htmlspecialchars($mo['val'], ENT_QUOTES, 'UTF-8') ?>"<?= $selAttr ?>><?= htmlspecialchars($mo['label'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <article class="sheet">
        <header class="sheet-head">
            <div>
                <div style="font-size:22px; font-weight:700;">UniFood<span style="color:#c6a052;">.</span> Merchant Statement</div>
                <div style="font-size:11px; letter-spacing:0.14em; text-transform:uppercase; color:rgba(244,223,171,0.85); margin-top:4px;">UTeM Kampus Induk · Monthly Settlement Report</div>
                <div style="margin-top:12px; font-size:14px; font-weight:600;"><?= htmlspecialchars($seller['stall_name'], ENT_QUOTES, 'UTF-8') ?></div>
                <div style="font-size:12px; color:rgba(251,248,240,0.8);"><?= htmlspecialchars($seller['campus_location'] ?? 'UTeM Kampus Induk', ENT_QUOTES, 'UTF-8') ?><?= !empty($seller['email']) ? (' · ' . htmlspecialchars($seller['email'], ENT_QUOTES, 'UTF-8')) : '' ?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.12em; color:#e7cb88;">Statement Period</div>
                <div style="font-size:20px; font-weight:700; color:#f4dfab; margin-top:3px;"><?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></div>
                <div style="font-size:12px; color:rgba(251,248,240,0.8); margin-top:4px;"><?= count($orders) ?> Order(s) · Generated <?= date('d M Y') ?></div>
            </div>
        </header>

        <div class="sheet-body">
            <div class="kpi-row">
                <div class="kpi">
                    <div class="lbl">Gross Food Sales</div>
                    <div class="val">RM <?= number_format($totalGross, 2) ?></div>
                </div>
                <div class="kpi">
                    <div class="lbl">Platform Fee (10%)</div>
                    <div class="val" style="color:#b42318;">-RM <?= number_format($totalCommission, 2) ?></div>
                </div>
                <div class="kpi">
                    <div class="lbl">Net Vendor Earnings</div>
                    <div class="val">RM <?= number_format($totalNet, 2) ?></div>
                </div>
                <div class="kpi">
                    <div class="lbl">Current E-Wallet</div>
                    <div class="val" style="color:#8c6a27;">RM <?= number_format($walletBalance, 2) ?></div>
                </div>
            </div>

            <h3 style="font-size:14px; color:#1e462c; margin-bottom:10px;">Itemized Order Settlement Ledger</h3>
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date &amp; Customer</th>
                        <th>Items</th>
                        <th class="num">Gross</th>
                        <th class="num">10% Fee</th>
                        <th class="num">Net</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:22px; color:#686256;">No orders recorded for <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong>#<?= htmlspecialchars($o['order_code'], ENT_QUOTES, 'UTF-8') ?></strong><br><small style="color:#7a7365;"><?= htmlspecialchars(strtoupper((string)$o['status']), ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td><?= htmlspecialchars($o['customer_name'], ENT_QUOTES, 'UTF-8') ?><br><small style="color:#7a7365;"><?= htmlspecialchars($o['created_fmt'], ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td><?= htmlspecialchars($o['items_summary'] ?: 'Stall Order', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="num">RM <?= number_format($o['vendor_gross'], 2) ?></td>
                        <td class="num" style="color:#b42318;">-RM <?= number_format($o['vendor_comm'], 2) ?></td>
                        <td class="num"><strong style="color:#1e462c;">RM <?= number_format($o['vendor_net'], 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>

            <h3 style="font-size:14px; color:#1e462c; margin-bottom:10px;">Bank Withdrawal / Payout History (Paid: RM <?= number_format($totalWithdrawn, 2) ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Payout ID</th>
                        <th>Date</th>
                        <th>Bank &amp; Account</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($payouts)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:16px; color:#686256;">No bank withdrawal requests in <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>.</td></tr>
                <?php else: ?>
                    <?php foreach ($payouts as $p): ?>
                    <tr>
                        <td><strong>#PAYOUT-<?= (int)$p['id'] ?></strong></td>
                        <td><?= htmlspecialchars($p['created_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($p['bank_name'] . ' · ' . $p['account_number'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><strong><?= htmlspecialchars(strtoupper((string)$p['status']), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="num"><strong>RM <?= number_format((float)$p['amount'], 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="sheet-foot">
            <span>UniFood UTeM Kampus Induk · Official Merchant Settlement Statement</span>
            <span>Computer-generated document · No signature required</span>
        </footer>
    </article>
</body>
</html>
