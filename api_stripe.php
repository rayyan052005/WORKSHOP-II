<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/stripe_config.php';

header('Content-Type: application/json; charset=utf-8');

$action = trim((string)($_REQUEST['action'] ?? 'status'));

// Webhook is called server-to-server by Stripe (verified via Stripe-Signature HMAC)
if ($action !== 'webhook') {
    unifood_require_api_auth();
}

function unifood_stripe_pdo(): PDO {
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_PORT') ?: '5432',
        getenv('DB_DATABASE') ?: 'unifood'
    );
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 4
    ]);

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
            order_code VARCHAR(80),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS stripe_payments (
            id SERIAL PRIMARY KEY,
            session_id VARCHAR(160) UNIQUE NOT NULL,
            payment_intent_id VARCHAR(160),
            wallet_key VARCHAR(120) NOT NULL,
            owner_name VARCHAR(150) NOT NULL,
            role_type VARCHAR(40) NOT NULL DEFAULT 'student',
            amount_rm NUMERIC(10, 2) NOT NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'MYR',
            payment_method_type VARCHAR(80) NOT NULL DEFAULT 'fpx',
            payment_method_label VARCHAR(160) NOT NULL DEFAULT 'Stripe FPX / Card',
            status VARCHAR(40) NOT NULL DEFAULT 'pending',
            mode VARCHAR(20) NOT NULL DEFAULT 'test',
            credited BOOLEAN NOT NULL DEFAULT FALSE,
            credited_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");
    return $pdo;
}

function unifood_stripe_resolve_wallet(): array {
    $role = strtolower(trim((string)($_SESSION['role'] ?? 'student')));
    $email = trim((string)($_SESSION['email'] ?? ''));

    if (strpos($role, 'admin') !== false) {
        $rawAdminId = trim((string)($_SESSION['user_id'] ?? '1'));
        $adminKey = strpos($rawAdminId, 'admin_') === 0 ? $rawAdminId : ('admin_' . $rawAdminId);
        $adminName = trim((string)($_SESSION['full_name'] ?? 'Super Admin (UniFood)'));
        return [
            'wallet_key' => $adminKey,
            'owner_name' => $adminName . ' (Admin E-Wallet)',
            'role_type'  => 'admin',
            'email'      => $email,
        ];
    }
    if (strpos($role, 'seller') !== false || strpos($role, 'vendor') !== false || strpos($role, 'stall') !== false) {
        $sellerId = max(1, (int)($_SESSION['seller_id'] ?? 1));
        $stallName = trim((string)($_SESSION['stall_name'] ?? 'Vendor Stall'));
        return [
            'wallet_key' => 'seller_' . $sellerId,
            'owner_name' => $stallName . ' (Vendor E-Wallet)',
            'role_type'  => 'seller',
            'email'      => $email,
        ];
    }
    if (strpos($role, 'rider') !== false || strpos($role, 'runner') !== false) {
        $riderId = max(1, (int)($_SESSION['rider_id'] ?? 1));
        $riderName = trim((string)($_SESSION['full_name'] ?? 'Campus Runner'));
        return [
            'wallet_key' => 'rider_' . $riderId,
            'owner_name' => $riderName,
            'role_type'  => 'rider',
            'email'      => $email,
        ];
    }

    $rawUid = trim((string)($_SESSION['user_id'] ?? '1'));
    if ($rawUid === '' || strpos($rawUid, 'seller_') === 0 || strpos($rawUid, 'rider_') === 0) {
        $rawUid = '1';
    }
    return [
        'wallet_key' => 'student_' . $rawUid,
        'owner_name' => trim((string)($_SESSION['full_name'] ?? 'Campus Student')),
        'role_type'  => 'student',
        'email'      => $email,
    ];
}

