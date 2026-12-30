<?php
require_once __DIR__ . '/auth_guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    unifood_destroy_session();
    header('Location: login.php');
    exit;
}

unifood_require_login();

// Sync saved custom profile & avatar from PostgreSQL user_profiles table
try {
    $dsnProf = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '5432', getenv('DB_DATABASE') ?: 'unifood');
    $pdoProf = new PDO($dsnProf, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
    $rawRoleKey = strtolower(trim($_SESSION['role'] ?? 'student'));
    if ($rawRoleKey === 'admin' || $rawRoleKey === 'superadmin') {
        $pKey = 'admin_' . (string)($_SESSION['user_id'] ?? '1');
    } elseif (strpos($rawRoleKey, 'seller') !== false || strpos($rawRoleKey, 'vendor') !== false) {
        $pKey = 'seller_' . ((int)($_SESSION['seller_id'] ?? 1) ?: 1);
    } elseif (strpos($rawRoleKey, 'rider') !== false || strpos($rawRoleKey, 'runner') !== false) {
        $pKey = 'rider_' . ((int)($_SESSION['rider_id'] ?? 1) ?: 1);
    } else {
        $pKey = 'student_' . (string)($_SESSION['user_id'] ?? '1');
    }
    $stmtProf = $pdoProf->prepare('SELECT * FROM user_profiles WHERE profile_key = :k LIMIT 1');
    $stmtProf->execute(['k' => $pKey]);
    $savedProf = $stmtProf->fetch();
    if ($savedProf) {
        if (!empty($savedProf['full_name'])) $_SESSION['full_name'] = $savedProf['full_name'];
        if (!empty($savedProf['phone'])) $_SESSION['phone'] = $savedProf['phone'];
        if (!empty($savedProf['stall_name'])) $_SESSION['stall_name'] = $savedProf['stall_name'];
        if (!empty($savedProf['campus_location'])) $_SESSION['campus_location'] = $savedProf['campus_location'];
        if (!empty($savedProf['vehicle_info'])) $_SESSION['vehicle'] = $savedProf['vehicle_info'];
        $_SESSION['avatar_url'] = $savedProf['avatar_url'] ?: null;
        $_SESSION['profile_customized'] = true;
    }
} catch (Throwable $e) {
    // Table may not exist on first load
}

$fullName = $_SESSION['full_name'] ?? 'Campus student';
$role = $_SESSION['role'] ?? 'Student';
if (strtolower($role) === 'admin' || strtolower($role) === 'superadmin') {
    $role = 'Administrator';
} elseif (strtolower($role) === 'student' || strtolower($role) === 'pelajar') {
    $role = 'Student';
} elseif (strtolower($role) === 'guest' || strtolower($role) === 'tetamu') {
    $role = 'Guest';
} elseif (strtolower($role) === 'seller' || strtolower($role) === 'vendor') {
    $isAlBaekSession = (
        stripos($fullName, 'al baek') !== false ||
        stripos($fullName, 'albaek') !== false ||
        stripos($_SESSION['username'] ?? '', 'albaek') !== false
    );
    if (!$isAlBaekSession && empty($_SESSION['profile_customized']) && empty($_SESSION['seller_id'])) {
        $_SESSION['stall_name'] = 'Cafe Abang Mirul';
        $_SESSION['seller_id'] = 1;
        $_SESSION['campus_location'] = 'Main Campus';
        if (stripos($fullName, 'Cafe Abang Mirul') === false) {
            $fullName = 'Cafe Abang Mirul (Stall Owner)';
            $_SESSION['full_name'] = $fullName;
        }
    }
    $verifiedStall = $_SESSION['stall_name'] ?? 'Cafe Abang Mirul';
    $role = 'Vendor · ' . $verifiedStall;
} elseif (strtolower($role) === 'rider' || strtolower($role) === 'runner') {
    $role = 'Campus Runner';
}

$words = preg_split('/\s+/', trim($fullName));
if (count($words) >= 2) {
    $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
} else {
    $initials = strtoupper(substr($fullName, 0, 2));
}

$userAvatar = $_SESSION['avatar_url'] ?? null;

