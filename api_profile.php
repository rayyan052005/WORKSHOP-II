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

    $pdo->exec("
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
        ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url TEXT;
        ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(50);
        ALTER TABLE sellers ADD COLUMN IF NOT EXISTS avatar_url TEXT;
        ALTER TABLE sellers ADD COLUMN IF NOT EXISTS phone VARCHAR(50);
        ALTER TABLE riders ADD COLUMN IF NOT EXISTS avatar_url TEXT;
    ");
} catch (Throwable $e) {
    // Handled gracefully
}

function getCurrentProfileKey(): array {
    $roleRaw = strtolower(trim($_SESSION['role'] ?? 'student'));
    if (strpos($roleRaw, 'admin') !== false) {
        $uid = (string)($_SESSION['user_id'] ?? '1');
        $key = strpos($uid, 'admin_') === 0 ? $uid : ('admin_' . $uid);
        return ['key' => $key, 'role_type' => 'admin', 'id' => $uid];
    }
    if (strpos($roleRaw, 'seller') !== false || strpos($roleRaw, 'vendor') !== false) {
        $sellerId = (int)($_SESSION['seller_id'] ?? 1);
        if ($sellerId <= 0) $sellerId = 1;
        return ['key' => 'seller_' . $sellerId, 'role_type' => 'seller', 'id' => $sellerId];
    }
    if (strpos($roleRaw, 'rider') !== false || strpos($roleRaw, 'runner') !== false) {
        $riderId = (int)($_SESSION['rider_id'] ?? 1);
        if ($riderId <= 0) $riderId = 1;
        return ['key' => 'rider_' . $riderId, 'role_type' => 'rider', 'id' => $riderId];
    }
    $uid = (string)($_SESSION['user_id'] ?? '1');
    return ['key' => 'student_' . $uid, 'role_type' => 'student', 'id' => $uid];
}

$action = $_REQUEST['action'] ?? 'get';
$ident = getCurrentProfileKey();

