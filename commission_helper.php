<?php
// Block direct browser access to internal helper file
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

const UNIFOOD_COMMISSION_RATE = 0.10; // 10% platform commission from every vendor on completed/delivered orders

function unifood_ensure_commission_schema(PDO $pdo): void {
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS platform_commission NUMERIC(10, 2) NOT NULL DEFAULT 0.00");
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS commission_charged BOOLEAN NOT NULL DEFAULT FALSE");
    } catch (Throwable $e) {
        // Ignore if already exists
    }
}

function unifood_resolve_platform_wallet(PDO $pdo): array {
    $walletKey = 'admin_14';
    $ownerName = 'Super Admin (UniFood) (Admin E-Wallet)';
    try {
        $adm = $pdo->query("SELECT id, full_name FROM admins ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($adm && !empty($adm['id'])) {
            $walletKey = 'admin_' . (int)$adm['id'];
            $ownerName = trim((string)($adm['full_name'] ?? 'Super Admin (UniFood)')) . ' (Admin E-Wallet)';
        }
    } catch (Throwable $e) {
        // Fallback to admin_14
    }

    $chk = $pdo->prepare("SELECT wallet_key FROM wallets WHERE wallet_key = :k LIMIT 1");
    $chk->execute(['k' => $walletKey]);
    if (!$chk->fetchColumn()) {
        $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'admin', 0.00)")
            ->execute(['k' => $walletKey, 'n' => $ownerName]);
    }
    return ['wallet_key' => $walletKey, 'owner_name' => $ownerName];
}

/**
 * Deducts 10% platform commission from every vendor on a completed/delivered order
 * and credits it to the UniFood Platform (Super Admin) E-Wallet.
 * Strictly idempotent per order_code (will never double-charge).
 */
