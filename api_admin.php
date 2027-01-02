<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/commission_helper.php';
unifood_require_api_auth(['admin', 'superadmin']);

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

// Ensure required auxiliary tables exist
try {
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
        CREATE TABLE IF NOT EXISTS order_messages (
            id SERIAL PRIMARY KEY,
            order_code VARCHAR(50) NOT NULL,
            sender_role VARCHAR(30) NOT NULL,
            sender_name VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS email_verifications (
            id SERIAL PRIMARY KEY,
            email VARCHAR(150),
            otp_code VARCHAR(10),
            verified BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS user_profiles (
            profile_key VARCHAR(120) PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            email VARCHAR(150),
            phone VARCHAR(50),
            stall_name VARCHAR(150),
            campus_location VARCHAR(150),
            vehicle_info VARCHAR(150),
            avatar_url TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");
} catch (Throwable $e) {}

$action = $_REQUEST['action'] ?? 'dashboard';

// ============================================================
// 1. FULL SYSTEM DASHBOARD SNAPSHOT
// ============================================================
if ($action === 'dashboard') {
    try {
        $users = $pdo->query("
            SELECT id, username, email, full_name, role, phone, avatar_url,
                   to_char(created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM users
            ORDER BY id DESC
        ")->fetchAll();

        $sellers = $pdo->query("
            SELECT s.id, s.stall_name, s.owner_name, s.email, s.phone, s.campus_location,
                   COALESCE(s.is_open, true) AS is_open,
                   COALESCE(s.operating_hours, '8:00 AM - 6:00 PM') AS operating_hours,
                   s.avatar_url,
                   to_char(s.created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt,
                   (SELECT COUNT(*) FROM menu_items m WHERE m.seller_id = s.id) AS dish_count,
                   (SELECT COUNT(*) FROM orders o WHERE o.seller_id = s.id) AS order_count
            FROM sellers s
            ORDER BY s.id DESC
        ")->fetchAll();

        $riders = $pdo->query("
            SELECT id, user_id, rider_name, email, phone, vehicle_type, vehicle_plate,
                   COALESCE(is_online, true) AS is_online,
                   COALESCE(current_zone, 'Main Campus') AS current_zone,
                   COALESCE(total_delivered, 0) AS total_delivered,
                   COALESCE(earnings_today, 0.00) AS earnings_today,
                   COALESCE(rating, 5.0) AS rating,
                   avatar_url,
                   to_char(created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM riders
            ORDER BY id DESC
        ")->fetchAll();

        $menuItems = $pdo->query("
            SELECT m.id, m.seller_id, m.name AS title, m.category, m.price, m.prep_mins,
                   m.badge, m.description, COALESCE(m.is_available, true) AS is_available,
                   COALESCE(m.stock_quantity, 50) AS stock_quantity, m.image_url,
                   COALESCE(s.stall_name, 'Unassigned Stall') AS stall_name
            FROM menu_items m
            LEFT JOIN sellers s ON m.seller_id = s.id
            ORDER BY m.id DESC
        ")->fetchAll();

        unifood_ensure_commission_schema($pdo);
        $orders = $pdo->query("
            SELECT o.id, o.order_code, o.user_id, o.seller_id, o.rider_id,
                   o.order_type, o.delivery_spot, o.delivery_note,
                   COALESCE(o.total_amount, 0.00) AS total_amount,
                   COALESCE(o.delivery_fee, 0.00) AS delivery_fee,
                   COALESCE(o.platform_commission, 0.00) AS platform_commission,
                   COALESCE(o.commission_charged, FALSE) AS commission_charged,
                   o.status, o.payment_method,
                   COALESCE(o.customer_name, u.full_name, 'Campus Customer') AS customer_name,
                   COALESCE(o.items_summary, 'Campus meal order') AS items_summary,
                   COALESCE(o.stall_label, s.stall_name, 'Cafe Abang Mirul') AS stall_name,
                   COALESCE(r.rider_name, '') AS rider_name,
                   to_char(o.created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN sellers s ON o.seller_id = s.id
            LEFT JOIN riders r ON o.rider_id = r.id
            ORDER BY o.id DESC
        ")->fetchAll();

        $wallets = $pdo->query("
            SELECT wallet_key, owner_name, role_type, balance,
                   to_char(updated_at, 'YYYY-MM-DD HH12:MI AM') AS updated_fmt
            FROM wallets
            ORDER BY updated_at DESC NULLS LAST, wallet_key DESC
        ")->fetchAll();

        $transactions = $pdo->query("
            SELECT id, wallet_key, tx_type, amount, description, order_code,
                   to_char(created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM wallet_transactions
            ORDER BY id DESC
            LIMIT 80
        ")->fetchAll();

        $messages = $pdo->query("
            SELECT id, order_code, sender_role, sender_name, message,
                   to_char(created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM order_messages
            ORDER BY id DESC
            LIMIT 100
        ")->fetchAll();

        $verifications = $pdo->query("
            SELECT id, email, otp_code, verified,
                   to_char(created_at, 'YYYY-MM-DD HH12:MI AM') AS created_fmt
            FROM email_verifications
            ORDER BY id DESC
            LIMIT 50
        ")->fetchAll();

        $totalRevenue = 0.0;
        $totalCommission = 0.0;
        $activeOrders = 0;
        foreach ($orders as $o) {
            if (strtolower($o['status']) !== 'cancelled') {
                $totalRevenue += (float)$o['total_amount'];
            }
            $totalCommission += (float)($o['platform_commission'] ?? 0.0);
            if (!in_array(strtolower($o['status']), ['completed', 'delivered', 'cancelled'], true)) {
                $activeOrders++;
            }
        }
        $txCommission = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0.00) FROM wallet_transactions WHERE tx_type = 'platform_commission'")->fetchColumn();
        $totalCommission = max($totalCommission, $txCommission);

        $totalWalletFloat = 0.0;
        foreach ($wallets as $w) {
            $totalWalletFloat += (float)$w['balance'];
        }

        $mailCfg = is_file(__DIR__ . '/mail_config.php') ? (include __DIR__ . '/mail_config.php') : [];

        echo json_encode([
            'success' => true,
            'stats' => [
                'total_revenue' => round($totalRevenue, 2),
                'total_commission' => round($totalCommission, 2),
                'total_orders' => count($orders),
                'active_orders' => $activeOrders,
                'total_users' => count($users),
                'total_sellers' => count($sellers),
                'total_riders' => count($riders),
                'total_dishes' => count($menuItems),
                'total_wallet_float' => round($totalWalletFloat, 2),
                'total_messages' => count($messages)
            ],
            'smtp_info' => [
                'host' => $mailCfg['smtp_host'] ?? 'smtp.gmail.com',
                'sender' => $mailCfg['from_email'] ?? 'rayyan.anuar@gmail.com',
                'configured' => !empty(trim($mailCfg['smtp_pass'] ?? ''))
            ],
            'users' => $users,
            'sellers' => $sellers,
            'riders' => $riders,
            'menu_items' => $menuItems,
            'orders' => $orders,
            'wallets' => $wallets,
            'transactions' => $transactions,
            'messages' => $messages,
            'verifications' => $verifications
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 2. CREATE ANY ACCOUNT (ADMIN / CUSTOMER / VENDOR / RIDER)
// ============================================================
if ($action === 'create_account') {
    $accType = strtolower(trim($_POST['account_type'] ?? 'student'));
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '012-3456789');
    $password = $_POST['password'] ?? '';
    $stallName = trim($_POST['stall_name'] ?? '');
    $campusLocation = trim($_POST['campus_location'] ?? 'Main Campus');
    $vehicleType = trim($_POST['vehicle_type'] ?? 'Motorcycle');
    $vehiclePlate = strtoupper(trim($_POST['vehicle_plate'] ?? 'MCL 1234'));

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        echo json_encode(['success' => false, 'error' => 'Valid full name, email, and password (min 6 chars) are required.']);
        exit;
    }

    try {
        // Check duplicate across all 3 account tables
        $dup = $pdo->prepare("
            SELECT email FROM users WHERE lower(email) = lower(:e)
            UNION SELECT email FROM sellers WHERE lower(email) = lower(:e)
            UNION SELECT email FROM riders WHERE lower(email) = lower(:e)
            LIMIT 1
        ");
        $dup->execute(['e' => $email]);
        if ($dup->fetch()) {
            echo json_encode(['success' => false, 'error' => 'An account with this email already exists.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $shortUser = explode('@', $email)[0] . '_' . rand(100, 999);

        if ($accType === 'seller' || $accType === 'vendor') {
            if ($stallName === '') {
                echo json_encode(['success' => false, 'error' => 'Stall / Cafe Name is required for a Vendor account.']);
                exit;
            }
            $st = $pdo->prepare("
                INSERT INTO sellers (stall_name, owner_name, email, password_hash, phone, campus_location, is_open)
                VALUES (:sn, :on, :em, :pw, :ph, :loc, true)
                RETURNING id
            ");
            $st->execute(['sn' => $stallName, 'on' => $fullName, 'em' => $email, 'pw' => $hash, 'ph' => $phone, 'loc' => $campusLocation]);
            $sid = (int)$st->fetchColumn();

            $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'seller', 0.00) ON CONFLICT (wallet_key) DO NOTHING")
                ->execute(['k' => 'seller_' . $sid, 'n' => $stallName . ' (Vendor E-Wallet)']);
            $pdo->prepare("INSERT INTO user_profiles (profile_key, full_name, email, phone, stall_name, campus_location) VALUES (:k, :n, :e, :p, :s, :c) ON CONFLICT (profile_key) DO NOTHING")
                ->execute(['k' => 'seller_' . $sid, 'n' => $fullName . ' (' . $stallName . ')', 'e' => $email, 'p' => $phone, 's' => $stallName, 'c' => $campusLocation]);

            echo json_encode(['success' => true, 'message' => "Vendor stall \"$stallName\" created successfully!"]);
            exit;
        }

        if ($accType === 'rider' || $accType === 'runner') {
            $st = $pdo->prepare("
                INSERT INTO riders (rider_name, email, password_hash, phone, vehicle_type, vehicle_plate, is_online, current_zone, total_delivered, earnings_today, rating)
                VALUES (:rn, :em, :pw, :ph, :vt, :vp, true, :zn, 0, 0.00, 5.0)
                RETURNING id
            ");
            $st->execute(['rn' => $fullName, 'em' => $email, 'pw' => $hash, 'ph' => $phone, 'vt' => $vehicleType, 'vp' => $vehiclePlate, 'zn' => $campusLocation]);
            $rid = (int)$st->fetchColumn();

            $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'rider', 0.00) ON CONFLICT (wallet_key) DO NOTHING")
                ->execute(['k' => 'rider_' . $rid, 'n' => $fullName . ' (Campus Runner)']);
            $pdo->prepare("INSERT INTO user_profiles (profile_key, full_name, email, phone, campus_location, vehicle_info) VALUES (:k, :n, :e, :p, :c, :v) ON CONFLICT (profile_key) DO NOTHING")
                ->execute(['k' => 'rider_' . $rid, 'n' => $fullName . ' (Campus Runner)', 'e' => $email, 'p' => $phone, 'c' => $campusLocation, 'v' => $vehicleType . ' · ' . $vehiclePlate]);

            echo json_encode(['success' => true, 'message' => "Rider account \"$fullName\" created successfully!"]);
            exit;
        }

        if ($accType === 'admin') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS admins (
                    id SERIAL PRIMARY KEY,
                    username VARCHAR(100) NOT NULL UNIQUE,
                    email VARCHAR(150) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    full_name VARCHAR(150) NOT NULL,
                    phone VARCHAR(30),
                    avatar_url TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                );
            ");
            $st = $pdo->prepare("
                INSERT INTO admins (username, email, password_hash, full_name, phone)
                VALUES (:u, :em, :pw, :fn, :ph)
                RETURNING id
            ");
            $st->execute(['u' => $shortUser, 'em' => $email, 'pw' => $hash, 'fn' => $fullName, 'ph' => $phone]);
            $aid = (int)$st->fetchColumn();

            $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'admin', 999.00) ON CONFLICT (wallet_key) DO NOTHING")
                ->execute(['k' => 'admin_' . $aid, 'n' => $fullName]);
            $pdo->prepare("INSERT INTO user_profiles (profile_key, full_name, email, phone, campus_location) VALUES (:k, :n, :e, :p, :c) ON CONFLICT (profile_key) DO NOTHING")
                ->execute(['k' => 'admin_' . $aid, 'n' => $fullName, 'e' => $email, 'p' => $phone, 'c' => $campusLocation]);

            echo json_encode(['success' => true, 'message' => "Admin account \"$fullName\" created in admins table!"]);
            exit;
        }

        // Customer / Student ONLY in `users` table
        $st = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, role, phone)
            VALUES (:u, :em, :pw, :fn, 'Student', :ph)
            RETURNING id
        ");
        $st->execute(['u' => $shortUser, 'em' => $email, 'pw' => $hash, 'fn' => $fullName, 'ph' => $phone]);
        $uid = (int)$st->fetchColumn();

        $pdo->prepare("INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, 'student', 50.00) ON CONFLICT (wallet_key) DO NOTHING")
            ->execute(['k' => 'student_' . $uid, 'n' => $fullName]);
        $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description) VALUES (:k, 'topup', 50.00, 'Account Created by Super Admin')")
            ->execute(['k' => 'student_' . $uid]);
        $pdo->prepare("INSERT INTO user_profiles (profile_key, full_name, email, phone, campus_location) VALUES (:k, :n, :e, :p, :c) ON CONFLICT (profile_key) DO NOTHING")
            ->execute(['k' => 'student_' . $uid, 'n' => $fullName, 'e' => $email, 'p' => $phone, 'c' => $campusLocation]);

        if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncFoodDeliveryNode($pdo); }

        echo json_encode(['success' => true, 'message' => "Customer account \"$fullName\" created successfully!"]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 3. EDIT / DELETE USER (CUSTOMER / ADMIN)
// ============================================================
if ($action === 'edit_user') {
    $id = (int)($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $newRole = trim($_POST['role'] ?? 'Student');
    $newPassword = $_POST['password'] ?? '';

    if ($id <= 0 || $fullName === '' || $email === '') {
        echo json_encode(['success' => false, 'error' => 'User ID, name, and email are required.']);
        exit;
    }

    try {
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                echo json_encode(['success' => false, 'error' => 'New password must be at least 6 characters.']);
                exit;
            }
            $pdo->prepare("UPDATE users SET full_name = :fn, email = :em, phone = :ph, role = :rl, password_hash = :pw WHERE id = :id")
                ->execute(['fn' => $fullName, 'em' => $email, 'ph' => $phone, 'rl' => $newRole, 'pw' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
        } else {
            $pdo->prepare("UPDATE users SET full_name = :fn, email = :em, phone = :ph, role = :rl WHERE id = :id")
                ->execute(['fn' => $fullName, 'em' => $email, 'ph' => $phone, 'rl' => $newRole, 'id' => $id]);
        }
        echo json_encode(['success' => true, 'message' => 'User updated successfully!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_user') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid user ID.']);
        exit;
    }
    if ((string)$id === (string)($_SESSION['user_id'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'You cannot delete your own currently logged-in Admin account.']);
        exit;
    }
    try {
        $pdo->prepare("DELETE FROM wallets WHERE wallet_key IN (:k1, :k2)")->execute(['k1' => 'student_' . $id, 'k2' => 'admin_' . $id]);
        $pdo->prepare("DELETE FROM user_profiles WHERE profile_key IN (:k1, :k2)")->execute(['k1' => 'student_' . $id, 'k2' => 'admin_' . $id]);
        $pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 4. VENDOR / STALL CONTROLS
// ============================================================
if ($action === 'toggle_stall') {
    $id = (int)($_POST['id'] ?? 0);
    $isOpen = filter_var($_POST['is_open'] ?? true, FILTER_VALIDATE_BOOLEAN);
    try {
        $pdo->prepare("UPDATE sellers SET is_open = :o WHERE id = :id")
            ->execute(['o' => $isOpen ? 'true' : 'false', 'id' => $id]);
        echo json_encode(['success' => true, 'is_open' => $isOpen]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'edit_stall') {
    $id = (int)($_POST['id'] ?? 0);
    $stallName = trim($_POST['stall_name'] ?? '');
    $ownerName = trim($_POST['owner_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $campusLocation = trim($_POST['campus_location'] ?? 'Main Campus');
    $operatingHours = trim($_POST['operating_hours'] ?? '8:00 AM - 6:00 PM');
    $newPassword = $_POST['password'] ?? '';

    try {
        if ($newPassword !== '' && strlen($newPassword) >= 6) {
            $pdo->prepare("UPDATE sellers SET stall_name = :sn, owner_name = :on, email = :em, phone = :ph, campus_location = :loc, operating_hours = :oh, password_hash = :pw WHERE id = :id")
                ->execute(['sn' => $stallName, 'on' => $ownerName, 'em' => $email, 'ph' => $phone, 'loc' => $campusLocation, 'oh' => $operatingHours, 'pw' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
        } else {
            $pdo->prepare("UPDATE sellers SET stall_name = :sn, owner_name = :on, email = :em, phone = :ph, campus_location = :loc, operating_hours = :oh WHERE id = :id")
                ->execute(['sn' => $stallName, 'on' => $ownerName, 'em' => $email, 'ph' => $phone, 'loc' => $campusLocation, 'oh' => $operatingHours, 'id' => $id]);
        }
        echo json_encode(['success' => true, 'message' => 'Vendor stall updated!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_stall') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM menu_items WHERE seller_id = :id")->execute(['id' => $id]);
        $pdo->prepare("DELETE FROM wallets WHERE wallet_key = :k")->execute(['k' => 'seller_' . $id]);
        $pdo->prepare("DELETE FROM user_profiles WHERE profile_key = :k")->execute(['k' => 'seller_' . $id]);
        $pdo->prepare("DELETE FROM sellers WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Stall and its menu items deleted.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 5. RIDER / RUNNER CONTROLS
// ============================================================
if ($action === 'toggle_rider') {
    $id = (int)($_POST['id'] ?? 0);
    $isOnline = filter_var($_POST['is_online'] ?? true, FILTER_VALIDATE_BOOLEAN);
    try {
        $pdo->prepare("UPDATE riders SET is_online = :o WHERE id = :id")
            ->execute(['o' => $isOnline ? 'true' : 'false', 'id' => $id]);
        echo json_encode(['success' => true, 'is_online' => $isOnline]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'edit_rider') {
    $id = (int)($_POST['id'] ?? 0);
    $riderName = trim($_POST['rider_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $vehicleType = trim($_POST['vehicle_type'] ?? 'Motorcycle');
    $vehiclePlate = strtoupper(trim($_POST['vehicle_plate'] ?? ''));
    $zone = trim($_POST['current_zone'] ?? 'Main Campus');
    $newPassword = $_POST['password'] ?? '';

    try {
        if ($newPassword !== '' && strlen($newPassword) >= 6) {
            $pdo->prepare("UPDATE riders SET rider_name = :rn, email = :em, phone = :ph, vehicle_type = :vt, vehicle_plate = :vp, current_zone = :zn, password_hash = :pw WHERE id = :id")
                ->execute(['rn' => $riderName, 'em' => $email, 'ph' => $phone, 'vt' => $vehicleType, 'vp' => $vehiclePlate, 'zn' => $zone, 'pw' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
        } else {
            $pdo->prepare("UPDATE riders SET rider_name = :rn, email = :em, phone = :ph, vehicle_type = :vt, vehicle_plate = :vp, current_zone = :zn WHERE id = :id")
                ->execute(['rn' => $riderName, 'em' => $email, 'ph' => $phone, 'vt' => $vehicleType, 'vp' => $vehiclePlate, 'zn' => $zone, 'id' => $id]);
        }
        echo json_encode(['success' => true, 'message' => 'Rider updated!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_rider') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("UPDATE orders SET rider_id = NULL WHERE rider_id = :id")->execute(['id' => $id]);
        $pdo->prepare("DELETE FROM wallets WHERE wallet_key = :k")->execute(['k' => 'rider_' . $id]);
        $pdo->prepare("DELETE FROM user_profiles WHERE profile_key = :k")->execute(['k' => 'rider_' . $id]);
        $pdo->prepare("DELETE FROM riders WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Rider account deleted.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 6. MENU & DISH CONTROLS (ALL STALLS)
// ============================================================
if ($action === 'save_dish') {
    $id = (int)($_POST['id'] ?? 0);
    $sellerId = (int)($_POST['seller_id'] ?? 1);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'local');
    $price = (float)($_POST['price'] ?? 5.00);
    $prepMins = (int)($_POST['prep_mins'] ?? 10);
    $stockQty = (int)($_POST['stock_quantity'] ?? 50);
    $badge = trim($_POST['badge'] ?? 'SPECIAL');
    $desc = trim($_POST['description'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $isAvailable = filter_var($_POST['is_available'] ?? ($stockQty > 0), FILTER_VALIDATE_BOOLEAN);

    if ($title === '') {
        echo json_encode(['success' => false, 'error' => 'Dish title is required.']);
        exit;
    }

    // Handle uploaded dish photo if provided
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);
            $fname = 'dish_admin_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . '/' . $fname)) {
                $imageUrl = 'uploads/' . $fname;
            }
        }
    }

    try {
        if ($id > 0) {
            $pdo->prepare("
                UPDATE menu_items
                SET seller_id = :sid, name = :nm, category = :cat, price = :pr, prep_mins = :pm,
                    stock_quantity = :sq, badge = :bg, description = :ds,
                    image_url = CASE WHEN :img != '' THEN :img ELSE image_url END,
                    is_available = :av
                WHERE id = :id
            ")->execute([
                'sid' => $sellerId, 'nm' => $title, 'cat' => $category, 'pr' => $price,
                'pm' => $prepMins, 'sq' => $stockQty, 'bg' => $badge, 'ds' => $desc,
                'img' => $imageUrl, 'av' => $isAvailable ? 'true' : 'false', 'id' => $id
            ]);
            echo json_encode(['success' => true, 'message' => 'Dish updated across campus menu!']);
        } else {
            $pdo->prepare("
                INSERT INTO menu_items (seller_id, name, category, price, prep_mins, stock_quantity, badge, description, image_url, is_available)
                VALUES (:sid, :nm, :cat, :pr, :pm, :sq, :bg, :ds, :img, :av)
            ")->execute([
                'sid' => $sellerId, 'nm' => $title, 'cat' => $category, 'pr' => $price,
                'pm' => $prepMins, 'sq' => $stockQty, 'bg' => $badge, 'ds' => $desc,
                'img' => $imageUrl, 'av' => $isAvailable ? 'true' : 'false'
            ]);
            echo json_encode(['success' => true, 'message' => 'New dish published to campus menu!']);
        }
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'toggle_dish') {
    $id = (int)($_POST['id'] ?? 0);
    $avail = filter_var($_POST['is_available'] ?? true, FILTER_VALIDATE_BOOLEAN);
    try {
        $pdo->prepare("UPDATE menu_items SET is_available = :av WHERE id = :id")
            ->execute(['av' => $avail ? 'true' : 'false', 'id' => $id]);
        echo json_encode(['success' => true, 'is_available' => $avail]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_dish') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM menu_items WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Dish permanently deleted.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 7. ORDER LIFECYCLE OVERRIDES
// ============================================================
if ($action === 'update_order') {
    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $riderId = isset($_POST['rider_id']) && $_POST['rider_id'] !== '' ? (int)$_POST['rider_id'] : null;

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid order ID.']);
        exit;
    }

    try {
        if ($status !== '' && isset($_POST['rider_id'])) {
            $pdo->prepare("UPDATE orders SET status = :st, rider_id = :rid WHERE id = :id")
                ->execute(['st' => $status, 'rid' => $riderId ?: null, 'id' => $id]);
        } elseif ($status !== '') {
            $pdo->prepare("UPDATE orders SET status = :st WHERE id = :id")
                ->execute(['st' => $status, 'id' => $id]);
        } elseif (isset($_POST['rider_id'])) {
            $pdo->prepare("UPDATE orders SET rider_id = :rid WHERE id = :id")
                ->execute(['rid' => $riderId ?: null, 'id' => $id]);
        }
        $commRes = null;
        if (in_array(strtolower($status), ['completed', 'delivered'], true)) {
            $stOc = $pdo->prepare("SELECT order_code FROM orders WHERE id = :id LIMIT 1");
            $stOc->execute(['id' => $id]);
            $ocVal = $stOc->fetchColumn();
            if ($ocVal) {
                $commRes = unifood_apply_order_commission($pdo, (string)$ocVal);
            }
        }
        $msg = 'Order updated by Super Admin!';
        if (!empty($commRes['charged']) && ($commRes['total_commission'] ?? 0) > 0) {
            $msg .= ' 10% vendor commission (RM ' . number_format((float)$commRes['total_commission'], 2) . ') credited to Platform E-Wallet.';
        }
        echo json_encode(['success' => true, 'message' => $msg, 'platform_commission' => $commRes['total_commission'] ?? 0.00]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_order') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $stCode = $pdo->prepare("SELECT order_code FROM orders WHERE id = :id LIMIT 1");
        $stCode->execute(['id' => $id]);
        $oCode = $stCode->fetchColumn();
        if ($oCode) {
            $pdo->prepare("DELETE FROM order_messages WHERE order_code = :c")->execute(['c' => $oCode]);
        }
        $pdo->prepare("DELETE FROM order_items WHERE order_id = :id")->execute(['id' => $id]);
        $pdo->prepare("DELETE FROM orders WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Order deleted permanently.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'clear_all_orders') {
    try {
        $pdo->exec("DELETE FROM order_messages; DELETE FROM order_items; DELETE FROM orders;");
        echo json_encode(['success' => true, 'message' => 'All orders and order chats cleared!']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 8. E-WALLET FULL FINANCIAL CONTROL
// ============================================================
if ($action === 'adjust_wallet') {
    $walletKey = trim($_POST['wallet_key'] ?? '');
    $mode = trim($_POST['mode'] ?? 'credit'); // credit | deduct | set
    $amount = (float)($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? 'Admin E-Wallet Adjustment');

    if ($walletKey === '' || $amount < 0) {
        echo json_encode(['success' => false, 'error' => 'Valid wallet key and non-negative amount required.']);
        exit;
    }

    try {
        $st = $pdo->prepare("SELECT balance FROM wallets WHERE wallet_key = :k LIMIT 1");
        $st->execute(['k' => $walletKey]);
        $row = $st->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'error' => 'Wallet not found.']);
            exit;
        }
        $cur = (float)$row['balance'];
        if ($mode === 'credit') {
            $newBal = $cur + $amount;
            $txType = 'topup';
            $txAmt = $amount;
        } elseif ($mode === 'deduct') {
            $newBal = max(0.0, $cur - $amount);
            $txType = 'payment';
            $txAmt = -min($cur, $amount);
        } else {
            $newBal = $amount;
            $diff = $newBal - $cur;
            $txType = $diff >= 0 ? 'topup' : 'payment';
            $txAmt = $diff;
        }

        $pdo->prepare("UPDATE wallets SET balance = :b, updated_at = CURRENT_TIMESTAMP WHERE wallet_key = :k")
            ->execute(['b' => $newBal, 'k' => $walletKey]);
        $pdo->prepare("INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description) VALUES (:k, :t, :a, :d)")
            ->execute(['k' => $walletKey, 't' => $txType, 'a' => $txAmt, 'd' => '👑 ' . $note]);

        echo json_encode(['success' => true, 'balance' => round($newBal, 2), 'message' => 'Wallet balance updated to RM ' . number_format($newBal, 2)]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 9. CHAT MODERATION & DIRECT ADMIN MESSAGING
// ============================================================
if ($action === 'send_chat') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($orderCode === '' || $message === '') {
        echo json_encode(['success' => false, 'error' => 'Order code and message are required.']);
        exit;
    }
    try {
        $adminName = $_SESSION['full_name'] ?? 'Super Admin (UniFood)';
        $pdo->prepare("INSERT INTO order_messages (order_code, sender_role, sender_name, message) VALUES (:c, 'admin', :n, :m)")
            ->execute(['c' => $orderCode, 'n' => '👑 ' . $adminName, 'm' => $message]);
        echo json_encode(['success' => true, 'message' => 'Admin message posted to order ' . $orderCode]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete_chat') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM order_messages WHERE id = :id")->execute(['id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Chat message removed.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// ============================================================
// 10. EMAIL VERIFICATION LOG CLEANUP
// ============================================================
if ($action === 'clear_verifications') {
    try {
        $pdo->exec("DELETE FROM email_verifications");
        echo json_encode(['success' => true, 'message' => 'Verification logs cleared.']);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Unknown admin action: ' . $action]);