function unifood_format_stripe_method(array $session): array {
    $pmType = 'fpx';
    $pmLabel = 'FPX Online Banking';
    $fpxBankNames = [
        'maybank2u'          => 'Maybank2u',
        'cimb'               => 'CIMB Clicks',
        'public_bank'        => 'Public Bank',
        'rhb'                => 'RHB Bank',
        'hong_leong_bank'    => 'Hong Leong Bank',
        'ambank'             => 'AmBank',
        'affin_bank'         => 'Affin Bank',
        'alliance_bank'      => 'Alliance Bank',
        'bank_islam'         => 'Bank Islam',
        'bank_muamalat'      => 'Bank Muamalat',
        'bank_rakyat'        => 'Bank Rakyat',
        'bsn'                => 'BSN',
        'hsbc'               => 'HSBC Bank',
        'kfh'                => 'Kuwait Finance House',
        'ocbc'               => 'OCBC Bank',
        'standard_chartered' => 'Standard Chartered',
        'uob'                => 'UOB Bank',
        'agrobank'           => 'Agrobank',
    ];

    $pi = is_array($session['payment_intent'] ?? null) ? $session['payment_intent'] : [];
    $pm = is_array($pi['payment_method'] ?? null) ? $pi['payment_method'] : [];
    $type = strtolower((string)($pm['type'] ?? ''));

    if ($type === 'fpx') {
        $bankSlug = strtolower((string)($pm['fpx']['bank'] ?? ''));
        $bankPretty = $fpxBankNames[$bankSlug] ?? ($bankSlug ? ucwords(str_replace('_', ' ', $bankSlug)) : 'Malaysian Bank');
        $pmType = 'fpx';
        $pmLabel = 'FPX Online Banking (' . $bankPretty . ')';
    } elseif ($type === 'grabpay') {
        $pmType = 'grabpay';
        $pmLabel = 'GrabPay Malaysia';
    } elseif ($type === 'card') {
        $brand = ucfirst(strtolower((string)($pm['card']['brand'] ?? 'Card')));
        $last4 = (string)($pm['card']['last4'] ?? '');
        $pmType = 'card';
        $pmLabel = $last4 !== '' ? ($brand . ' •••• ' . $last4) : ($brand . ' Card');
    } elseif (!empty($session['payment_method_types']) && is_array($session['payment_method_types'])) {
        $first = strtolower((string)$session['payment_method_types'][0]);
        if ($first === 'card') {
            $pmType = 'card';
            $pmLabel = 'Debit / Credit Card';
        } elseif ($first === 'grabpay') {
            $pmType = 'grabpay';
            $pmLabel = 'GrabPay Malaysia';
        }
    }

    return ['type' => $pmType, 'label' => $pmLabel];
}

/**
 * Atomically credit a paid Stripe Checkout Session to UniFood E-Wallet (100% idempotent).
 */