if ($action === 'get') {
    $profile = [
        'profile_key' => $ident['key'],
        'role_type' => $ident['role_type'],
        'full_name' => $_SESSION['full_name'] ?? 'Campus Student',
        'email' => $_SESSION['username'] ?? '',
        'phone' => $_SESSION['phone'] ?? '012-3456789',
        'stall_name' => $_SESSION['stall_name'] ?? ($ident['role_type'] === 'seller' ? 'Cafe Abang Mirul' : ''),
        'campus_location' => $_SESSION['campus_location'] ?? 'Main Campus',
        'vehicle_info' => $_SESSION['vehicle'] ?? ($ident['role_type'] === 'rider' ? 'Motorcycle (Honda EX5) · MCL 4821' : ''),
        'avatar_url' => $_SESSION['avatar_url'] ?? null
    ];

    if ($pdo) {
        try {
            $stmt = $pdo->prepare('SELECT * FROM user_profiles WHERE profile_key = :k LIMIT 1');
            $stmt->execute(['k' => $ident['key']]);
            $row = $stmt->fetch();
            if ($row) {
                if (!empty($row['full_name'])) $profile['full_name'] = $row['full_name'];
                if (!empty($row['email'])) $profile['email'] = $row['email'];
                if (!empty($row['phone'])) $profile['phone'] = $row['phone'];
                if (!empty($row['stall_name'])) $profile['stall_name'] = $row['stall_name'];
                if (!empty($row['campus_location'])) $profile['campus_location'] = $row['campus_location'];
                if (!empty($row['vehicle_info'])) $profile['vehicle_info'] = $row['vehicle_info'];
                $profile['avatar_url'] = $row['avatar_url'];
            } elseif ($ident['role_type'] === 'seller') {
                $stmtS = $pdo->prepare('SELECT owner_name, stall_name, email, campus_location, avatar_url, phone FROM sellers WHERE id = :id LIMIT 1');
                $stmtS->execute(['id' => (int)$ident['id']]);
                $sRow = $stmtS->fetch();
                if ($sRow) {
                    $profile['stall_name'] = $sRow['stall_name'] ?: $profile['stall_name'];
                    $profile['campus_location'] = $sRow['campus_location'] ?: $profile['campus_location'];
                    if (!empty($sRow['email'])) $profile['email'] = $sRow['email'];
                    if (!empty($sRow['phone'])) $profile['phone'] = $sRow['phone'];
                    if (!empty($sRow['avatar_url'])) $profile['avatar_url'] = $sRow['avatar_url'];
                }
            } elseif ($ident['role_type'] === 'rider') {
                $stmtR = $pdo->prepare('SELECT rider_name, email, phone, vehicle_type, vehicle_plate, current_zone, avatar_url FROM riders WHERE id = :id LIMIT 1');
                $stmtR->execute(['id' => (int)$ident['id']]);
                $rRow = $stmtR->fetch();
                if ($rRow) {
                    if (!empty($rRow['rider_name'])) $profile['full_name'] = $rRow['rider_name'];
                    if (!empty($rRow['email'])) $profile['email'] = $rRow['email'];
                    if (!empty($rRow['phone'])) $profile['phone'] = $rRow['phone'];
                    if (!empty($rRow['vehicle_type'])) {
                        $profile['vehicle_info'] = $rRow['vehicle_type'] . (!empty($rRow['vehicle_plate']) ? ' · ' . $rRow['vehicle_plate'] : '');
                    }
                    if (!empty($rRow['current_zone'])) $profile['campus_location'] = $rRow['current_zone'];
                    if (!empty($rRow['avatar_url'])) $profile['avatar_url'] = $rRow['avatar_url'];
                }
            } elseif (is_numeric($ident['id'])) {
                $stmtU = $pdo->prepare('SELECT full_name, email, phone, avatar_url FROM users WHERE id = :id LIMIT 1');
                $stmtU->execute(['id' => (int)$ident['id']]);
                $uRow = $stmtU->fetch();
                if ($uRow) {
                    if (!empty($uRow['full_name'])) $profile['full_name'] = $uRow['full_name'];
                    if (!empty($uRow['email'])) $profile['email'] = $uRow['email'];
                    if (!empty($uRow['phone'])) $profile['phone'] = $uRow['phone'];
                    if (!empty($uRow['avatar_url'])) $profile['avatar_url'] = $uRow['avatar_url'];
                }
            }
        } catch (Throwable $e) {
            // fallback to session
        }
    }

    echo json_encode(['success' => true, 'profile' => $profile]);
    exit;
}

