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

    // Ensure E-Wallet tables exist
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
    // Fallback handled gracefully
}

function resolveWalletIdentity(): array {
    $role = strtolower(trim((string)($_SESSION['role'] ?? 'student')));

    if (strpos($role, 'admin') !== false) {
        $rawAdminId = trim((string)($_SESSION['user_id'] ?? '1'));
        $adminKey = strpos($rawAdminId, 'admin_') === 0 ? $rawAdminId : ('admin_' . $rawAdminId);
        $adminName = trim((string)($_SESSION['full_name'] ?? 'Super Admin (UniFood)'));
        return [
            'wallet_key' => $adminKey,
            'owner_name' => $adminName . ' (Admin E-Wallet)',
            'role_type' => 'admin',
            'user_id' => $rawAdminId,
            'default_balance' => 999.00
        ];
    }

    if (strpos($role, 'seller') !== false || strpos($role, 'vendor') !== false || strpos($role, 'stall') !== false) {
        $sellerId = (int)($_SESSION['seller_id'] ?? 1);
        if ($sellerId <= 0) $sellerId = 1;
        $stallName = $_SESSION['stall_name'] ?? ($sellerId === 2 ? 'AL Baek Cafe' : 'Cafe Abang Mirul');
        return [
            'wallet_key' => 'seller_' . $sellerId,
            'owner_name' => $stallName . ' (Vendor E-Wallet)',
            'role_type' => 'seller',
            'seller_id' => $sellerId,
            'default_balance' => 0.00
        ];
    }

    if (strpos($role, 'rider') !== false || strpos($role, 'runner') !== false) {
        $riderId = (int)($_SESSION['rider_id'] ?? 1);
        if ($riderId <= 0) $riderId = 1;
        $riderName = $_SESSION['full_name'] ?? 'Muhammad Alif (Campus Runner)';
        return [
            'wallet_key' => 'rider_' . $riderId,
            'owner_name' => $riderName,
            'role_type' => 'rider',
            'rider_id' => $riderId,
            'default_balance' => 0.00
        ];
    }

    $rawUid = trim((string)($_SESSION['user_id'] ?? '1'));
    if ($rawUid === '' || strpos($rawUid, 'seller_') === 0 || strpos($rawUid, 'rider_') === 0) {
        $rawUid = '1';
    }
    $studentName = trim((string)($_SESSION['full_name'] ?? 'Campus Student'));
    return [
        'wallet_key' => 'student_' . $rawUid,
        'owner_name' => $studentName,
        'role_type' => 'student',
        'user_id' => $rawUid,
        'default_balance' => 50.00
    ];
}

function ensureWalletExists(PDO $pdo, array $identity): array {
    $stmt = $pdo->prepare('SELECT wallet_key, owner_name, role_type, balance FROM wallets WHERE wallet_key = :k LIMIT 1');
    $stmt->execute(['k' => $identity['wallet_key']]);
    $row = $stmt->fetch();

    if (!$row) {
        $initBal = (float)$identity['default_balance'];
        $ins = $pdo->prepare('
            INSERT INTO wallets (wallet_key, owner_name, role_type, balance)
            VALUES (:k, :n, :r, :b)
            RETURNING wallet_key, owner_name, role_type, balance
        ');
        $ins->execute([
            'k' => $identity['wallet_key'],
            'n' => $identity['owner_name'],
            'r' => $identity['role_type'],
            'b' => $initBal
        ]);
        $row = $ins->fetch();

        if ($initBal > 0) {
            $tx = $pdo->prepare('
                INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description)
                VALUES (:k, :t, :a, :d)
            ');
            $tx->execute([
                'k' => $identity['wallet_key'],
                't' => 'topup',
                'a' => $initBal,
                'd' => 'UniFood E-Wallet Starter Credit'
            ]);
        }
    }

    return $row;
}

$action = $_REQUEST['action'] ?? 'balance';

// 1. GET WALLET BALANCE & TRANSACTIONS
if ($action === 'balance') {
    $identity = resolveWalletIdentity();
    if (!$pdo) {
        echo json_encode([
            'success' => true,
            'wallet_key' => $identity['wallet_key'],
            'owner_name' => $identity['owner_name'],
            'role_type' => $identity['role_type'],
            'balance' => $identity['default_balance'],
            'transactions' => []
        ]);
        exit;
    }

    try {
        $wallet = ensureWalletExists($pdo, $identity);
        $stmtTx = $pdo->prepare("
            SELECT id, tx_type, amount, description, order_code,
                   to_char(created_at, 'DD Mon · HH12:MI AM') AS formatted_time
            FROM wallet_transactions
            WHERE wallet_key = :k
            ORDER BY id DESC
            LIMIT 25
        ");
        $stmtTx->execute(['k' => $identity['wallet_key']]);
        $txList = $stmtTx->fetchAll();

        echo json_encode([
            'success' => true,
            'wallet_key' => $wallet['wallet_key'],
            'owner_name' => $wallet['owner_name'],
            'role_type' => $wallet['role_type'],
            'balance' => (float)$wallet['balance'],
            'transactions' => $txList
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// 2. TOP UP E-WALLET
if ($action === 'topup') {
    $identity = resolveWalletIdentity();
    $amount = (float)($_POST['amount'] ?? 0);
    if ($amount <= 0 || $amount > 5000) {
        echo json_encode(['success' => false, 'error' => 'Please enter a valid top-up amount between RM 1.00 and RM 5,000.00.']);
        exit;
    }

    if (!$pdo) {
        echo json_encode(['success' => false, 'error' => 'Database connection unavailable.']);
        exit;
    }

    try {
        $wallet = ensureWalletExists($pdo, $identity);
        $stmtUpd = $pdo->prepare('
            UPDATE wallets
            SET balance = balance + :amt, updated_at = CURRENT_TIMESTAMP
            WHERE wallet_key = :k
            RETURNING balance
        ');
        $stmtUpd->execute(['amt' => $amount, 'k' => $identity['wallet_key']]);
        $newBalance = (float)$stmtUpd->fetchColumn();

        $stmtTx = $pdo->prepare('
            INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description)
            VALUES (:k, \'topup\', :amt, :desc)
        ');
        $stmtTx->execute([
            'k' => $identity['wallet_key'],
            'amt' => $amount,
            'desc' => 'UniFood E-Wallet Instant Top-Up (+RM ' . number_format($amount, 2) . ')'
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Successfully topped up RM ' . number_format($amount, 2) . ' to your UniFood E-Wallet!',
            'balance' => $newBalance
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}