$activePage = $activePage ?? 'explore';
$pageTitleEsc = htmlspecialchars($pageTitle ?? 'UniFood | Campus food, made easy', ENT_QUOTES, 'UTF-8');
$fullNameEsc = htmlspecialchars((string)$fullName, ENT_QUOTES, 'UTF-8');
$roleEsc = htmlspecialchars((string)$role, ENT_QUOTES, 'UTF-8');
$initialsEsc = htmlspecialchars((string)$initials, ENT_QUOTES, 'UTF-8');
$userAvatarEsc = $userAvatar ? htmlspecialchars((string)$userAvatar, ENT_QUOTES, 'UTF-8') : '';
$avatarBoxStyle = $userAvatar ? 'position:relative; overflow:hidden; padding:0;' : 'position:relative;';
$currentUserJson = json_encode([
    'id' => (string)($_SESSION['user_id'] ?? 'guest'),
    'username' => (string)($_SESSION['username'] ?? 'guest'),
    'fullName' => (string)$fullName,
    'role' => (string)($_SESSION['role'] ?? 'Student'),
    'isAdmin' => in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true),
    'portal' => (string)$activePage,
    'sellerId' => (int)($_SESSION['seller_id'] ?? 1),
    'riderId' => (int)($_SESSION['rider_id'] ?? 1),
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$sessionRoleLower = strtolower(trim($_SESSION['role'] ?? ''));
$isSuperAdmin = in_array($sessionRoleLower, ['admin', 'superadmin'], true);
$isVendorRole = in_array($sessionRoleLower, ['seller', 'vendor'], true);
$isRiderRole  = in_array($sessionRoleLower, ['rider', 'runner'], true);
$homeHref = $isSuperAdmin ? 'admin.php' : ($isVendorRole ? 'vendor.php' : ($isRiderRole ? 'rider.php' : 'index.php'));
$navAdminClass   = $activePage === 'admin'     ? 'nav-item active' : 'nav-item';
$navExploreClass = $activePage === 'explore'   ? 'nav-item active' : 'nav-item';
$navOrdersClass  = $activePage === 'orders'    ? 'nav-item active' : 'nav-item';
$navFavClass     = $activePage === 'favorites' ? 'nav-item active' : 'nav-item';
$navVendorClass    = $activePage === 'vendor'           ? 'nav-item active' : 'nav-item';
$navAnalyticsClass = $activePage === 'vendor_analytics' ? 'nav-item active' : 'nav-item';
$navRiderClass     = $activePage === 'rider'            ? 'nav-item active' : 'nav-item';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitleEsc ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Noto+Sans+SC:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <script id="current-user-boot" type="application/json"><?= $currentUserJson ?></script>
    <script>
        window.CURRENT_USER = JSON.parse(document.getElementById('current-user-boot').textContent || '{}');
    </script>
    <style>
        :root {
            --forest: #1e462c;
            --forest-deep: #183a24;
            --forest-hover: #112a1a;
            --accent-green: #2d6641;
            --accent-warm: #b89146;
            --gold: #c6a052;
            --gold-soft: #f5eedc;
            --gold-text: #8c6a27;
            --lime: #e8d9b5;
            --bg-page: #f5f1e8;
            --bg-sidebar: #183a24;
            --surface: #fffdf9;
            --card-light-green: #f2ece0;
            --text-dark: #181b18;
            --text-muted: #686256;
            --border-color: #e4dccb;
            --pill-active-bg: #1e462c;
            --pill-inactive-bg: #fffdf9;
            --pill-inactive-border: #dfd6c3;
            --font-sans: "DM Sans", "Noto Sans Tamil", "Noto Sans SC", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --font-serif: "DM Sans", "Noto Sans Tamil", "Noto Sans SC", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--bg-page);
            background-image: radial-gradient(rgba(184, 145, 70, 0.06) 1px, transparent 0);
            background-size: 28px 28px;
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            -webkit-font-smoothing: antialiased;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        .product-price,
        .stat-value,
        .stat-val,
        .kpi-val,
        #top-wallet-balance,
        #sidebar-wallet-badge,
        #ewallet-modal-balance {
            font-variant-numeric: tabular-nums;
        }

        /* LUXURY FOREST SIDEBAR (matches welcome.php green) */
        aside.sidebar {
            width: 260px;
            background: linear-gradient(180deg, #2d6641 0%, #1e462c 48%, #112a1a 100%);
            border-right: 1px solid rgba(198, 160, 82, 0.22);
            display: flex;
            flex-direction: column;
            padding: 24px 18px 20px;
            flex-shrink: 0;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow-y: auto;
            z-index: 20;
            color: #f3ede0;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            color: #f8f4ea;
            cursor: pointer;
            padding: 2px 4px 18px;
            border-bottom: 1px solid rgba(198, 160, 82, 0.18);
        }

        .logo-badge {
            width: 38px;
            height: 38px;
            background: rgba(198, 160, 82, 0.14);
            border: 1px solid rgba(198, 160, 82, 0.42);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #dfc07a;
            flex-shrink: 0;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .logo-title {
            font-family: var(--font-sans);
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: #fbf8f0;
            line-height: 1.05;
            display: flex;
            align-items: baseline;
        }

        .logo-title span.dot {
            color: var(--gold);
            font-size: 26px;
            line-height: 1;
        }

        .logo-tagline {
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(223, 192, 122, 0.78);
            margin-top: 3px;
        }

        .nav-links {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .nav-item {
            width: 100%;
            border: 1px solid transparent;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            color: rgba(243, 237, 224, 0.72);
            cursor: pointer;
            transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease;
            text-align: left;
            position: relative;
        }

        .nav-item-left {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .nav-item svg {
            color: rgba(223, 192, 122, 0.65);
            flex-shrink: 0;
            transition: color 0.16s ease;
        }

        .nav-item:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.05);
        }

        .nav-item:hover svg {
            color: #e6c882;
        }

        .nav-item.active {
            background: rgba(198, 160, 82, 0.13);
            border-color: rgba(198, 160, 82, 0.32);
            color: #f4dfab;
            font-weight: 600;
        }

        .nav-item.active svg {
            color: #e6c882;
        }

        .nav-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 6px;
            background: rgba(198, 160, 82, 0.16);
            color: #ead196;
            display: none;
        }

        .nav-badge.visible {
            display: inline-block;
        }

        /* Sidebar Eco Privilege Card */
        .sidebar-eco {
            margin-top: auto;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(198, 160, 82, 0.24);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 14px;
            cursor: pointer;
            transition: border-color 0.16s ease, background-color 0.16s ease;
            position: relative;
        }

        .sidebar-eco:hover {
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(198, 160, 82, 0.45);
        }

        .sidebar-eco.active {
            border-color: var(--gold);
            background: rgba(198, 160, 82, 0.14);
        }

        .eco-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 7px;
        }

        .sidebar-eco .eco-icon {
            color: #dfc07a;
            display: inline-flex;
            align-items: center;
        }

        .eco-status-pill {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.09);
            color: rgba(243, 237, 224, 0.8);
        }

        .sidebar-eco.active .eco-status-pill {
            background: var(--gold);
            color: #112a1a;
        }

        .sidebar-eco h4 {
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            color: #fbf8f0;
            line-height: 1.3;
            margin-bottom: 4px;
        }

        .sidebar-eco p {
            font-size: 11.5px;
            color: rgba(243, 237, 224, 0.65);
            line-height: 1.45;
        }

        .sidebar-eco .eco-highlight {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #e6c882;
            margin-top: 8px;
            display: block;
        }

        /* Sidebar User Profile */
        .sidebar-user {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid rgba(198, 160, 82, 0.18);
            flex-shrink: 0;
        }

        .user-left {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            padding: 4px;
            margin: -4px;
            border-radius: 9px;
            transition: background 0.15s;
        }

        .user-left:hover {
            background: rgba(255, 255, 255, 0.06);
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: rgba(198, 160, 82, 0.2);
            border: 1px solid rgba(198, 160, 82, 0.45);
            color: #f3dfb0;
            font-size: 11.5px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-info h5 {
            font-size: 12.5px;
            font-weight: 600;
            color: #fbf8f0;
        }

        .user-info p {
            font-size: 10.5px;
            color: rgba(243, 237, 224, 0.6);
        }

        .logout-btn {
            background: none;
            border: none;
            color: rgba(243, 237, 224, 0.6);
            cursor: pointer;
            padding: 6px;
            display: flex;
            align-items: center;
            border-radius: 8px;
            transition: all 0.15s;
        }

        .logout-btn:hover {
            color: #f7b0a8;
            background: rgba(201, 59, 43, 0.16);
        }

        /* MAIN CONTENT */
        main.main-content {
            flex: 1;
            padding: 24px 44px 60px;
            max-width: 1260px;
            min-width: 0;
        }

        /* Top Bar */
        .top-nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-bottom: 28px;
            position: relative;
        }

        .campus-selector-wrap {
            position: relative;
        }

        .campus-selector {
            font-size: 12.5px;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 3px;
            background: transparent;
            border: none;
            text-align: left;
            cursor: pointer;
            padding: 6px 10px;
            margin: -6px -10px;
            border-radius: 12px;
            transition: background 0.15s;
        }

        .campus-selector:hover {
            background: #f2f5ee;
        }

        .campus-dropdown {
            font-weight: 800;
            color: var(--text-dark);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .sub-location {
            color: #5b695d;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .sub-location span.sparkle {
            color: #6b9a3d;
            font-size: 11px;
        }

        .campus-menu {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            width: 270px;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 16px 36px rgba(24, 39, 28, 0.12);
            padding: 8px;
            display: none;
            z-index: 50;
        }

        .campus-menu.open {
            display: block;
        }

        .campus-option {
            width: 100%;
            border: none;
            background: transparent;
            text-align: left;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 2px;
            transition: background 0.15s;
        }

        .campus-option:hover {
            background: #f3f6ef;
        }

        .campus-option.selected {
            background: #eaf1e3;
        }

        .campus-option strong {
            font-size: 13px;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .campus-option span {
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Pickup / Delivery Mode Switcher */
        .mode-switch {
            display: inline-flex;
            align-items: center;
            background: #ede7da;
            border: 1px solid var(--border-color);
            border-radius: 9px;
            padding: 3px;
            gap: 2px;
        }

        .mode-btn {
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.16s ease;
        }

        .mode-btn:hover {
            color: var(--text-dark);
        }

        .mode-btn.active {
            background: #fffdf9;
            color: var(--forest);
            box-shadow: 0 2px 8px rgba(18, 43, 32, 0.08);
        }

        .drawer-mode-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #ede7da;
            border: 1px solid #dfd6c3;
            border-radius: 10px;
            padding: 4px;
            gap: 4px;
        }

        .drawer-mode-tab {
            border: none;
            background: transparent;
            padding: 9px 10px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.16s ease;
            text-align: center;
        }

        .drawer-mode-tab.active {
            background: var(--forest);
            color: #f5e5bd;
            box-shadow: 0 3px 10px rgba(18, 43, 32, 0.18);
        }

        .delivery-input {
            width: 100%;
            margin-top: 8px;
            padding: 8px 11px;
            border-radius: 8px;
            border: 1px solid #dbd2bf;
            background: #fffdf9;
            font-size: 12.5px;
            color: var(--text-dark);
            outline: none;
        }

        .delivery-input:focus {
            border-color: var(--gold);
        }

        .help-btn {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            border: 1px solid var(--border-color);
            background: var(--surface);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s;
        }

        .help-btn:hover {
            background: #f2ece0;
            border-color: #cfc4ad;
            color: var(--text-dark);
        }

        .bag-btn {
            height: 38px;
            padding: 0 16px;
            border-radius: 9px;
            background: linear-gradient(135deg, #2d6641 0%, #1e462c 60%, #183a24 100%);
            color: #f6e7c1;
            border: 1px solid rgba(198, 160, 82, 0.35);
            font-weight: 600;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: transform 0.15s, background 0.15s, box-shadow 0.15s;
            box-shadow: 0 4px 14px rgba(17, 42, 26, 0.22);
        }

        .bag-btn:hover {
            background: #0a1912;
            box-shadow: 0 6px 18px rgba(18, 43, 32, 0.22);
        }

        .bag-btn.bump {
            transform: scale(1.06);
        }

        /* Page Headers */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 22px;
            gap: 16px;
            flex-wrap: wrap;
        }

        .header-title h1 {
            font-family: var(--font-sans);
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.6px;
            line-height: 1.15;
            color: var(--forest);
            margin-bottom: 4px;
        }

        .header-title p {
            font-size: 13.5px;
            color: var(--text-muted);
        }

        .header-tag {
            font-size: 12.5px;
            color: var(--forest);
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--surface);
            border: 1px solid var(--border-color);
            cursor: pointer;
            padding: 8px 14px;
            border-radius: 8px;
            transition: background 0.14s, border-color 0.14s, color 0.14s;
            text-decoration: none;
        }

        .header-tag:hover {
            background: var(--gold-soft);
            border-color: #d6bf8d;
            color: var(--forest);
        }

        /* Editorial Luxury Hero Banner (exact welcome.php forest green background) */
        .hero-banner {
            background: radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
            border-radius: 18px;
            padding: 36px 42px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            margin-bottom: 26px;
            border: 1px solid rgba(198, 160, 82, 0.34);
            box-shadow: 0 18px 42px rgba(17, 42, 26, 0.22), inset 0 0 0 1px rgba(255, 255, 255, 0.04);
            color: #fbf8f0;
        }

        .hero-banner::before {
            content: "";
            position: absolute;
            inset: 10px;
            border: 1px solid rgba(198, 160, 82, 0.15);
            border-radius: 12px;
            pointer-events: none;
        }

        .banner-content {
            max-width: 530px;
            z-index: 2;
        }

        .banner-eyebrow {
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #dfc07a;
            margin-bottom: 10px;
        }

        .banner-content h2 {
            font-family: var(--font-sans);
            font-size: 31px;
            font-weight: 700;
            line-height: 1.16;
            letter-spacing: -0.7px;
            color: #fbf8f0;
            margin-bottom: 12px;
        }

        .banner-content h2 em {
            font-style: normal;
            color: #e7cb88;
        }

        .banner-content p {
            font-size: 13.5px;
            color: rgba(246, 241, 230, 0.78);
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .banner-cta {
            background: linear-gradient(135deg, #c9a456 0%, #b58d3d 100%);
            color: #112a1a;
            border: none;
            padding: 11px 22px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.01em;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: filter 0.15s, transform 0.15s;
            text-decoration: none;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
        }

        .banner-cta:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
        }

        .banner-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
            cursor: pointer;
        }

        .banner-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(231, 203, 136, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 4;
            padding: 6px;
            border-radius: 6px;
            transition: color 0.18s ease, transform 0.18s ease;
        }

        .banner-arrow:hover {
            color: #f3dfb0;
            transform: translateY(-50%) scale(1.15);
        }

        .banner-arrow.prev {
            left: 12px;
        }

        .banner-arrow.next {
            right: 12px;
        }

        .banner-dots {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 6px;
            z-index: 3;
        }

        .banner-dot {
            width: 8px;
            height: 3px;
            border-radius: 2px;
            background: rgba(231, 203, 136, 0.3);
            border: none;
            cursor: pointer;
            padding: 0;
            transition: all 0.2s ease;
        }

        .banner-dot.active {
            width: 24px;
            background: #dfc07a;
        }

        /* Spotlight Search & Sort Card */
        .search-spotlight-card {
            background: #fffdf9;
            border: 1px solid #e4dccb;
            border-top: 2.5px solid #c6a052;
            border-radius: 16px;
            padding: 16px 20px 15px;
            margin-bottom: 18px;
            box-shadow: 0 12px 30px rgba(30, 70, 44, 0.075);
        }

        .search-spotlight-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 11px;
            flex-wrap: wrap;
        }

        .search-spotlight-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--forest);
            letter-spacing: -0.1px;
        }

        .search-spotlight-label .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #c6a052;
            display: inline-block;
        }

        .search-kbd-hint {
            font-size: 11.5px;
            color: #7a7365;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .search-kbd-hint kbd {
            background: #f5eedc;
            border: 1px solid #dfd3b8;
            color: #1e462c;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 5px;
        }

        .controls-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-container {
            flex: 1;
            min-width: 240px;
            position: relative;
        }

        .search-icon-badge {
            position: absolute;
            left: 9px;
            top: 50%;
            transform: translateY(-50%);
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--forest);
            color: #f4dfab;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            box-shadow: 0 3px 10px rgba(30, 70, 44, 0.22);
            transition: transform 0.18s ease, background 0.18s ease;
        }

        .search-container:focus-within .search-icon-badge {
            background: #2d6641;
            transform: translateY(-50%) scale(1.05);
        }

        .search-input {
            width: 100%;
            height: 54px;
            background: #ffffff;
            border: 1.5px solid #d5cab5;
            border-radius: 13px;
            padding: 0 46px 0 56px;
            font-size: 15px;
            font-weight: 500;
            color: var(--text-dark);
            outline: none;
            box-shadow: inset 0 1px 2px rgba(17, 42, 26, 0.03);
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }

        .search-input::placeholder {
            color: #847c6e;
            font-weight: 400;
        }

        .search-input:hover {
            border-color: #b8a98a;
        }

        .search-input:focus {
            border-color: var(--forest);
            background: #fffefb;
            box-shadow: 0 0 0 4px rgba(198, 160, 82, 0.24), 0 6px 18px rgba(30, 70, 44, 0.08);
        }

        .clear-search {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: #f2ece0;
            color: #1e462c;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease;
        }

        .clear-search:hover {
            background: #e5dac5;
        }

        .clear-search.visible {
            display: flex;
        }

        .sort-select {
            height: 54px;
            min-width: 185px;
            background: #ffffff;
            border: 1.5px solid #d5cab5;
            border-radius: 13px;
            padding: 0 16px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--forest);
            cursor: pointer;
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .sort-select:hover {
            border-color: #b8a98a;
        }

        .sort-select:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 4px rgba(198, 160, 82, 0.2);
        }

        .quick-search-row {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-top: 11px;
            flex-wrap: wrap;
        }

        .quick-search-title {
            font-size: 11.5px;
            font-weight: 600;
            color: #7a7365;
            margin-right: 2px;
        }

        .quick-search-chip {
            background: #f7f3ea;
            border: 1px solid #e4dccb;
            color: #2f3b33;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .quick-search-chip:hover {
            background: var(--forest);
            border-color: var(--forest);
            color: #f4dfab;
        }

        /* Category Filter Pills */
        .categories-pills {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 32px;
            overflow-x: auto;
            padding-bottom: 4px;
        }

        .cat-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid var(--pill-inactive-border);
            background: var(--pill-inactive-bg);
            color: #464e47;
            cursor: pointer;
            transition: background-color 0.14s, border-color 0.14s, color 0.14s;
            white-space: nowrap;
        }

        .cat-pill:hover {
            border-color: #c9c7be;
            background: #f3f2ed;
            color: var(--text-dark);
        }

        .cat-pill.active {
            background-color: var(--pill-active-bg);
            color: #ffffff;
            border-color: var(--pill-active-bg);
            font-weight: 600;
        }

        /* Products Grid */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 18px;
        }

        .section-header h3 {
            font-family: var(--font-sans);
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -0.4px;
            color: var(--forest);
        }

        .section-header p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .fresh-picks {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--forest);
            background: var(--surface);
            border: 1px solid var(--border-color);
            padding: 7px 13px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.14s, border-color 0.14s;
        }

        .fresh-picks:hover {
            background: var(--gold-soft);
            border-color: #d6bf8d;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .product-card {
            background: var(--surface);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(18, 43, 32, 0.035);
        }

        .product-card:hover {
            border-color: #cbb075;
            box-shadow: 0 14px 32px rgba(18, 43, 32, 0.08);
            transform: translateY(-2px);
        }

        .product-thumb {
            height: 165px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-thumb img {
            transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .product-card:hover .product-thumb img {
            transform: scale(1.07);
        }

        .card-live-chip {
            position: absolute;
            bottom: 10px;
            left: 10px;
            z-index: 3;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(17, 42, 26, 0.72);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: #f4dfab;
            border: 1px solid rgba(198, 160, 82, 0.45);
            border-radius: 999px;
            padding: 3px 8px;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            pointer-events: none;
            opacity: 0.92;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .product-card:hover .card-live-chip {
            background: rgba(30, 70, 44, 0.92);
            transform: scale(1.04);
        }

        /* LIVE PHOTO DISH STAGE (Apple Live Photo-inspired cinema view) */
        .live-photo-stage {
            position: relative;
            height: 250px;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 16px;
            background: #111813;
            border: 1px solid #dfd6c3;
            cursor: pointer;
            user-select: none;
            perspective: 900px;
            box-shadow: 0 12px 28px rgba(17, 42, 26, 0.14);
        }

        .live-photo-stage.expanded {
            position: fixed;
            inset: 24px;
            height: auto;
            z-index: 12000;
            border-radius: 18px;
            margin: 0;
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.65);
            border: 1px solid rgba(198, 160, 82, 0.45);
        }

        .live-photo-tilt {
            width: 100%;
            height: 100%;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .live-photo-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transform: scale(1.02);
            filter: saturate(1.04) contrast(1.02);
            transition: filter 0.35s ease;
            will-change: transform, filter;
        }

        .live-photo-stage.playing .live-photo-img {
            animation: livePhotoMotion 3.2s cubic-bezier(0.37, 0, 0.63, 1) forwards;
        }

        .live-photo-stage.looping.playing .live-photo-img {
            animation: livePhotoLoop 5.6s ease-in-out infinite alternate;
        }

        @keyframes livePhotoMotion {
            0%   { transform: scale(1.01) translate3d(0%, 0%, 0); filter: saturate(1.02) brightness(0.99); }
            22%  { transform: scale(1.09) translate3d(-1.8%, -1.4%, 0) rotate(-0.45deg); filter: saturate(1.13) brightness(1.04) contrast(1.04); }
            58%  { transform: scale(1.14) translate3d(1.6%, -0.8%, 0) rotate(0.4deg); filter: saturate(1.16) brightness(1.06) contrast(1.05); }
            82%  { transform: scale(1.07) translate3d(-0.7%, 0.9%, 0) rotate(-0.2deg); filter: saturate(1.09) brightness(1.02); }
            100% { transform: scale(1.02) translate3d(0%, 0%, 0); filter: saturate(1.04) brightness(1); }
        }

        @keyframes livePhotoLoop {
            0%   { transform: scale(1.02) translate3d(-1.4%, 0.6%, 0) rotate(-0.35deg); filter: saturate(1.06) brightness(1.01); }
            50%  { transform: scale(1.13) translate3d(1.2%, -1.2%, 0) rotate(0.4deg); filter: saturate(1.15) brightness(1.05) contrast(1.04); }
            100% { transform: scale(1.08) translate3d(-0.9%, -0.6%, 0) rotate(-0.2deg); filter: saturate(1.10) brightness(1.03); }
        }

        /* Specular studio light sweep & cursor sheen */
        .live-photo-sheen {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(circle at var(--mx, 50%) var(--my, 50%), rgba(255, 248, 226, 0.22) 0%, transparent 52%);
            opacity: 0;
            transition: opacity 0.25s ease;
            z-index: 2;
        }

        .live-photo-stage:hover .live-photo-sheen,
        .live-photo-stage.playing .live-photo-sheen {
            opacity: 1;
        }

        .live-photo-sweep {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(115deg, transparent 28%, rgba(255, 248, 224, 0.24) 48%, transparent 66%);
            transform: translateX(-115%);
            z-index: 2;
        }

        .live-photo-stage.playing .live-photo-sweep {
            animation: liveLightSweep 2.4s ease-in-out forwards;
        }

        .live-photo-stage.looping.playing .live-photo-sweep {
            animation: liveLightSweep 4.2s ease-in-out infinite;
        }

        @keyframes liveLightSweep {
            0%   { transform: translateX(-115%); opacity: 0; }
            25%  { opacity: 1; }
            80%  { opacity: 0.7; }
            100% { transform: translateX(125%); opacity: 0; }
        }

        /* Category ambient life effects (steam for hot food, sparkles for cold drinks & treats) */
        .live-fx-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 3;
            opacity: 0;
            transition: opacity 0.45s ease;
        }

        .live-photo-stage.playing .live-fx-layer {
            opacity: 1;
        }

        .steam-wisp {
            position: absolute;
            bottom: 18%;
            width: 68px;
            height: 120px;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.36) 0%, rgba(255, 255, 255, 0.08) 55%, transparent 75%);
            filter: blur(12px);
            animation: riseSteam 2.6s ease-out infinite;
        }

        .steam-wisp.s1 { left: 26%; animation-delay: 0s; }
        .steam-wisp.s2 { left: 46%; width: 82px; animation-delay: 0.65s; }
        .steam-wisp.s3 { left: 64%; animation-delay: 1.25s; }

        @keyframes riseSteam {
            0%   { transform: translateY(28px) scale(0.75) translateX(0); opacity: 0; }
            25%  { opacity: 0.62; }
            70%  { opacity: 0.3; }
            100% { transform: translateY(-95px) scale(1.45) translateX(14px); opacity: 0; }
        }

        .sparkle-dot {
            position: absolute;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: radial-gradient(circle, #ffffff 0%, rgba(244, 223, 171, 0.8) 45%, transparent 75%);
            box-shadow: 0 0 12px rgba(255, 245, 210, 0.9);
            animation: liveSparkle 2.1s ease-in-out infinite;
        }

        .sparkle-dot.k1 { top: 26%; left: 30%; animation-delay: 0.1s; }
        .sparkle-dot.k2 { top: 44%; left: 66%; width: 13px; height: 13px; animation-delay: 0.7s; }
        .sparkle-dot.k3 { top: 64%; left: 42%; width: 8px; height: 8px; animation-delay: 1.2s; }
        .sparkle-dot.k4 { top: 32%; left: 54%; width: 9px; height: 9px; animation-delay: 1.6s; }

        @keyframes liveSparkle {
            0%, 100% { transform: scale(0.2); opacity: 0; }
            50%      { transform: scale(1.25); opacity: 0.95; }
        }

        /* Top LIVE badge & bottom controls */
        .live-badge-pill {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 5;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(17, 42, 26, 0.76);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(244, 223, 171, 0.45);
            color: #f4dfab;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .live-photo-stage.playing .live-badge-pill {
            background: rgba(198, 160, 82, 0.94);
            color: #112a1a;
            border-color: #f4dfab;
        }

        .live-photo-stage.playing .live-ring-svg {
            animation: liveRingSpin 2.4s linear infinite;
        }

        @keyframes liveRingSpin {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }

        .live-controls-bar {
            position: absolute;
            left: 10px;
            right: 10px;
            bottom: 10px;
            z-index: 5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .live-ctrl-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(17, 42, 26, 0.76);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: #fbf8f0;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .live-ctrl-btn:hover {
            background: rgba(30, 70, 44, 0.94);
            border-color: rgba(244, 223, 171, 0.55);
        }

        .live-ctrl-btn.active {
            background: rgba(198, 160, 82, 0.92);
            color: #112a1a;
            border-color: #f4dfab;
        }

        .live-progress-track {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: rgba(255, 255, 255, 0.16);
            z-index: 6;
            overflow: hidden;
        }

        .live-progress-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #e7cb88, #c6a052);
        }

        .live-photo-stage.playing .live-progress-fill {
            animation: liveProgressBar 3.2s linear forwards;
        }

        .live-photo-stage.looping.playing .live-progress-fill {
            width: 100%;
            animation: none;
        }

        @keyframes liveProgressBar {
            from { width: 0%; }
            to   { width: 100%; }
        }

        .product-thumb.warm-peach {
            background: linear-gradient(135deg, #f6e7d7, #efd6be);
        }

        .product-thumb.sage-green {
            background: linear-gradient(135deg, #e4eedc, #d4e4c8);
        }

        .product-thumb.warm-sand {
            background: linear-gradient(135deg, #f1e3d3, #e5cdb3);
        }

        .product-thumb.soft-mint {
            background: linear-gradient(135deg, #e2efe9, #cde3da);
        }

        .product-thumb.cream-gold {
            background: linear-gradient(135deg, #f5ecd7, #eadbb9);
        }

        .product-thumb.berry-cream {
            background: linear-gradient(135deg, #f3e4e2, #e8ceca);
        }

        .thumb-tag {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.7px;
            color: #36483a;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .like-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.95);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #6e7c70;
            font-size: 14px;
            transition: transform 0.15s, color 0.15s;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            z-index: 2;
        }

        .like-btn:hover {
            transform: scale(1.1);
            color: #d94343;
        }

        .like-btn.liked {
            color: #e03b3b;
            background: #fff5f5;
        }

        .product-body {
            padding: 16px 18px 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-stall-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .product-stall {
            font-size: 11px;
            font-weight: 700;
            color: #7b8a7d;
        }

        .product-rating {
            font-size: 11px;
            font-weight: 700;
            color: var(--gold-text);
            background: var(--gold-soft);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .product-title {
            font-family: var(--font-sans);
            font-size: 16px;
            font-weight: 700;
            color: var(--forest);
            margin-bottom: 5px;
            line-height: 1.3;
            letter-spacing: -0.2px;
        }

        .product-meta {
            font-size: 12.5px;
            color: var(--text-muted);
            margin-bottom: 14px;
            line-height: 1.5;
        }

        .product-footer {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #eee7da;
        }

        .product-price {
            font-size: 15.5px;
            font-weight: 700;
            color: var(--forest);
        }

        .product-prep {
            font-size: 11.5px;
            color: var(--text-muted);
            font-weight: 500;
            margin-left: 5px;
        }

        .add-cart-btn {
            background: var(--forest);
            color: #f6e7c1;
            border: 1px solid rgba(198, 160, 82, 0.35);
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
        }

        .add-cart-btn:hover {
            background: #112a1a;
            border-color: var(--gold);
        }

        .add-cart-btn.added {
            background: var(--gold-soft);
            color: var(--forest);
            border-color: #d6bf8d;
        }

        /* Empty State */
        .empty-state {
            background: #ffffff;
            border: 1px dashed #cfd8cb;
            border-radius: 20px;
            padding: 48px 24px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .empty-state h4 {
            font-size: 17px;
            font-weight: 800;
            margin: 12px 0 6px;
        }

        .empty-state p {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }

        .empty-state a,
        .empty-state button {
            background: var(--forest);
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        /* Orders Page */
        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .order-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .order-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f0f3ed;
            padding-bottom: 14px;
        }

        .order-code-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #eaf1e3;
            color: var(--forest);
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 800;
        }

        .order-status-steps {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            color: var(--forest);
        }

        .order-live-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--forest);
            position: relative;
            vertical-align: middle;
            margin-right: 5px;
        }

        .order-live-dot.is-moving::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            border: 1.5px solid rgba(45, 102, 65, 0.55);
            animation: ufStepRingPulse 1.8s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }

        /* Minimalist Luxury Order Progress Stepper */
        .uf-stepper-card {
            background: #fafaf8;
            border: 1px solid #efede7;
            border-radius: 16px;
            padding: 20px 26px 17px;
            margin: 2px 0;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }

        .uf-stepper {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            width: 100%;
        }

        .uf-step-node {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
            min-width: 68px;
            position: relative;
            z-index: 2;
        }

        .uf-step-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            transition: background 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        /* Completed step: solid filled dark circle with crisp white checkmark */
        .uf-step-node.is-done .uf-step-circle {
            background: #1e462c;
            border: 1.5px solid #1e462c;
            color: #ffffff;
        }

        /* Active step: white circle with crisp outline + centered dot + moving light halo */
        .uf-step-node.is-active .uf-step-circle {
            background: #ffffff;
            border: 1.5px solid #1e462c;
            box-shadow: 0 0 0 4px rgba(45, 102, 65, 0.08);
        }

        .uf-step-node.is-active .uf-step-circle::after {
            content: '';
            position: absolute;
            inset: -5px;
            border-radius: 50%;
            border: 1.5px solid rgba(45, 102, 65, 0.45);
            animation: ufStepRingPulse 1.9s cubic-bezier(0.22, 1, 0.36, 1) infinite;
            pointer-events: none;
        }

        .uf-step-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #1e462c;
            box-shadow: 0 0 10px rgba(45, 102, 65, 0.55);
            animation: ufStepDotGlow 1.9s ease-in-out infinite;
        }

        /* Upcoming / Pending step: subtle hollow light ring */
        .uf-step-node.is-pending .uf-step-circle {
            background: #ffffff;
            border: 1.5px solid #e7e5e0;
        }

        .uf-step-label {
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.01em;
            color: #8c8a85;
            text-align: center;
            line-height: 1.25;
            white-space: nowrap;
        }

        .uf-step-node.is-done .uf-step-label {
            color: #5b635d;
            font-weight: 500;
        }

        .uf-step-node.is-active .uf-step-label {
            color: #1e462c;
            font-weight: 700;
        }

        /* Connector line between circles with clean side gaps matching reference */
        .uf-step-line {
            flex: 1 1 auto;
            height: 2px;
            margin: 16px 8px 0;
            border-radius: 999px;
            background: #e9e7e2;
            position: relative;
            overflow: hidden;
        }

        .uf-step-line.is-done {
            background: #1e462c;
        }

        /* Moving light gliding smoothly along active/completed tracks (disabled on delivered) */
        .uf-stepper-card:not(.is-delivered) .uf-step-line.is-done::after {
            content: '';
            position: absolute;
            top: -1px;
            bottom: -1px;
            left: -45%;
            width: 45%;
            background: linear-gradient(90deg, transparent 0%, rgba(167, 243, 208, 0.7) 45%, rgba(255, 255, 255, 0.98) 65%, transparent 100%);
            animation: ufStepLightMove 2.1s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }

        .uf-stepper-card:not(.is-delivered) .uf-step-line.is-leading::after {
            content: '';
            position: absolute;
            top: -1px;
            bottom: -1px;
            left: -40%;
            width: 40%;
            background: linear-gradient(90deg, transparent 0%, rgba(45, 102, 65, 0.55) 55%, rgba(167, 243, 208, 0.85) 75%, transparent 100%);
            animation: ufStepLightMove 2.1s cubic-bezier(0.4, 0, 0.2, 1) 0.35s infinite;
        }

        /* Delivered / Completed state: completely calm, zero moving light */
        .uf-stepper-card.is-delivered .uf-step-circle::after,
        .uf-stepper-card.is-delivered .uf-step-line::after,
        .uf-stepper-card.is-delivered .uf-step-dot {
            animation: none !important;
            display: none !important;
        }

        @keyframes ufStepLightMove {
            0%   { left: -45%; opacity: 0.25; }
            25%  { opacity: 1; }
            85%  { opacity: 0.95; }
            100% { left: 105%; opacity: 0.15; }
        }

        @keyframes ufStepRingPulse {
            0%   { transform: scale(0.92); opacity: 0.75; }
            70%  { transform: scale(1.26); opacity: 0; }
            100% { transform: scale(1.26); opacity: 0; }
        }

        @keyframes ufStepDotGlow {
            0%, 100% { transform: scale(1); box-shadow: 0 0 6px rgba(45, 102, 65, 0.45); }
            50%      { transform: scale(1.16); box-shadow: 0 0 14px rgba(45, 102, 65, 0.85); }
        }

        @media (max-width: 640px) {
            .uf-stepper-card {
                padding: 16px 12px 14px;
            }
            .uf-step-node {
                min-width: 48px;
                gap: 7px;
            }
            .uf-step-circle {
                width: 28px;
                height: 28px;
            }
            .uf-step-dot {
                width: 8px;
                height: 8px;
            }
            .uf-step-line {
                margin: 13px 4px 0;
            }
            .uf-step-label {
                font-size: 10px;
                white-space: normal;
            }
        }

        .order-items-summary {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13.5px;
        }

        .order-item-line {
            display: flex;
            justify-content: space-between;
            color: #364539;
        }

        .order-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #f0f3ed;
        }

        .order-actions {
            display: flex;
            gap: 8px;
        }

        .btn-outline {
            background: #ffffff;
            border: 1px solid var(--border-color);
            color: var(--text-dark);
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-outline:hover {
            background: #f3f6f0;
        }

        .btn-primary-sm {
            background: var(--forest);
            border: none;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        /* Bag Drawer */
        .drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(20, 32, 23, 0.36);
            backdrop-filter: blur(2px);
            z-index: 90;
            display: none;
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .drawer-backdrop.open {
            display: block;
            opacity: 1;
        }

        .bag-drawer {
            position: fixed;
            top: 0;
            right: 0;
            width: min(420px, 100vw);
            height: 100vh;
            background: #ffffff;
            z-index: 100;
            box-shadow: -16px 0 40px rgba(20, 34, 24, 0.14);
            display: flex;
            flex-direction: column;
            transform: translateX(100%);
            transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .bag-drawer.open {
            transform: translateX(0);
        }

        .drawer-header {
            padding: 22px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .drawer-header h3 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.4px;
        }

        .close-drawer-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background: #ffffff;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .pickup-box {
            background: #f4f7f0;
            border: 1px solid #e2e9dc;
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 12.5px;
        }

        .pickup-box strong {
            display: block;
            color: var(--forest);
            margin-bottom: 6px;
        }

        .pickup-select {
            width: 100%;
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid #d5dfd0;
            background: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
        }

        .bag-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0f3ed;
        }

        .bag-item-info h5 {
            font-size: 13.5px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .bag-item-info p {
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .bag-item-info .item-price {
            font-size: 12.5px;
            font-weight: 800;
            color: var(--forest);
            margin-top: 4px;
        }

        .qty-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f3f6ef;
            padding: 4px 6px;
            border-radius: 9px;
        }

        .qty-btn {
            width: 24px;
            height: 24px;
            border: none;
            border-radius: 6px;
            background: #ffffff;
            color: var(--text-dark);
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qty-val {
            font-size: 12.5px;
            font-weight: 800;
            min-width: 16px;
            text-align: center;
        }

        .eco-check-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #eef4e6;
            border: 1px solid #d8e5c8;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 12.5px;
            cursor: pointer;
        }

        .eco-check-row input {
            accent-color: var(--forest);
            width: 16px;
            height: 16px;
        }

        .drawer-footer {
            padding: 18px 24px 22px;
            border-top: 1px solid var(--border-color);
            background: #fbfcfa;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .summary-line.total {
            font-size: 15.5px;
            font-weight: 800;
            color: var(--text-dark);
            margin: 10px 0 14px;
            padding-top: 8px;
            border-top: 1px solid var(--border-color);
        }

        .checkout-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            background: var(--forest);
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            transition: background 0.15s;
        }

        .checkout-btn:hover {
            background: var(--forest-hover);
        }

        .checkout-btn:disabled {
            background: #b8c2b9;
            cursor: not-allowed;
        }

        /* Modal */
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(20, 32, 23, 0.48);
            backdrop-filter: blur(4px);
            z-index: 9999;
            display: none;
            align-items: flex-start;
            justify-content: center;
            padding: 5vh 20px 24px;
            overflow-y: auto;
        }

        .modal-backdrop.open {
            display: flex;
        }

        .modal-card {
            background: #ffffff;
            width: min(480px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 22px;
            padding: 24px 26px;
            box-shadow: 0 24px 48px rgba(18, 32, 22, 0.22);
            position: relative;
            margin: 0 auto;
        }

        .modal-card h3 {
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.6px;
            margin-bottom: 8px;
        }

        .modal-card p {
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.55;
            margin-bottom: 16px;
        }

        .faq-step {
            background: #f5f8f2;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 10px;
            font-size: 12.5px;
        }

        .faq-step strong {
            display: block;
            color: var(--forest);
            margin-bottom: 3px;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #1b2e21;
            color: #ffffff;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 12px 28px rgba(18, 34, 22, 0.24);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 150;
            transform: translateY(80px);
            opacity: 0;
            pointer-events: none;
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        .toast-action {
            background: var(--lime);
            color: var(--forest);
            border: none;
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 800;
            cursor: pointer;
        }

        @media (max-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }

            aside.sidebar {
                width: 100%;
                height: auto;
                position: static;
                border-right: none;
                border-bottom: 1px solid var(--border-color);
            }

            main.main-content {
                padding: 20px;
            }

            .hero-banner {
                flex-direction: column;
                padding: 26px 20px;
            }

            .banner-visual {
                margin-top: 20px;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ==========================================
           UTEM CAMPUS MAP SECTION STYLES
           ========================================== */
        .campus-map-section {
            background: var(--surface);
            border: 1px solid var(--border-color);
            border-top: 2px solid var(--gold);
            border-radius: 16px;
            margin-bottom: 26px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(18, 43, 32, 0.04);
            position: relative;
            overflow: hidden;
        }

        .map-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid #ede6d8;
        }

        .map-header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .map-badge-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--forest);
            color: #e7cb88;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .map-title-wrap h3 {
            font-family: var(--font-sans);
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
            color: var(--forest);
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .map-title-wrap p {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0;
        }

        .map-filter-pills {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .map-mode-toggle {
            display: inline-flex;
            background: #e9efe4;
            padding: 3px;
            border-radius: 999px;
            border: 1px solid #d4e0cf;
            gap: 3px;
        }

        .map-mode-btn {
            background: transparent;
            border: none;
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 11.5px;
            font-weight: 800;
            color: #49634d;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .map-mode-btn.active {
            background: var(--forest);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(30, 61, 41, 0.25);
        }

        .map-filter-btn {
            background: #f4f6f1;
            border: 1px solid #e0e6db;
            color: var(--text-dark);
            padding: 6px 13px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .map-filter-btn:hover {
            background: #e8eee2;
            border-color: #c8d6bf;
        }

        .map-filter-btn.active {
            background: var(--forest);
            color: #ffffff;
            border-color: var(--forest);
            box-shadow: 0 3px 10px rgba(30, 61, 41, 0.2);
        }

        /* Map & Detail Grid */
        .map-grid-container {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 20px;
            align-items: stretch;
        }

        .map-canvas-card {
            background: #edf5ea;
            border: 1px solid #dbe6d6;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
            box-shadow: inset 0 2px 8px rgba(0,0,0,0.02);
            min-height: 440px;
            display: flex;
            flex-direction: column;
        }

        .map-svg-viewport {
            width: 100%;
            height: 100%;
            display: block;
            touch-action: manipulation;
        }

        .map-compass {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(0,0,0,0.06);
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 800;
            color: var(--forest);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            pointer-events: none;
        }

        .map-compass-arrow {
            width: 0;
            height: 0;
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
            border-bottom: 7px solid #e84838;
            margin-bottom: 1px;
        }

        .map-legend-overlay {
            position: absolute;
            bottom: 12px;
            left: 12px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(30, 61, 41, 0.1);
            border-radius: 10px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-dark);
            box-shadow: 0 4px 14px rgba(0,0,0,0.05);
            pointer-events: none;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        /* SVG Pin styling & Animations */
        .map-pin {
            cursor: pointer;
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
            outline: none;
        }

        .map-pin:hover {
            transform: scale(1.18);
        }

        .map-pin.active {
            transform: scale(1.28);
        }

        .map-pin .pin-halo {
            opacity: 0.35;
            animation: pinPulseRing 2.4s infinite ease-out;
            transform-origin: center;
        }

        .map-pin.active .pin-halo {
            opacity: 0.65;
            animation: pinActiveRing 1.5s infinite ease-out;
        }

        @keyframes pinPulseRing {
            0% { r: 12; opacity: 0.45; }
            50% { r: 24; opacity: 0.12; }
            100% { r: 30; opacity: 0; }
        }

        @keyframes pinActiveRing {
            0% { r: 14; opacity: 0.8; stroke-width: 2.5; }
            100% { r: 34; opacity: 0; stroke-width: 0.5; }
        }

        /* Side Detail Panel */
        .map-detail-panel {
            background: #fbfdf9;
            border: 1px solid #e2ebd9;
            border-radius: 16px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .cafe-status-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            background: #e5f5e4;
            color: #1e5a2b;
            margin-bottom: 10px;
        }

        .cafe-status-tag .live-dot {
            width: 7px;
            height: 7px;
            background: #2ebd47;
            border-radius: 50%;
            box-shadow: 0 0 6px #2ebd47;
            animation: liveBlink 1.8s infinite;
        }

        @keyframes liveBlink {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }

        .cafe-detail-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--forest);
            letter-spacing: -0.4px;
            margin-bottom: 4px;
            line-height: 1.25;
        }

        .cafe-detail-location {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .cafe-stats-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 16px;
        }

        .cafe-stat-box {
            background: #ffffff;
            border: 1px solid #e6eedf;
            border-radius: 12px;
            padding: 10px 12px;
        }

        .cafe-stat-box .stat-label {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .cafe-stat-box .stat-val {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--forest);
        }

        .cafe-stalls-section {
            background: #ffffff;
            border: 1px solid #e6eedf;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 16px;
        }

        .cafe-stalls-header {
            font-size: 12px;
            font-weight: 800;
            color: var(--forest);
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cafe-stalls-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .stall-chip {
            background: #f1f6ec;
            color: #2b4f35;
            padding: 4px 8px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid #e0ecd8;
        }

        .cafe-highlight-dish {
            background: linear-gradient(135deg, #f7fbf3 0%, #edf5e7 100%);
            border: 1px dashed #b9d8b1;
            border-radius: 11px;
            padding: 10px 12px;
            font-size: 12px;
            color: #24462e;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cafe-action-group {
            display: flex;
            gap: 10px;
        }

        .btn-cafe-select {
            flex: 1;
            background: var(--forest);
            color: #ffffff;
            border: none;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            box-shadow: 0 4px 14px rgba(30, 61, 41, 0.22);
        }

        .btn-cafe-select:hover {
            background: var(--forest-hover);
            transform: translateY(-1px);
        }

        .btn-cafe-menu {
            background: #ffffff;
            color: var(--forest);
            border: 1px solid #cfddc8;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cafe-menu:hover {
            background: #f1f6ed;
            border-color: #b7ccad;
        }

        /* Quick Pills underneath */
        .cafe-quick-bar {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-top: 14px;
            margin-top: 16px;
            border-top: 1px solid #edf1eb;
            scrollbar-width: thin;
        }

        .cafe-quick-pill {
            background: #ffffff;
            border: 1px solid #dce6d6;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-dark);
            white-space: nowrap;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.18s ease;
            flex-shrink: 0;
        }

        .cafe-quick-pill:hover {
            background: #f3f8ee;
            border-color: #bad3af;
        }

        .cafe-quick-pill.active {
            background: #eef6e9;
            border-color: var(--forest);
            color: var(--forest);
            box-shadow: 0 2px 6px rgba(30, 61, 41, 0.1);
        }

        @media (max-width: 900px) {
            .map-grid-container {
                grid-template-columns: 1fr;
            }
            .map-canvas-card {
                min-height: 380px;
            }
        }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="<?= $homeHref ?>" class="logo-area">
            <div class="logo-badge">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 14h18" />
                    <path d="M5 14a7 7 0 0 0 14 0" />
                    <path d="M8 10V7" />
                    <path d="M12 10V5" />
                    <path d="M16 10V7" />
                </svg>
            </div>
            <div class="logo-text">
                <div class="logo-title">unifood<span class="dot">.</span></div>
                <div class="logo-tagline">UTeM Campus Dining</div>
            </div>
        </a>

        <div class="nav-links">
            <?php if ($isSuperAdmin): ?>
            <a href="admin.php" class="<?= $navAdminClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                    </svg>
                    Admin dashboard
                </span>
                <span class="nav-badge visible">Admin</span>
            </a>
            <a href="vendor_analytics.php" class="<?= $navAnalyticsClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                    Sales analytics
                </span>
            </a>
            <?php endif; ?>
            <?php if (!$isSuperAdmin && !$isVendorRole): ?>
            <a href="index.php" id="nav-browse-food" class="<?= $navExploreClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path>
                        <path d="M7 2v20"></path>
                        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path>
                    </svg>
                    Browse food
                </span>
            </a>
            <a href="index.php#campus-map-section" id="nav-campus-map" class="nav-item">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                        <line x1="8" y1="2" x2="8" y2="18"></line>
                        <line x1="16" y1="6" x2="16" y2="22"></line>
                    </svg>
                    Campus map
                </span>
            </a>
            <a href="orders.php" class="<?= $navOrdersClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    My orders
                </span>
                <span class="nav-badge" id="orders-badge">0</span>
            </a>
            <a href="favorites.php" class="<?= $navFavClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    Saved
                </span>
                <span class="nav-badge" id="favorites-badge">0</span>
            </a>
            <?php endif; ?>
            <?php if ($isVendorRole): ?>
            <a href="vendor.php" class="<?= $navVendorClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Vendor portal
                </span>
            </a>
            <a href="vendor_analytics.php" class="<?= $navAnalyticsClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                    Sales analytics
                </span>
            </a>
            <?php endif; ?>
            <?php if ($isRiderRole): ?>
            <a href="rider.php" class="<?= $navRiderClass ?>">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="18.5" cy="17.5" r="3.5"></circle>
                        <circle cx="5.5" cy="17.5" r="3.5"></circle>
                        <circle cx="15" cy="5" r="1"></circle>
                        <path d="M12 17.5V14l-3-3 4-3 2 3h2"></path>
                    </svg>
                    Rider portal
                </span>
            </a>
            <?php endif; ?>
            <button type="button" class="nav-item" onclick="openEWalletModal()">
                <span class="nav-item-left">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Z"></path>
                        <path d="M16 14h.01"></path>
                        <path d="M2 7V5a2 2 0 0 1 2-2h12"></path>
                    </svg>
                    E-Wallet
                </span>
                <span class="nav-badge visible" id="sidebar-wallet-badge">RM 0.00</span>
            </button>
        </div>

        <?php if (!$isSuperAdmin && !$isVendorRole): ?>
        <div class="sidebar-eco" id="sidebar-eco-card" onclick="toggleEcoPledge()"
            title="Toggle your Bring Your Own Container discount">
            <div class="eco-top">
                <span class="eco-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path>
                    </svg>
                </span>
                <span class="eco-status-pill" id="eco-pill-label">Off</span>
            </div>
            <h4>Bring your own container</h4>
            <p>Use a reusable container at self-pickup to get RM 0.50 off your order.</p>
            <span class="eco-highlight">RM 0.50 discount · Pickup only</span>
        </div>
        <?php else: ?>
        <div style="margin-top:auto;"></div>
        <?php endif; ?>

        <div class="sidebar-user">
            <div class="user-left" onclick="openProfileModal()" title="Edit profile and photo">
                <div class="user-avatar" id="sidebar-user-avatar" style="<?= $avatarBoxStyle ?>">
                    <?php if ($userAvatar): ?>
                        <img src="<?= $userAvatarEsc ?>" alt="Avatar" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
                    <?php else: ?>
                        <?= $initialsEsc ?>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <h5 id="sidebar-user-name"><?= $fullNameEsc ?></h5>
                    <p id="sidebar-user-role"><?= $roleEsc ?> · <span style="color:#dfc07a; font-weight:600;">Edit</span></p>
                </div>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="logout">
                <button class="logout-btn" type="submit" title="Sign out">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </button>
            </form>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <main class="main-content">
        <!-- Top Navbar -->
        <header class="top-nav">
            <div class="top-actions">
                <div data-no-i18n="true" style="display:inline-flex; align-items:center; gap:6px; background:#fffdf9; border:1px solid #e4dccb; border-radius:9px; padding:0 10px; height:36px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#b89146" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                    <select class="unifood-lang-select" aria-label="Language" onchange="setUniFoodLanguage(this.value)" style="border:none; background:transparent; color:#181b18; font-size:12.5px; font-weight:600; cursor:pointer; outline:none; padding-right:2px;">
                        <option value="en">English</option>
                        <option value="ms">Bahasa Melayu</option>
                        <option value="ta">தமிழ்</option>
                        <option value="zh">中文</option>
                    </select>
                </div>
                <button type="button" onclick="openProfileModal()" title="Edit profile" style="display:inline-flex; align-items:center; gap:8px; background:#fffdf9; border:1px solid #e4dccb; color:#181b18; padding:5px 12px 5px 6px; border-radius:9px; font-size:12.5px; font-weight:600; cursor:pointer; transition:border-color 0.14s ease;">
                    <span id="top-user-avatar" style="width:24px; height:24px; border-radius:50%; background:#1e462c; color:#e7cb88; font-size:10.5px; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0;">
                        <?php if ($userAvatar): ?>
                            <img src="<?= $userAvatarEsc ?>" alt="Avatar" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
                        <?php else: ?>
                            <?= $initialsEsc ?>
                        <?php endif; ?>
                    </span>
                    <span id="top-user-name" style="max-width:140px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= $fullNameEsc ?></span>
                </button>
                <?php if (!$isSuperAdmin && !$isVendorRole): ?>
                <div class="mode-switch" role="group" aria-label="Order fulfillment mode">
                    <button type="button" class="mode-btn active" id="top-mode-pickup" onclick="setOrderMode('pickup')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span>Pickup</span>
                    </button>
                    <button type="button" class="mode-btn" id="top-mode-delivery" onclick="setOrderMode('delivery')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18.5" cy="17.5" r="3.5"></circle>
                            <circle cx="5.5" cy="17.5" r="3.5"></circle>
                            <circle cx="15" cy="5" r="1"></circle>
                            <path d="M12 17.5V14l-3-3 4-3 2 3h2"></path>
                        </svg>
                        <span>Delivery</span>
                    </button>
                </div>
                <button class="help-btn" type="button" title="How UniFood works" onclick="openHelpModal()">?</button>
                <button class="bag-btn" id="bag-button" type="button" onclick="openBagDrawer()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <span id="bag-btn-label">Bag 0</span>
                </button>
                <?php endif; ?>
            </div>
        </header>