function unifood_apply_order_commission(PDO $pdo, string $orderCode): array {
    $orderCode = trim($orderCode);
    if ($orderCode === '') {
        return ['charged' => false, 'total_commission' => 0.00, 'reason' => 'empty_order_code'];
    }

    unifood_ensure_commission_schema($pdo);

    $stOrd = $pdo->prepare("
        SELECT o.id, o.order_code, o.seller_id, o.order_type,
               COALESCE(o.total_amount, 0.00) AS total_amount,
               COALESCE(o.delivery_fee, 0.00) AS delivery_fee,
               COALESCE(o.commission_charged, FALSE) AS commission_charged,
               COALESCE(o.platform_commission, 0.00) AS platform_commission,
               COALESCE(s.stall_name, o.stall_label, 'Campus Stall') AS stall_name
        FROM orders o
        LEFT JOIN sellers s ON o.seller_id = s.id
        WHERE o.order_code = :code
        LIMIT 1
    ");
    $stOrd->execute(['code' => $orderCode]);
    $ord = $stOrd->fetch(PDO::FETCH_ASSOC);

    if (!$ord) {
        return ['charged' => false, 'total_commission' => 0.00, 'reason' => 'order_not_found'];
    }

    // Idempotency guard 1: column flag
    if (!empty($ord['commission_charged'])) {
        return [
            'charged' => false,
            'already_charged' => true,
            'total_commission' => (float)$ord['platform_commission']
        ];
    }

    // Idempotency guard 2: wallet_transactions record
    $stDup = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0.00)
        FROM wallet_transactions
        WHERE order_code = :code AND tx_type = 'platform_commission'
    ");
    $stDup->execute(['code' => $orderCode]);
    $existingComm = (float)$stDup->fetchColumn();
    if ($existingComm > 0) {
        $pdo->prepare("UPDATE orders SET platform_commission = :c, commission_charged = TRUE WHERE id = :id")
            ->execute(['c' => $existingComm, 'id' => (int)$ord['id']]);
        return [
            'charged' => false,
            'already_charged' => true,
            'total_commission' => round($existingComm, 2)
        ];
    }

    // Determine exact food payout per vendor on this order (handles single & multi-vendor bags)
    $stPayouts = $pdo->prepare("
        SELECT wallet_key, SUM(amount) AS vendor_amount
        FROM wallet_transactions
        WHERE order_code = :code AND tx_type = 'vendor_payout' AND amount > 0
        GROUP BY wallet_key
    ");
    $stPayouts->execute(['code' => $orderCode]);
    $vendorRows = $stPayouts->fetchAll(PDO::FETCH_ASSOC);

    if (empty($vendorRows)) {
        // Fallback if order has no vendor_payout tx: compute food total excluding delivery fee
        $isDelivery = strtolower((string)($ord['order_type'] ?? 'delivery')) === 'delivery';
        $delivFee = $isDelivery ? (float)$ord['delivery_fee'] : 0.00;
        $foodTotal = max(0.00, (float)$ord['total_amount'] - $delivFee);
        $sid = max(1, (int)($ord['seller_id'] ?? 1));
        if ($foodTotal > 0) {
            $vendorRows[] = [
                'wallet_key' => 'seller_' . $sid,
                'vendor_amount' => $foodTotal
            ];
        }
    }

    $platformWallet = unifood_resolve_platform_wallet($pdo);
    $totalCommission = 0.00;
    $breakdown = [];

    $stSellerName = $pdo->prepare("SELECT stall_name FROM sellers WHERE id = :sid LIMIT 1");
    $stEnsureW = $pdo->prepare("SELECT wallet_key FROM wallets WHERE wallet_key = :k LIMIT 1");
    $stInsW = $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'seller', 0.00)");
    $stDeductV = $pdo->prepare("UPDATE wallets SET balance = balance - :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance");
    $stCreditA = $pdo->prepare("UPDATE wallets SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance");
    $stInsTx = $pdo->prepare("
        INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code)
        VALUES (:k, :type, :amt, :desc, :code)
    ");

    foreach ($vendorRows as $vr) {
        $vKey = trim((string)$vr['wallet_key']);
        $vAmt = (float)$vr['vendor_amount'];
        if ($vKey === '' || $vAmt <= 0) continue;

        $commission = round($vAmt * UNIFOOD_COMMISSION_RATE, 2);
        if ($commission <= 0) continue;

        $vSid = (int)preg_replace('/^seller_/', '', $vKey);
        $vStallName = trim(explode('·', (string)$ord['stall_name'])[0]);
        if ($vSid > 0) {
            $stSellerName->execute(['sid' => $vSid]);
            $dbStall = $stSellerName->fetchColumn();
            if ($dbStall) $vStallName = $dbStall;
        }

        // Ensure vendor wallet exists
        $stEnsureW->execute(['k' => $vKey]);
        if (!$stEnsureW->fetchColumn()) {
            $stInsW->execute(['k' => $vKey, 'n' => $vStallName . ' (Vendor E-Wallet)']);
        }

        // 1. Deduct 10% commission from vendor E-Wallet
        $stDeductV->execute(['amt' => $commission, 'k' => $vKey]);
        $newVendorBal = (float)$stDeductV->fetchColumn();

        $stInsTx->execute([
            'k' => $vKey,
            'type' => 'commission_deduction',
            'amt' => -$commission,
            'desc' => 'UniFood Platform Commission (10% of RM ' . number_format($vAmt, 2) . ') · Order #' . $orderCode,
            'code' => $orderCode
        ]);

        // 2. Credit 10% commission into UniFood Platform (Admin) E-Wallet
        $stCreditA->execute(['amt' => $commission, 'k' => $platformWallet['wallet_key']]);

        $stInsTx->execute([
            'k' => $platformWallet['wallet_key'],
            'type' => 'platform_commission',
            'amt' => $commission,
            'desc' => '10% Commission from ' . $vStallName . ' (RM ' . number_format($vAmt, 2) . ') · Order #' . $orderCode,
            'code' => $orderCode
        ]);

        $totalCommission = round($totalCommission + $commission, 2);
        $breakdown[] = [
            'wallet_key' => $vKey,
            'stall_name' => $vStallName,
            'vendor_gross' => round($vAmt, 2),
            'commission_10pct' => $commission,
            'vendor_net' => round($vAmt - $commission, 2),
            'vendor_new_balance' => $newVendorBal
        ];
    }

    $pdo->prepare("UPDATE orders SET platform_commission = :c, commission_charged = TRUE WHERE id = :id")
        ->execute(['c' => $totalCommission, 'id' => (int)$ord['id']]);

    return [
        'charged' => true,
        'total_commission' => $totalCommission,
        'platform_wallet' => $platformWallet['wallet_key'],
        'vendors' => $breakdown
    ];
}