function unifood_credit_stripe_session(PDO $pdo, array $session): array {
    $sessionId = trim((string)($session['id'] ?? ''));
    if ($sessionId === '') {
        return ['success' => false, 'error' => 'Missing Stripe session ID.'];
    }

    $payStatus = strtolower((string)($session['payment_status'] ?? ''));
    if ($payStatus !== 'paid') {
        return [
            'success'        => false,
            'pending'        => true,
            'payment_status' => $payStatus ?: 'unpaid',
            'error'          => 'Payment has not been completed yet (status: ' . ($payStatus ?: 'unpaid') . ').'
        ];
    }

    $meta = is_array($session['metadata'] ?? null) ? $session['metadata'] : [];
    $walletKey = trim((string)($meta['wallet_key'] ?? ''));
    $ownerName = trim((string)($meta['owner_name'] ?? 'UniFood User'));
    $roleType = trim((string)($meta['role_type'] ?? 'student'));
    $amountSen = (int)($session['amount_total'] ?? 0);
    $amountRm = round($amountSen / 100, 2);
    if ($amountRm <= 0 && isset($meta['amount_rm'])) {
        $amountRm = round((float)$meta['amount_rm'], 2);
    }

    $piId = is_array($session['payment_intent'] ?? null)
        ? (string)($session['payment_intent']['id'] ?? '')
        : (string)($session['payment_intent'] ?? '');
    $pmInfo = unifood_format_stripe_method($session);
    $mode = !empty($session['livemode']) ? 'live' : 'test';

    $pdo->beginTransaction();
    try {
        // Lock or upsert the tracking record
        $stFind = $pdo->prepare('SELECT * FROM stripe_payments WHERE session_id = :sid FOR UPDATE');
        $stFind->execute(['sid' => $sessionId]);
        $row = $stFind->fetch();

        if ($row) {
            if ($walletKey === '') $walletKey = (string)$row['wallet_key'];
            if ($ownerName === 'UniFood User') $ownerName = (string)$row['owner_name'];
            if ($roleType === 'student' && !empty($row['role_type'])) $roleType = (string)$row['role_type'];
            if ($amountRm <= 0) $amountRm = (float)$row['amount_rm'];

            if (!empty($row['credited']) && ($row['credited'] === true || $row['credited'] === 't' || (int)$row['credited'] === 1)) {
                // Already credited! Return current balance without crediting again
                $stBal = $pdo->prepare('SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1');
                $stBal->execute(['k' => $walletKey]);
                $bal = (float)($stBal->fetchColumn() ?: 0.00);
                $pdo->commit();
                return [
                    'success'              => true,
                    'already_credited'     => true,
                    'session_id'           => $sessionId,
                    'payment_intent_id'    => $row['payment_intent_id'] ?: $piId,
                    'amount_rm'            => (float)$row['amount_rm'],
                    'payment_method_label' => $row['payment_method_label'] ?: $pmInfo['label'],
                    'mode'                 => $row['mode'] ?: $mode,
                    'balance'              => $bal,
                    'wallet_key'           => $walletKey,
                ];
            }

            $stUpd = $pdo->prepare("
                UPDATE stripe_payments
                SET status = 'paid',
                    payment_intent_id = :pi,
                    payment_method_type = :pmt,
                    payment_method_label = :pml,
                    mode = :m,
                    credited = TRUE,
                    credited_at = CURRENT_TIMESTAMP
                WHERE session_id = :sid AND credited = FALSE
                RETURNING id
            ");
            $stUpd->execute([
                'pi'  => $piId,
                'pmt' => $pmInfo['type'],
                'pml' => $pmInfo['label'],
                'm'   => $mode,
                'sid' => $sessionId,
            ]);
            if (!$stUpd->fetchColumn()) {
                $pdo->commit();
                return ['success' => true, 'already_credited' => true, 'session_id' => $sessionId, 'amount_rm' => $amountRm];
            }
        } else {
            if ($walletKey === '') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Cannot resolve destination wallet for this Stripe session.'];
            }
            $stIns = $pdo->prepare("
                INSERT INTO stripe_payments (
                    session_id, payment_intent_id, wallet_key, owner_name, role_type,
                    amount_rm, currency, payment_method_type, payment_method_label,
                    status, mode, credited, credited_at
                ) VALUES (
                    :sid, :pi, :wk, :on, :rt,
                    :amt, 'MYR', :pmt, :pml,
                    'paid', :m, TRUE, CURRENT_TIMESTAMP
                )
            ");
            $stIns->execute([
                'sid' => $sessionId,
                'pi'  => $piId,
                'wk'  => $walletKey,
                'on'  => $ownerName,
                'rt'  => $roleType,
                'amt' => $amountRm,
                'pmt' => $pmInfo['type'],
                'pml' => $pmInfo['label'],
                'm'   => $mode,
            ]);
        }

        // Ensure wallet row exists, then credit atomically
        $stW = $pdo->prepare('SELECT balance FROM wallets WHERE wallet_key = :k FOR UPDATE');
        $stW->execute(['k' => $walletKey]);
        $existingW = $stW->fetch();
        if (!$existingW) {
            $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, :r, :b)')
                ->execute(['k' => $walletKey, 'n' => $ownerName, 'r' => $roleType, 'b' => $amountRm]);
            $newBal = $amountRm;
        } else {
            $stAdd = $pdo->prepare('UPDATE wallets SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k RETURNING balance');
            $stAdd->execute(['amt' => $amountRm, 'k' => $walletKey]);
            $newBal = (float)$stAdd->fetchColumn();
        }

        $modeTag = $mode === 'test' ? ' [Test Mode]' : '';
        $desc = 'Online Banking Top-Up via ' . $pmInfo['label'] . $modeTag;
        $refCode = $piId !== '' ? $piId : $sessionId;
        $pdo->prepare("
            INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description, order_code)
            VALUES (:k, 'stripe_topup', :a, :d, :c)
        ")->execute([
            'k' => $walletKey,
            'a' => $amountRm,
            'd' => $desc,
            'c' => substr($refCode, 0, 75),
        ]);

        $pdo->commit();
        return [
            'success'              => true,
            'already_credited'     => false,
            'session_id'           => $sessionId,
            'payment_intent_id'    => $piId,
            'amount_rm'            => $amountRm,
            'payment_method_label' => $pmInfo['label'],
            'mode'                 => $mode,
            'balance'              => $newBal,
            'wallet_key'           => $walletKey,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['success' => false, 'error' => 'Database credit failed: ' . $e->getMessage()];
    }
}