if ($action === 'save') {
    $fullName = trim($_POST['full_name'] ?? ($_SESSION['full_name'] ?? 'Campus User'));
    $email = trim($_POST['email'] ?? ($_SESSION['username'] ?? ''));
    $phone = trim($_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
    $stallName = trim($_POST['stall_name'] ?? ($_SESSION['stall_name'] ?? ''));
    $campusLocation = trim($_POST['campus_location'] ?? ($_SESSION['campus_location'] ?? 'Main Campus'));
    $vehicleInfo = trim($_POST['vehicle_info'] ?? ($_SESSION['vehicle'] ?? ''));
    $removeAvatar = isset($_POST['remove_avatar']) && ($_POST['remove_avatar'] === '1' || $_POST['remove_avatar'] === 'true');

    if ($fullName === '') {
        echo json_encode(['success' => false, 'error' => 'Full name cannot be empty.']);
        exit;
    }

    $avatarUrl = $_SESSION['avatar_url'] ?? null;

    // Handle uploaded profile photo
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $tmpName = $_FILES['avatar']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            echo json_encode(['success' => false, 'error' => 'Invalid image format. Allowed: JPG, PNG, WebP, GIF.']);
            exit;
        }
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $ident['key']);
        $filename = 'profile_' . $safeKey . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . '/' . $filename;
        if (move_uploaded_file($tmpName, $targetPath)) {
            $avatarUrl = 'uploads/' . $filename;
        }
    } elseif ($removeAvatar) {
        $avatarUrl = null;
    }

    // Update Session immediately
    $_SESSION['full_name'] = $fullName;
    if ($email !== '') $_SESSION['username'] = $email;
    $_SESSION['phone'] = $phone;
    $_SESSION['avatar_url'] = $avatarUrl;
    $_SESSION['profile_customized'] = true;

    if ($ident['role_type'] === 'seller') {
        if ($stallName !== '') $_SESSION['stall_name'] = $stallName;
        if ($campusLocation !== '') $_SESSION['campus_location'] = $campusLocation;
    } elseif ($ident['role_type'] === 'rider') {
        if ($vehicleInfo !== '') $_SESSION['vehicle'] = $vehicleInfo;
        if ($campusLocation !== '') $_SESSION['campus_location'] = $campusLocation;
    } else {
        if ($campusLocation !== '') $_SESSION['campus_location'] = $campusLocation;
    }

    if ($pdo) {
        try {
            // 1. Upsert into user_profiles
            $stmtUp = $pdo->prepare("
                INSERT INTO user_profiles (
                    profile_key, full_name, email, phone, stall_name, campus_location, vehicle_info, avatar_url, updated_at
                ) VALUES (
                    :k, :fn, :em, :ph, :sn, :cl, :vi, :av, CURRENT_TIMESTAMP
                )
                ON CONFLICT (profile_key) DO UPDATE SET
                    full_name = EXCLUDED.full_name,
                    email = EXCLUDED.email,
                    phone = EXCLUDED.phone,
                    stall_name = EXCLUDED.stall_name,
                    campus_location = EXCLUDED.campus_location,
                    vehicle_info = EXCLUDED.vehicle_info,
                    avatar_url = EXCLUDED.avatar_url,
                    updated_at = CURRENT_TIMESTAMP
            ");
            $stmtUp->execute([
                'k' => $ident['key'],
                'fn' => $fullName,
                'em' => $email,
                'ph' => $phone,
                'sn' => $stallName,
                'cl' => $campusLocation,
                'vi' => $vehicleInfo,
                'av' => $avatarUrl
            ]);

            // 2. Sync to role-specific table
            if ($ident['role_type'] === 'seller') {
                $stmtS = $pdo->prepare('
                    UPDATE sellers
                    SET owner_name = :fn,
                        stall_name = COALESCE(NULLIF(:sn, \'\'), stall_name),
                        campus_location = COALESCE(NULLIF(:cl, \'\'), campus_location),
                        phone = :ph,
                        avatar_url = :av
                    WHERE id = :id
                ');
                $stmtS->execute([
                    'fn' => $fullName,
                    'sn' => $stallName,
                    'cl' => $campusLocation,
                    'ph' => $phone,
                    'av' => $avatarUrl,
                    'id' => (int)$ident['id']
                ]);
            } elseif ($ident['role_type'] === 'rider') {
                $parts = explode('·', $vehicleInfo);
                $vType = trim($parts[0] ?? 'Motorcycle (Honda EX5)');
                $vPlate = trim($parts[1] ?? 'MCL 4821');
                $stmtR = $pdo->prepare('
                    UPDATE riders
                    SET rider_name = :fn,
                        phone = :ph,
                        vehicle_type = :vt,
                        vehicle_plate = :vp,
                        current_zone = COALESCE(NULLIF(:cl, \'\'), current_zone),
                        avatar_url = :av
                    WHERE id = :id OR user_id = :id
                ');
                $stmtR->execute([
                    'fn' => $fullName,
                    'ph' => $phone,
                    'vt' => $vType,
                    'vp' => $vPlate,
                    'cl' => $campusLocation,
                    'av' => $avatarUrl,
                    'id' => (int)$ident['id']
                ]);
            } elseif (is_numeric($ident['id'])) {
                $stmtU = $pdo->prepare('
                    UPDATE users
                    SET full_name = :fn,
                        phone = :ph,
                        avatar_url = :av
                    WHERE id = :id
                ');
                $stmtU->execute([
                    'fn' => $fullName,
                    'ph' => $phone,
                    'av' => $avatarUrl,
                    'id' => (int)$ident['id']
                ]);
            }
        } catch (Throwable $e) {
            // Ignore DB sync issues if session already updated
        }
    }

    $words = preg_split('/\s+/', trim($fullName));
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($fullName, 0, 2));
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully!',
        'profile' => [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'stall_name' => $stallName,
            'campus_location' => $campusLocation,
            'vehicle_info' => $vehicleInfo,
            'avatar_url' => $avatarUrl,
            'initials' => $initials,
            'role_type' => $ident['role_type']
        ]
    ]);
    exit;
}