// ============================================================
// 1. STATUS CHECK
// ============================================================
if ($action === 'status') {
    echo json_encode([
        'success'         => true,
        'configured'      => unifood_stripe_is_configured(),
        'mode'            => unifood_stripe_mode(),
        'masked_secret'   => unifood_stripe_masked_key(STRIPE_SECRET_KEY),
        'has_webhook_sec' => STRIPE_WEBHOOK_SECRET !== '',
        'currency'        => 'MYR',
        'min_rm'          => 2.00,
        'max_rm'          => 5000.00,
        'webhook_url'     => unifood_base_url() . '/api_stripe.php?action=webhook',
    ]);
    exit;
}

// ============================================================
// 1B. ADMIN-ONLY: SAVE & VERIFY STRIPE KEYS LIVE IN DATABASE
// ============================================================
if ($action === 'save_settings') {
    unifood_require_api_auth(['admin', 'superadmin']);
    $sk = trim((string)($_POST['secret_key'] ?? ''));
    $wh = trim((string)($_POST['webhook_secret'] ?? ''));

    if ($sk === '' || (strpos($sk, 'sk_') !== 0 && strpos($sk, 'rk_') !== 0)) {
        echo json_encode(['success' => false, 'error' => 'Please enter a valid Stripe Secret Key starting with sk_test_, sk_live_, or rk_.']);
        exit;
    }

    // Live-verify the key directly with Stripe API before saving
    $verify = unifood_stripe_request('GET', '/balance', [], $sk);
    if (empty($verify['ok'])) {
        echo json_encode(['success' => false, 'error' => 'Stripe rejected this key: ' . ($verify['error'] ?? 'Authentication failed')]);
        exit;
    }

    try {
        $pdo = unifood_stripe_pdo();
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(120) PRIMARY KEY,
                setting_value TEXT NOT NULL DEFAULT '',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $up = $pdo->prepare("
            INSERT INTO app_settings (setting_key, setting_value, updated_at)
            VALUES (:k, :v, CURRENT_TIMESTAMP)
            ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = CURRENT_TIMESTAMP
        ");
        $up->execute(['k' => 'stripe_secret_key', 'v' => $sk]);
        if ($wh !== '') {
            $up->execute(['k' => 'stripe_webhook_secret', 'v' => $wh]);
        }
        $mode = (strpos($sk, 'sk_live_') === 0 || strpos($sk, 'rk_live_') === 0) ? 'live' : 'test';
        echo json_encode([
            'success'       => true,
            'mode'          => $mode,
            'masked_secret' => unifood_stripe_masked_key($sk),
            'message'       => 'Stripe key verified and activated (' . strtoupper($mode) . ' mode)! FPX / Card / GrabPay top-ups are now live.'
        ]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => 'Could not save Stripe key: ' . $e->getMessage()]);
    }
    exit;
}

// ============================================================
// 2. CREATE STRIPE CHECKOUT SESSION (FPX + CARD + GRABPAY)
// ============================================================
if ($action === 'create_topup_session') {
    if (!unifood_stripe_is_configured()) {
        echo json_encode([
            'success'    => false,
            'needs_keys' => true,
            'error'      => 'Stripe API keys are not set yet. Add STRIPE_SECRET_KEY in Render Environment Variables (or stripe_config.local.php locally) to enable real FPX / Card / GrabPay top-ups.'
        ]);
        exit;
    }

    $amount = round((float)($_POST['amount'] ?? 0), 2);
    if ($amount < 2.00 || $amount > 5000.00) {
        echo json_encode([
            'success' => false,
            'error'   => 'Online banking top-up must be between RM 2.00 and RM 5,000.00 (Malaysian FPX minimum is RM 2.00).'
        ]);
        exit;
    }

    $identity = unifood_stripe_resolve_wallet();
    $amountSen = (int)round($amount * 100);
    $baseUrl = unifood_base_url();
    $successUrl = $baseUrl . '/payment_return.php?session_id={CHECKOUT_SESSION_ID}';
    $cancelUrl  = $baseUrl . '/payment_return.php?cancelled=1';

    // Try full Malaysian payment suite first (FPX Online Banking + Card + GrabPay), with clean fallback
    $methodAttempts = [
        ['fpx', 'card', 'grabpay'],
        ['fpx', 'card'],
        ['card'],
    ];

    $stripeRes = null;
    $usedMethods = ['fpx', 'card', 'grabpay'];
    foreach ($methodAttempts as $methods) {
        $payload = [
            'mode'                                           => 'payment',
            'success_url'                                    => $successUrl,
            'cancel_url'                                     => $cancelUrl,
            'line_items[0][price_data][currency]'            => 'myr',
            'line_items[0][price_data][unit_amount]'         => $amountSen,
            'line_items[0][price_data][product_data][name]'  => 'UniFood UTeM E-Wallet Top-Up',
            'line_items[0][price_data][product_data][description]' => 'Instant top-up for ' . $identity['owner_name'] . ' (RM ' . number_format($amount, 2) . ')',
            'line_items[0][quantity]'                        => 1,
            'metadata[purpose]'                              => 'wallet_topup',
            'metadata[wallet_key]'                           => $identity['wallet_key'],
            'metadata[owner_name]'                           => $identity['owner_name'],
            'metadata[role_type]'                            => $identity['role_type'],
            'metadata[amount_rm]'                            => number_format($amount, 2, '.', ''),
        ];
        if ($identity['email'] !== '' && filter_var($identity['email'], FILTER_VALIDATE_EMAIL)) {
            $payload['customer_email'] = $identity['email'];
        }
        foreach ($methods as $idx => $mType) {
            $payload["payment_method_types[$idx]"] = $mType;
        }

        $res = unifood_stripe_request('POST', '/checkout/sessions', $payload);
        $stripeRes = $res;
        $usedMethods = $methods;
        if (!empty($res['ok'])) {
            break;
        }
        // Only retry fallback if Stripe rejected an unenabled payment_method_type
        $errLow = strtolower((string)($res['error'] ?? ''));
        if (strpos($errLow, 'payment method') === false && strpos($errLow, 'payment_method_types') === false) {
            break;
        }
    }

    if (empty($stripeRes['ok']) || empty($stripeRes['data']['url'])) {
        echo json_encode([
            'success' => false,
            'error'   => $stripeRes['error'] ?? 'Could not initialize Stripe checkout session.'
        ]);
        exit;
    }

    $session = $stripeRes['data'];
    $sessionId = (string)$session['id'];
    $mode = !empty($session['livemode']) ? 'live' : unifood_stripe_mode();

    try {
        $pdo = unifood_stripe_pdo();
        $st = $pdo->prepare("
            INSERT INTO stripe_payments (
                session_id, wallet_key, owner_name, role_type,
                amount_rm, currency, payment_method_type, payment_method_label,
                status, mode, credited
            ) VALUES (
                :sid, :wk, :on, :rt,
                :amt, 'MYR', :pmt, :pml,
                'pending', :m, FALSE
            )
            ON CONFLICT (session_id) DO NOTHING
        ");
        $st->execute([
            'sid' => $sessionId,
            'wk'  => $identity['wallet_key'],
            'on'  => $identity['owner_name'],
            'rt'  => $identity['role_type'],
            'amt' => $amount,
            'pmt' => implode(',', $usedMethods),
            'pml' => in_array('fpx', $usedMethods, true) ? 'FPX Online Banking / Card' : 'Debit / Credit Card',
            'm'   => $mode,
        ]);
    } catch (Throwable $e) {
        // Session metadata still carries wallet_key so verification/webhook will succeed even if pre-insert failed
    }

    echo json_encode([
        'success'         => true,
        'checkout_url'    => $session['url'],
        'session_id'      => $sessionId,
        'mode'            => $mode,
        'payment_methods' => $usedMethods,
    ]);
    exit;
}

// ============================================================
// 3. VERIFY RETURNED CHECKOUT SESSION & CREDIT E-WALLET
// ============================================================
if ($action === 'verify_session') {
    $sessionId = trim((string)($_REQUEST['session_id'] ?? ''));
    if ($sessionId === '' || strpos($sessionId, 'cs_') !== 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid Stripe session reference.']);
        exit;
    }
    if (!unifood_stripe_is_configured()) {
        echo json_encode(['success' => false, 'error' => 'Stripe API keys are not configured.']);
        exit;
    }

    $res = unifood_stripe_request('GET', '/checkout/sessions/' . rawurlencode($sessionId), [
        'expand[0]' => 'payment_intent',
        'expand[1]' => 'payment_intent.payment_method',
    ]);
    if (empty($res['ok'])) {
        echo json_encode(['success' => false, 'error' => $res['error'] ?? 'Could not verify Stripe session.']);
        exit;
    }

    $session = $res['data'];
    $identity = unifood_stripe_resolve_wallet();
    $metaWallet = trim((string)($session['metadata']['wallet_key'] ?? ''));
    if ($metaWallet !== '' && $metaWallet !== $identity['wallet_key'] && $identity['role_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'This payment session belongs to a different account.']);
        exit;
    }

    try {
        $pdo = unifood_stripe_pdo();
        $result = unifood_credit_stripe_session($pdo, $session);
        echo json_encode($result);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// 4. STRIPE SERVER-TO-SERVER WEBHOOK (HMAC-SHA256 VERIFIED)
// ============================================================
if ($action === 'webhook') {
    $rawBody = file_get_contents('php://input') ?: '';
    $sigHeader = (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');

    if (STRIPE_WEBHOOK_SECRET === '') {
        http_response_code(500);
        echo json_encode(['error' => 'STRIPE_WEBHOOK_SECRET is not configured.']);
        exit;
    }
    if (!unifood_verify_stripe_signature($rawBody, $sigHeader, STRIPE_WEBHOOK_SECRET)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid Stripe webhook signature.']);
        exit;
    }

    $event = json_decode($rawBody, true);
    $type = (string)($event['type'] ?? '');
    if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
        $obj = $event['data']['object'] ?? [];
        $sid = (string)($obj['id'] ?? '');
        if ($sid !== '') {
            // Re-fetch with expanded payment_method so bank name (Maybank2u, CIMB, etc.) is recorded cleanly
            $expanded = unifood_stripe_request('GET', '/checkout/sessions/' . rawurlencode($sid), [
                'expand[0]' => 'payment_intent',
                'expand[1]' => 'payment_intent.payment_method',
            ]);
            $sessionToCredit = (!empty($expanded['ok']) && is_array($expanded['data'])) ? $expanded['data'] : $obj;
            try {
                $pdo = unifood_stripe_pdo();
                unifood_credit_stripe_session($pdo, $sessionToCredit);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
                exit;
            }
        }
    }

    echo json_encode(['received' => true, 'type' => $type]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unknown action.']);
