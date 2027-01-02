<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_login(['seller', 'vendor', 'admin', 'superadmin']);

$currentRole = strtolower($_SESSION['role'] ?? '');
$isAdminViewingVendor = in_array($currentRole, ['admin', 'superadmin'], true);

// Allow Admin to switch which stall they are managing via ?seller_id=X
if ($isAdminViewingVendor && isset($_GET['seller_id']) && is_numeric($_GET['seller_id'])) {
    try {
        $dsnSw = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '5432', getenv('DB_DATABASE') ?: 'unifood');
        $pdoSw = new PDO($dsnSw, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2
        ]);
        $stSw = $pdoSw->prepare('SELECT id, stall_name, campus_location FROM sellers WHERE id = :id LIMIT 1');
        $stSw->execute(['id' => (int)$_GET['seller_id']]);
        if ($swRow = $stSw->fetch()) {
            $_SESSION['seller_id'] = (int)$swRow['id'];
            $_SESSION['stall_name'] = $swRow['stall_name'];
            $_SESSION['campus_location'] = $swRow['campus_location'] ?: 'Main Campus';
        }
    } catch (Throwable $e) {}
}

$pageTitle = 'UniFood | Vendor & Seller Portal';
$activePage = 'vendor';

// Verify Vendor identity: 'Vendor (Stall Owner)' / 'seller' defaults to Cafe Abang Mirul unless explicitly AL Baek Cafe
$sessionFullName = $_SESSION['full_name'] ?? '';
$sessionUsername = $_SESSION['username'] ?? '';
$isAlBaekVendor = (
    stripos($sessionFullName, 'al baek') !== false ||
    stripos($sessionFullName, 'albaek') !== false ||
    stripos($sessionUsername, 'albaek') !== false ||
    (isset($_SESSION['seller_id']) && (int)$_SESSION['seller_id'] === 2 && stripos($sessionFullName, 'Vendor (Stall Owner)') === false)
);

if (!$isAlBaekVendor && empty($_SESSION['profile_customized']) && empty($_SESSION['seller_id'])) {
    $_SESSION['stall_name'] = 'Cafe Abang Mirul';
    $_SESSION['campus_location'] = 'Main Campus';
    $_SESSION['seller_id'] = 1;
}

$vendorStallName = $_SESSION['stall_name'] ?? 'Cafe Abang Mirul';
$vendorCampusLocation = $_SESSION['campus_location'] ?? 'Main Campus';
$vendorSellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
$vendorAvatarUrl = $_SESSION['avatar_url'] ?? null;
$vendorIsOpen = true;

// Fetch live menu items & live open/closed status exclusively for this vendor from PostgreSQL
$vendorMenuItems = [];
try {
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_PORT') ?: '5432',
        getenv('DB_DATABASE') ?: 'unifood'
    );
    $pdo = new PDO($dsn, getenv('DB_USERNAME') ?: 'postgres', getenv('DB_PASSWORD') ?: '123', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);

    // Fetch live open/closed status, busy mode, and operating hours from sellers table
    $vendorPrepOffset = 0;
    $vendorOpeningTime = '08:00';
    $vendorClosingTime = '22:00';
    $vendorAutoSchedule = false;

    $stmtOpen = $pdo->prepare("
        SELECT stall_name, campus_location,
               COALESCE(is_open, true) AS is_open,
               COALESCE(prep_offset_mins, 0) AS prep_offset_mins,
               COALESCE(opening_time, '08:00') AS opening_time,
               COALESCE(closing_time, '22:00') AS closing_time,
               COALESCE(auto_schedule, false) AS auto_schedule
        FROM sellers WHERE id = :sid LIMIT 1
    ");
    $stmtOpen->execute(['sid' => $vendorSellerId]);
    if ($sOpenRow = $stmtOpen->fetch()) {
        $vendorIsOpen = (bool)$sOpenRow['is_open'];
        $vendorPrepOffset = (int)$sOpenRow['prep_offset_mins'];
        $vendorOpeningTime = (string)$sOpenRow['opening_time'];
        $vendorClosingTime = (string)$sOpenRow['closing_time'];
        $vendorAutoSchedule = (bool)$sOpenRow['auto_schedule'];
        if (!empty($sOpenRow['stall_name']) && empty($_SESSION['profile_customized'])) {
            $vendorStallName = $sOpenRow['stall_name'];
            $_SESSION['stall_name'] = $vendorStallName;
        }
        if (!empty($sOpenRow['campus_location']) && empty($_SESSION['profile_customized'])) {
            $vendorCampusLocation = $sOpenRow['campus_location'];
            $_SESSION['campus_location'] = $vendorCampusLocation;
        }
    }

    $sql = '
        SELECT m.id, m.seller_id, m.name AS title, m.category, m.price, m.prep_mins AS "prepMins",
               m.badge, m.description AS desc, m.is_available AS available,
               COALESCE(m.stock_quantity, 50) AS quantity,
               m.image_url AS "imageUrl",
               COALESCE(m.addons_json, \'[]\') AS "addonsJson",
               s.stall_name AS stall, s.campus_location
        FROM menu_items m
        LEFT JOIN sellers s ON m.seller_id = s.id
    ';
    if ($vendorSellerId) {
        $sql .= ' WHERE m.seller_id = :sid OR lower(s.stall_name) = lower(:sname)';
        $stmt = $pdo->prepare($sql . ' ORDER BY m.id DESC');
        $stmt->execute(['sid' => $vendorSellerId, 'sname' => $vendorStallName]);
    } else {
        $sql .= ' WHERE lower(s.stall_name) = lower(:sname)';
        $stmt = $pdo->prepare($sql . ' ORDER BY m.id DESC');
        $stmt->execute(['sname' => $vendorStallName]);
    }
    $vendorMenuItems = $stmt->fetchAll();
    foreach ($vendorMenuItems as &$it) {
        $it['sellerId'] = isset($it['seller_id']) ? (int)$it['seller_id'] : $vendorSellerId;
    }
    unset($it);
} catch (Throwable $e) {
    $vendorMenuItems = [];
}

// Precompute template variables cleanly for IDE/DEVSENSE formatter compatibility
$vendorAvatarSrc = !empty($vendorAvatarUrl) ? htmlspecialchars($vendorAvatarUrl, ENT_QUOTES, 'UTF-8') : '';
$vendorImgDisplay = !empty($vendorAvatarUrl) ? 'block' : 'none';
$vendorPlaceholderDisplay = empty($vendorAvatarUrl) ? 'flex' : 'none';
$vendorStallNameEsc = htmlspecialchars($vendorStallName, ENT_QUOTES, 'UTF-8');
$vendorCampusEsc = htmlspecialchars($vendorCampusLocation, ENT_QUOTES, 'UTF-8');
$vendorDotClass = $vendorIsOpen ? 'status-indicator online' : 'status-indicator offline';
$vendorStatusLabel = $vendorIsOpen ? 'Stall is Open · Accepting Orders' : 'Stall is Closed · Paused';
$promoStartDate = date('Y-m-d');
$promoEndDate = date('Y-m-d', strtotime('+30 days'));
$vendorBootJson = json_encode([
    'sellerId' => $vendorSellerId,
    'stallName' => $vendorStallName,
    'campusLocation' => $vendorCampusLocation,
    'isOpen' => (bool)$vendorIsOpen,
    'prepOffset' => (int)($vendorPrepOffset ?? 0),
    'openingTime' => (string)($vendorOpeningTime ?? '08:00'),
    'closingTime' => (string)($vendorClosingTime ?? '22:00'),
    'autoSchedule' => (bool)($vendorAutoSchedule ?? false),
    'menuItems' => $vendorMenuItems,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

require_once 'header.php';
?>

<!-- Vendor Header -->
<div class="page-header" style="background:#fffdf9; border:1px solid #e4dccb; border-top:2px solid #c6a052; border-radius:14px; padding:22px 26px; align-items:center; box-shadow:0 10px 28px rgba(18,43,32,0.045);">
    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        <div onclick="openProfileModal()" title="Change stall profile picture" style="position:relative; width:58px; height:58px; border-radius:12px; background:#1e462c; border:1px solid rgba(198,160,82,0.45); display:flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0; overflow:hidden; color:#e7cb88;">
            <img id="vendor-hero-avatar-img" src="<?= $vendorAvatarSrc ?>" alt="Vendor Avatar" style="width:100%; height:100%; object-fit:cover; display:<?= $vendorImgDisplay ?>;">
            <span id="vendor-hero-avatar-placeholder" style="display:<?= $vendorPlaceholderDisplay ?>; align-items:center; justify-content:center;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            </span>
        </div>
        <div class="header-title">
            <div style="display:inline-flex; align-items:center; gap:8px; margin-bottom:5px; flex-wrap:wrap;">
                <span style="background:#f5eedc; color:#8c6a27; font-size:10.5px; font-weight:600; letter-spacing:0.12em; text-transform:uppercase; padding:3px 9px; border-radius:5px;">Vendor Portal</span>
                <span id="vendor-verified-pill" style="background:#1e462c; color:#f4dfab; font-size:11px; font-weight:600; padding:3px 9px; border-radius:5px;">Verified · <?= $vendorStallNameEsc ?></span>
                <span id="vendor-campus-pill" style="color:#686256; font-size:12.5px; font-weight:500;"><?= $vendorCampusEsc ?></span>
            </div>
            <h1 id="vendor-header-title" style="font-size:25px;"><?= $vendorStallNameEsc ?></h1>
            <p>Manage incoming orders, menu stock, promos, and reviews for <strong id="vendor-header-stall-strong"><?= $vendorStallNameEsc ?></strong>.</p>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <a href="vendor_analytics.php" style="display:inline-flex; align-items:center; gap:6px; background:#f5eedc; border:1px solid #dfd3b8; color:#1e462c; font-size:12.5px; font-weight:600; padding:8px 13px; border-radius:8px; text-decoration:none; cursor:pointer;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
            Sales analytics
        </a>
        <button type="button" onclick="openProfileModal()" style="background:#fffdf9; border:1px solid #e4dccb; color:#181b18; font-size:12.5px; font-weight:600; padding:8px 13px; border-radius:8px; cursor:pointer;">
            Edit profile
        </button>
        <button type="button" class="vendor-status-toggle" id="vendor-stall-btn" onclick="toggleStallStatus()">
            <span class="<?= $vendorDotClass ?>" id="stall-dot"></span>
            <span id="stall-status-text"><?= $vendorStatusLabel ?></span>
        </button>
        <button type="button" class="banner-cta" onclick="openAddDishModal()">+ Add dish</button>
    </div>
</div>

<!-- Vendor Quick Stats -->
<div class="vendor-stats-grid">
    <div class="vendor-stat-card" onclick="openEWalletModal()" style="cursor:pointer;" title="View Vendor E-Wallet transactions">
        <div class="stat-top">
            <span class="stat-label" style="margin:0;">Vendor E-Wallet</span>
            <span class="stat-trend positive">Auto-credited</span>
        </div>
        <div class="stat-value" id="vendor-stat-sales">RM 0.00</div>
        <div class="stat-label">Available balance · 10% fee on completed orders</div>
    </div>

    <div class="vendor-stat-card">
        <div class="stat-top">
            <span class="stat-label" style="margin:0;">Kitchen queue</span>
            <span class="stat-badge" id="vendor-stat-active-badge">Live</span>
        </div>
        <div class="stat-value" id="vendor-stat-active">0</div>
        <div class="stat-label">Active orders</div>
    </div>

    <div class="vendor-stat-card">
        <div class="stat-top">
            <span class="stat-label" style="margin:0;">Deliveries</span>
            <span class="stat-trend neutral">Runners</span>
        </div>
        <div class="stat-value" id="vendor-stat-deliveries">0</div>
        <div class="stat-label">Runner deliveries</div>
    </div>

    <div class="vendor-stat-card" onclick="switchVendorTab('reviews')" style="cursor:pointer;" title="View customer reviews">
        <div class="stat-top">
            <span class="stat-label" style="margin:0;">Rating</span>
            <span class="stat-trend positive" id="vendor-stat-rating-badge">Reviews</span>
        </div>
        <div class="stat-value"><span id="vendor-stat-rating">5.0</span> <small style="font-size:14px; color:#616962; font-weight:500;">/ 5.0</small></div>
        <div class="stat-label">Customer rating</div>
    </div>
</div>

<!-- Tabs: Orders vs Menu Management vs Promos & Promo Items vs Reviews vs Payouts & Settings -->
<div class="vendor-tabs">
    <button type="button" class="vendor-tab active" id="tab-btn-orders" onclick="switchVendorTab('orders')">
        Orders <span class="tab-counter" id="active-orders-count">0</span>
    </button>
    <button type="button" class="vendor-tab" id="tab-btn-menu" onclick="switchVendorTab('menu')">
        Menu &amp; Stock (<span id="menu-items-count">6</span>)
    </button>
    <button type="button" class="vendor-tab" id="tab-btn-promos" onclick="switchVendorTab('promos')">
        Promos (<span id="vendor-promos-count">0</span>)
    </button>
    <button type="button" class="vendor-tab" id="tab-btn-reviews" onclick="switchVendorTab('reviews')">
        Reviews (<span id="vendor-reviews-count">0</span>)
    </button>
    <button type="button" class="vendor-tab" id="tab-btn-payouts" onclick="switchVendorTab('payouts')">
        Payouts &amp; Settings
    </button>
</div>

<!-- SECTION 1: LIVE ORDERS LIST -->
<section id="vendor-orders-section">
    <!-- Filter pills + Busy Mode + Live Sound Alert -->
    <div class="vendor-filter-bar" style="gap:10px; flex-wrap:wrap;">
        <div class="filter-group">
            <button type="button" class="v-pill active" onclick="filterVendorOrders('all', this)">All</button>
            <button type="button" class="v-pill" onclick="filterVendorOrders('preparing', this)">Preparing</button>
            <button type="button" class="v-pill" onclick="filterVendorOrders('ready', this)">Ready</button>
            <button type="button" class="v-pill" onclick="filterVendorOrders('completed', this)">Completed</button>
            <button type="button" class="v-pill" onclick="filterVendorOrders('cancelled', this)">Rejected</button>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <select id="quick-busy-select" onchange="quickSetBusyMode(this.value)" title="Kitchen Busy Mode adds extra prep time for customers" style="height:34px; border:1px solid #dfd6c3; border-radius:8px; padding:0 10px; font-size:12px; font-weight:600; background:#fffdf9; color:#1e462c; cursor:pointer;">
                <option value="0">Kitchen: Normal (+0m)</option>
                <option value="10">Kitchen: Busy (+10m)</option>
                <option value="20">Kitchen: Very Busy (+20m)</option>
            </select>
            <button type="button" class="refresh-vendor-btn" id="btn-sound-toggle" onclick="toggleOrderSoundAlert()">Sound: On</button>
            <button type="button" class="refresh-vendor-btn" onclick="pollLiveVendorOrders(false)">Refresh</button>
        </div>
    </div>

    <div class="vendor-orders-grid" id="vendor-orders-container">
        <!-- Rendered via JavaScript -->
    </div>
</section>

<!-- SECTION 2: MENU & STOCK CONTROL -->
<section id="vendor-menu-section" style="display:none;">
    <div class="section-header">
        <div>
            <h3>Stall menu</h3>
            <p>Toggle availability or adjust stock when ingredients run low.</p>
        </div>
        <button type="button" class="fresh-picks" onclick="openAddDishModal()">+ Add dish</button>
    </div>

    <div id="vendor-low-stock-banner" style="display:none; background:#fff8eb; border:1px solid #f0d49b; border-left:4px solid #d97706; border-radius:12px; padding:13px 16px; margin-bottom:16px;"></div>

    <div class="vendor-menu-grid" id="vendor-menu-container">
        <!-- Rendered via JavaScript -->
    </div>
</section>

<!-- SECTION 3: PROMOS & PROMO ITEMS -->
<section id="vendor-promos-section" style="display:none;">
    <div style="background:#ffffff; border:1px solid var(--border-color); border-radius:14px; padding:20px; margin-bottom:18px;">
        <h3 style="margin-bottom:4px; font-size:16px; font-weight:700;">Create stall promo</h3>
        <p style="font-size:13px; color:var(--text-muted); margin-bottom:14px;">Set up a voucher code and pick which dishes it applies to (leave unchecked for all stall dishes).</p>
        <form id="vendor-promo-form" onsubmit="handleSaveVendorPromo(event)">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:10px; align-items:end; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Promo code</label>
                    <input type="text" id="vp-code" maxlength="20" required placeholder="e.g. MIRUL3" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px; text-transform:uppercase; font-weight:600;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Promo name</label>
                    <input type="text" id="vp-name" maxlength="100" required placeholder="e.g. Lunch Combo RM3 Off" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Discount (RM)</label>
                    <input type="number" id="vp-discount" step="0.50" min="0.50" max="999.99" required value="2.00" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Start date</label>
                    <input type="date" id="vp-start" required value="<?= $promoStartDate ?>" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">End date</label>
                    <input type="date" id="vp-end" required value="<?= $promoEndDate ?>" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                </div>
            </div>

            <!-- Select Initial Promo Items -->
            <div style="background:#f7f6f2; border:1px solid #e5e3dc; border-radius:10px; padding:12px; margin-bottom:12px;">
                <div style="font-size:12px; font-weight:600; color:#1a1e1b; margin-bottom:8px;">Eligible dishes (optional):</div>
                <div id="vp-dish-checkboxes" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
            </div>

            <button type="submit" class="banner-cta" style="height:40px;">Publish promo</button>
        </form>
    </div>

    <div id="vendor-promos-list" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(330px, 1fr)); gap:14px;"></div>
</section>

<!-- SECTION 4: CUSTOMER REVIEWS -->
<section id="vendor-reviews-section" style="display:none;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:16px; font-weight:700;">Customer reviews</h3>
            <p style="margin:2px 0 0; font-size:12.5px; color:var(--text-muted);">Ratings and comments left by customers for your stall.</p>
        </div>
        <button type="button" class="refresh-vendor-btn" onclick="loadVendorReviews()">Refresh</button>
    </div>
    <div id="vendor-reviews-list" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:14px;"></div>
</section>

<!-- SECTION 5: PAYOUTS, STATEMENTS & OPERATING HOURS -->
<section id="vendor-payouts-section" style="display:none;">
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:18px; margin-bottom:20px;">
        <!-- Bank Withdrawal Request Card -->
        <div style="background:#fffdf9; border:1px solid #e4dccb; border-top:2px solid #c6a052; border-radius:14px; padding:20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:8px; flex-wrap:wrap;">
                <div>
                    <h3 style="font-size:16px; color:var(--forest); margin:0;">Request Bank Withdrawal</h3>
                    <p style="font-size:12px; color:#686256; margin:2px 0 0;">Withdraw your net Vendor E-Wallet balance (min RM 10.00).</p>
                </div>
                <a href="vendor_statement.php" target="_blank" rel="noopener" class="btn-outline" style="font-size:11.5px; padding:6px 10px; text-decoration:none;">Monthly Statement (PDF)</a>
            </div>
            <form id="vendor-payout-form" onsubmit="submitVendorPayoutRequest(event)" style="display:grid; gap:10px;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Amount (RM)</label>
                        <input type="number" id="po-amount" min="10" step="0.50" required placeholder="50.00" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Bank / DuitNow</label>
                        <select id="po-bank" required style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                            <option value="Maybank">Maybank</option>
                            <option value="CIMB Bank">CIMB Bank</option>
                            <option value="Public Bank">Public Bank</option>
                            <option value="Bank Islam">Bank Islam</option>
                            <option value="RHB Bank">RHB Bank</option>
                            <option value="DuitNow ID">DuitNow ID</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Account Number</label>
                        <input type="text" id="po-account" required placeholder="e.g. 1621 0492 8812" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Account Holder Name</label>
                        <input type="text" id="po-holder" required placeholder="Full name / Business name" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; margin-top:4px;">
                    <button type="submit" id="btn-submit-payout" class="banner-cta" style="padding:9px 18px;">Submit Withdrawal Request →</button>
                </div>
            </form>
        </div>

        <!-- Busy Mode & Operating Hours Schedule Card -->
        <div style="background:#fffdf9; border:1px solid #e4dccb; border-top:2px solid #1e462c; border-radius:14px; padding:20px;">
            <h3 style="font-size:16px; color:var(--forest); margin:0 0 3px;">Busy Mode &amp; Operating Hours</h3>
            <p style="font-size:12px; color:#686256; margin:0 0 14px;">Adjust kitchen prep time during peak rush or enable automatic daily open/close hours.</p>
            <form id="vendor-settings-form" onsubmit="saveVendorSettings(event)" style="display:grid; gap:11px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Kitchen Busy Mode (Extra Prep Time)</label>
                    <select id="vs-prep-offset" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                        <option value="0">Normal (+0 mins extra)</option>
                        <option value="10">Busy (+10 mins extra for customers)</option>
                        <option value="20">Very Busy (+20 mins extra for customers)</option>
                        <option value="30">Peak Rush (+30 mins extra)</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Opening Time</label>
                        <input type="time" id="vs-open-time" value="08:00" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Closing Time</label>
                        <input type="time" id="vs-close-time" value="22:00" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    </div>
                </div>
                <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1e462c; cursor:pointer; background:#f7f4ec; padding:9px 11px; border-radius:8px; border:1px solid #e4dccb;">
                    <input type="checkbox" id="vs-auto-schedule" style="width:16px; height:16px; accent-color:#1e462c;">
                    Automatically open &amp; close my stall based on operating hours
                </label>
                <div style="display:flex; justify-content:flex-end;">
                    <button type="submit" id="btn-save-settings" class="banner-cta" style="padding:9px 18px;">Save Stall Settings</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payout History List -->
    <div style="background:#fffdf9; border:1px solid #e4dccb; border-radius:14px; padding:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="font-size:15px; color:var(--forest); margin:0;">Withdrawal History</h3>
            <button type="button" class="refresh-vendor-btn" onclick="loadVendorPayouts()">Refresh</button>
        </div>
        <div id="vendor-payouts-list"></div>
    </div>
</section>

<!-- MODAL: REJECT ORDER WITH REASON + AUTO-REFUND -->
<div class="modal-backdrop" id="reject-order-modal" onclick="if(event.target===this) closeRejectOrderModal()">
    <div class="modal-card" style="width: min(440px, 100%);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h3 style="color:#b42318;">Reject Order &amp; Auto-Refund</h3>
            <button type="button" class="close-drawer-btn" onclick="closeRejectOrderModal()">✕</button>
        </div>
        <p style="font-size:12.5px; color:#5b554a; margin-bottom:12px;">
            Rejecting <strong id="reject-modal-code">#UF-000</strong> will automatically refund 100% back to the customer's E-Wallet and restore dish stock.
        </p>
        <form onsubmit="confirmRejectOrder(event)">
            <input type="hidden" id="reject-order-code">
            <div style="margin-bottom:10px;">
                <label style="display:block; font-size:12px; font-weight:600; margin-bottom:5px;">Select reason</label>
                <select id="reject-reason-select" onchange="document.getElementById('reject-reason-custom').style.display = this.value === 'Other' ? 'block' : 'none';" style="width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px;">
                    <option value="Out of ingredients">Out of ingredients</option>
                    <option value="Kitchen overloaded during peak hour">Kitchen overloaded during peak hour</option>
                    <option value="Stall closing soon">Stall closing soon</option>
                    <option value="Other">Other reason...</option>
                </select>
            </div>
            <input type="text" id="reject-reason-custom" placeholder="Enter custom reason..." style="display:none; width:100%; height:40px; border:1px solid #d7d5ce; border-radius:8px; padding:0 10px; margin-bottom:12px;">
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="btn-outline" onclick="closeRejectOrderModal()">Cancel</button>
                <button type="submit" id="btn-confirm-reject" style="background:#b42318; color:#fff; border:none; padding:9px 16px; border-radius:8px; font-size:12.5px; font-weight:700; cursor:pointer;">Reject &amp; Refund Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: ADD NEW DISH -->
<div class="modal-backdrop" id="add-dish-modal" onclick="if(event.target===this) closeAddDishModal()">
    <div class="modal-card" style="width: min(540px, 100%); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3>Add new dish</h3>
            <button type="button" class="close-drawer-btn" onclick="closeAddDishModal()">✕</button>
        </div>
        <p>Add a meal or drink with photo, price, stock quantity, and description.</p>

        <form id="add-dish-form" onsubmit="handleAddNewDish(event)">
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:5px;">Dish title</label>
                <input type="text" id="new-dish-title" required placeholder="e.g. Nasi Lemak Sambal Sotong"
                       style="width:100%; height:42px; border:1px solid #d7d5ce; border-radius:8px; padding:0 12px;">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:5px;">Category</label>
                    <select id="new-dish-category" style="width:100%; height:42px; border:1px solid #d7d5ce; border-radius:8px; padding:0 12px;">
                        <option value="local">Local</option>
                        <option value="western">Western</option>
                        <option value="healthy">Healthy</option>
                        <option value="drinks">Drinks</option>
                        <option value="snacks">Snacks</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Price (RM)</label>
                    <input type="number" id="new-dish-price" step="0.10" min="0.50" required placeholder="8.50"
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Stock Quantity</label>
                    <input type="number" id="new-dish-quantity" min="1" max="500" value="50" required placeholder="50"
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Prep Time (mins)</label>
                    <input type="number" id="new-dish-prep" min="2" max="60" value="8"
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Badge Tag</label>
                    <input type="text" id="new-dish-badge" placeholder="e.g. SPECIAL CHEF"
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Description (Ingredients & Details)</label>
                <textarea id="new-dish-desc" rows="2" placeholder="Fragrant rice, house sambal, crispy chicken & fried egg..."
                          style="width:100%; border:1px solid #d8dfd5; border-radius:10px; padding:10px 12px; font-family:inherit;"></textarea>
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Add-Ons / Customizations (optional — one per line: <code>Name | Price</code>)</label>
                <textarea id="new-dish-addons" rows="2" placeholder="Extra Egg | 1.50&#10;Less Spicy | 0.00"
                          style="width:100%; border:1px solid #d8dfd5; border-radius:10px; padding:8px 12px; font-family:inherit; font-size:12.5px;"></textarea>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Dish Photo (Upload Image or paste URL)</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; align-items:center;">
                    <div>
                        <input type="file" id="new-dish-file" accept="image/*" onchange="previewDishImage(this, 'new')"
                               style="font-size:12px; width:100%;">
                    </div>
                    <div>
                        <input type="url" id="new-dish-url" placeholder="Or paste image URL (https://...)" oninput="previewUrlImage(this.value, 'new')"
                               style="width:100%; height:38px; border:1px solid #d8dfd5; border-radius:8px; padding:0 10px; font-size:12px;">
                    </div>
                </div>
                <div id="new-dish-preview-wrap" style="display:none; margin-top:8px;">
                    <img id="new-dish-preview" src="" alt="Preview" style="height:65px; border-radius:8px; border:1px solid #d8dfd5; object-fit:cover;">
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-outline" onclick="closeAddDishModal()">Cancel</button>
                <button type="submit" class="banner-cta">Save Dish to Menu ↗</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT EXISTING DISH -->
<div class="modal-backdrop" id="edit-dish-modal" onclick="if(event.target===this) closeEditDishModal()">
    <div class="modal-card" style="width: min(540px, 100%); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3>✏️ Edit Stall Dish</h3>
            <button type="button" class="close-drawer-btn" onclick="closeEditDishModal()">✕</button>
        </div>
        <p>Update title, price, available quantity, description, or change photo.</p>

        <form id="edit-dish-form" onsubmit="handleSaveEditedDish(event)">
            <input type="hidden" id="edit-dish-id">

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Dish Title</label>
                <input type="text" id="edit-dish-title" required
                       style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Category</label>
                    <select id="edit-dish-category" style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                        <option value="local">🍲 Local Favorites</option>
                        <option value="western">🍔 Western</option>
                        <option value="healthy">🥗 Healthy</option>
                        <option value="drinks">🥤 Drinks</option>
                        <option value="snacks">🥪 Snacks</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Price (RM)</label>
                    <input type="number" id="edit-dish-price" step="0.10" min="0.50" required
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Available Stock (Portions)</label>
                    <input type="number" id="edit-dish-quantity" min="0" max="500" required
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Badge Tag</label>
                    <input type="text" id="edit-dish-badge" placeholder="e.g. SPECIAL CHEF"
                           style="width:100%; height:42px; border:1px solid #d8dfd5; border-radius:10px; padding:0 12px;">
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Description (Ingredients & Notes)</label>
                <textarea id="edit-dish-desc" rows="2" placeholder="Ingredients, taste, spicy level..."
                          style="width:100%; border:1px solid #d8dfd5; border-radius:10px; padding:10px 12px; font-family:inherit;"></textarea>
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Add-Ons / Customizations (one per line: <code>Name | Price</code>)</label>
                <textarea id="edit-dish-addons" rows="3" placeholder="Extra Egg | 1.50&#10;Upsize Large | 2.00&#10;Less Spicy | 0.00"
                          style="width:100%; border:1px solid #d8dfd5; border-radius:10px; padding:8px 12px; font-family:inherit; font-size:12.5px;"></textarea>
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Dish Photo (Upload File or Image URL)</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; align-items:center;">
                    <div>
                        <input type="file" id="edit-dish-file" accept="image/*" onchange="previewDishImage(this, 'edit')"
                               style="font-size:12px; width:100%;">
                    </div>
                    <div>
                        <input type="url" id="edit-dish-url" placeholder="Or paste image URL (https://...)" oninput="previewUrlImage(this.value, 'edit')"
                               style="width:100%; height:38px; border:1px solid #d8dfd5; border-radius:8px; padding:0 10px; font-size:12px;">
                    </div>
                </div>
                <div id="edit-dish-preview-wrap" style="margin-top:8px;">
                    <img id="edit-dish-preview" src="" alt="Preview" style="height:65px; border-radius:8px; border:1px solid #d8dfd5; object-fit:cover; display:none;">
                </div>
            </div>

            <div style="margin-bottom:18px; display:flex; align-items:center; gap:8px;">
                <input type="checkbox" id="edit-dish-available" style="width:18px; height:18px; accent-color:var(--forest);">
                <label for="edit-dish-available" style="font-size:13px; font-weight:700; cursor:pointer;">Dish is in stock & available for student orders</label>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-outline" onclick="closeEditDishModal()">Cancel</button>
                <button type="submit" class="banner-cta" id="btn-save-edit-dish">Save Changes ↗</button>
            </div>
        </form>
    </div>
</div>

<style>
    /* Vendor Specific Styling */
    .vendor-status-toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid var(--border-color);
        padding: 9px 16px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: var(--text-dark);
        cursor: pointer;
        transition: all 0.15s;
    }
    .vendor-status-toggle:hover {
        background: #f4f7f1;
        border-color: #d1ded0;
    }
    .status-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
    }
    .status-indicator.online {
        background: #3ec72b;
        box-shadow: 0 0 8px rgba(62, 199, 43, 0.6);
    }
    .status-indicator.offline {
        background: #d9432e;
        box-shadow: 0 0 8px rgba(217, 67, 46, 0.5);
    }

    /* Stats Grid */
    .vendor-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    .vendor-stat-card {
        background: var(--surface);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        transition: border-color 0.16s, box-shadow 0.16s;
        box-shadow: 0 4px 16px rgba(18, 43, 32, 0.035);
    }
    .vendor-stat-card:hover {
        border-color: #cbb075;
        box-shadow: 0 10px 26px rgba(18, 43, 32, 0.07);
    }
    .stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .stat-icon {
        font-size: 20px;
    }
    .stat-trend {
        font-size: 10.5px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 5px;
    }
    .stat-trend.positive {
        background: #f5eedc;
        color: #8c6a27;
    }
    .stat-trend.neutral {
        background: #efeae0;
        color: #5c574c;
    }
    .stat-badge {
        font-size: 10.5px;
        font-weight: 600;
        background: #1e462c;
        color: #f4dfab;
        padding: 3px 8px;
        border-radius: 5px;
    }
    .stat-value {
        font-family: var(--font-sans);
        font-size: 25px;
        font-weight: 700;
        color: var(--forest);
        letter-spacing: -0.5px;
        line-height: 1.15;
        margin-bottom: 4px;
    }
    .stat-label {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 500;
    }

    /* Vendor Tabs */
    .vendor-tabs {
        display: flex;
        gap: 6px;
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 20px;
        padding-bottom: 0;
    }
    .vendor-tab {
        background: transparent;
        border: none;
        padding: 12px 16px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        border-bottom: 2px solid transparent;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: color 0.15s, border-color 0.15s;
    }
    .vendor-tab:hover {
        color: var(--forest);
    }
    .vendor-tab.active {
        color: var(--forest);
        border-bottom-color: var(--gold);
    }
    .tab-counter {
        background: var(--gold-soft);
        color: var(--gold-text);
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 6px;
    }

    /* Filter Bar */
    .vendor-filter-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
    }
    .filter-group {
        display: flex;
        gap: 8px;
    }
    .v-pill {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: 999px;
        padding: 7px 14px;
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted);
        cursor: pointer;
        transition: all 0.15s;
    }
    .v-pill:hover {
        background: #f4f6f1;
        color: var(--text-dark);
    }
    .v-pill.active {
        background: var(--forest);
        color: #ffffff;
        border-color: var(--forest);
    }
    .refresh-vendor-btn {
        background: transparent;
        border: 1px solid var(--border-color);
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        color: var(--text-muted);
        cursor: pointer;
    }
    .refresh-vendor-btn:hover {
        background: #f2f5ee;
        color: var(--forest);
    }

    /* Orders Cards */
    .vendor-orders-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
    .vendor-order-card {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: box-shadow 0.15s;
    }
    .vendor-order-card:hover {
        box-shadow: 0 8px 20px rgba(24, 40, 28, 0.05);
    }
    .v-order-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid #edf1eb;
    }
    .v-badge-pickup {
        background: #eaf3e6;
        color: #276233;
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 8px;
    }
    .v-badge-delivery {
        background: #fdf0e6;
        color: #b55314;
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 8px;
    }
    .v-order-items {
        margin: 12px 0;
        font-size: 13px;
        color: var(--text-dark);
    }
    .v-order-item-row {
        display: flex;
        justify-content: space-between;
        padding: 4px 0;
    }
    .v-order-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #edf1eb;
    }
    .v-status-btn {
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 800;
        border: none;
        cursor: pointer;
        transition: transform 0.15s, background 0.15s;
    }
    .v-status-btn.prep {
        background: #fbf3e6;
        color: #9c5c16;
    }
    .v-status-btn.prep:hover {
        background: #f6e6cd;
    }
    .v-status-btn.ready {
        background: #e5f6e5;
        color: #246d32;
    }
    .v-status-btn.ready:hover {
        background: #d3eed3;
    }
    .v-status-btn.done {
        background: #eaf0ec;
        color: #556959;
        cursor: default;
    }

    /* Menu Control Grid */
    .vendor-menu-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }
    .v-menu-card {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .v-menu-top {
        display: flex;
        gap: 12px;
        margin-bottom: 12px;
    }
    .v-menu-thumb {
        width: 60px;
        height: 60px;
        background: #f3f6ee;
        border-radius: 12px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }
    .v-stock-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f7f9f5;
        border-radius: 10px;
        padding: 8px 12px;
        margin-top: 10px;
    }

    @media (max-width: 900px) {
        .vendor-stats-grid {
            grid-template-columns: 1fr 1fr;
        }
        .vendor-orders-grid {
            grid-template-columns: 1fr;
        }
        .vendor-menu-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<script id="vendor-boot-data" type="application/json"><?= $vendorBootJson ?></script>
<script>
    // Vendor profile constants parsed cleanly from JSON boot tag
    const VENDOR_BOOT = JSON.parse(document.getElementById('vendor-boot-data').textContent || '{}');
    const CURRENT_VENDOR_ID = VENDOR_BOOT.sellerId || 1;
    const CURRENT_VENDOR_STALL = VENDOR_BOOT.stallName || 'Cafe Abang Mirul';
    const CURRENT_VENDOR_CAMPUS = VENDOR_BOOT.campusLocation || 'Main Campus';
    const SERVER_VENDOR_ITEMS = Array.isArray(VENDOR_BOOT.menuItems) ? VENDOR_BOOT.menuItems : [];

    // Dedicated vendor menu list (strictly for this vendor / stall)
    let vendorMeals = [];

    function initVendorMeals() {
        const serverItems = Array.isArray(SERVER_VENDOR_ITEMS) ? SERVER_VENDOR_ITEMS : [];
        const formattedServer = serverItems.map(item => ({
            id: 'db_' + item.id,
            sellerId: item.seller_id ? parseInt(item.seller_id, 10) : CURRENT_VENDOR_ID,
            title: item.title,
            stall: (item.stall || CURRENT_VENDOR_STALL) + ' · ' + (item.campus_location || CURRENT_VENDOR_CAMPUS),
            category: item.category || 'local',
            badge: item.badge || 'SPECIAL',
            price: parseFloat(item.price),
            prepMins: parseInt(item.prepMins, 10) || 8,
            quantity: item.quantity !== undefined ? parseInt(item.quantity, 10) : 50,
            imageUrl: item.imageUrl || '',
            addonsJson: item.addonsJson || '[]',
            desc: item.desc || '',
            available: item.available !== false && (item.quantity === undefined || parseInt(item.quantity, 10) > 0),
            svg: typeof getDishSvg === 'function' ? getDishSvg(item.category) : ''
        }));

        // Filter localStorage custom meals strictly to this vendor
        const customLocal = JSON.parse(localStorage.getItem('unifood_custom_meals') || '[]');
        const stallCustom = customLocal.filter(m => {
            if (m.sellerId && CURRENT_VENDOR_ID) {
                return parseInt(m.sellerId, 10) === parseInt(CURRENT_VENDOR_ID, 10);
            }
            return m.stall && m.stall.toLowerCase().includes(CURRENT_VENDOR_STALL.toLowerCase());
        });

        const combined = [];
        const seenTitles = new Set();

        stallCustom.forEach(m => {
            const key = m.title.trim().toLowerCase();
            if (!seenTitles.has(key)) {
                seenTitles.add(key);
                if (!m.svg && typeof getDishSvg === 'function') m.svg = getDishSvg(m.category);
                combined.push(m);
            }
        });

        formattedServer.forEach(m => {
            const key = m.title.trim().toLowerCase();
            if (!seenTitles.has(key)) {
                seenTitles.add(key);
                combined.push(m);
            }
        });

        vendorMeals = combined;
    }

    // Vendor state management (live from PostgreSQL sellers.is_open)
    const VENDOR_ORDERS_KEY = 'unifood_vendor_orders_stall_' + (CURRENT_VENDOR_ID || CURRENT_VENDOR_STALL.toLowerCase().replace(/\s+/g, '_'));
    let vendorStallOpen = Boolean(VENDOR_BOOT.isOpen !== false);
    localStorage.setItem('unifood_stall_open_' + CURRENT_VENDOR_ID, vendorStallOpen);
    let currentVendorFilter = 'all';

    function itemBelongsToThisStall(item) {
        if (!item) return false;
        if (item.sellerId && CURRENT_VENDOR_ID) {
            return parseInt(item.sellerId, 10) === parseInt(CURRENT_VENDOR_ID, 10);
        }
        const itemTitle = (item.title || '').trim().toLowerCase();
        if (vendorMeals.length > 0 && vendorMeals.some(vm => vm.title.trim().toLowerCase() === itemTitle)) {
            return true;
        }
        if (item.stall) {
            const s = item.stall.toLowerCase();
            const target = CURRENT_VENDOR_STALL.toLowerCase();
            return s.includes(target);
        }
        return false;
    }

    // Default vendor orders queue (isolated for this specific stall)
    let vendorOrders = JSON.parse(localStorage.getItem(VENDOR_ORDERS_KEY) || '[]');
    if (Array.isArray(vendorOrders)) {
        vendorOrders = vendorOrders.filter(o => !['UF-842', 'UF-819', 'UF-790', 'UF-880', 'UF-765'].includes(o.code));
        localStorage.setItem(VENDOR_ORDERS_KEY, JSON.stringify(vendorOrders));
    }

    async function toggleStallStatus() {
        const nextState = !vendorStallOpen;
        const btn = document.getElementById('vendor-stall-btn');
        if (btn) btn.disabled = true;

        try {
            const fd = new FormData();
            fd.append('action', 'toggle_shop_status');
            fd.append('seller_id', String(CURRENT_VENDOR_ID));
            fd.append('is_open', nextState ? 'true' : 'false');
            const res = await fetch('api_menu.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data || !data.success) {
                showToast((data && data.error) ? data.error : 'Could not update shop status.', null);
                return;
            }
            vendorStallOpen = Boolean(data.is_open);
            localStorage.setItem('unifood_stall_open_' + CURRENT_VENDOR_ID, vendorStallOpen);
            updateStallUI();
            showToast(
                vendorStallOpen
                    ? `${CURRENT_VENDOR_STALL} is now OPEN — visible to customers and accepting orders.`
                    : `${CURRENT_VENDOR_STALL} is now CLOSED — hidden from customer menus and orders paused.`,
                null
            );
        } catch (err) {
            showToast('Network error updating shop status.', null);
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function updateStallUI() {
        const dot = document.getElementById('stall-dot');
        const text = document.getElementById('stall-status-text');
        if (dot && text) {
            dot.className = vendorStallOpen ? 'status-indicator online' : 'status-indicator offline';
            text.textContent = vendorStallOpen ? 'Stall is Open · Accepting Orders' : 'Stall is Closed · Paused';
        }
    }

    function switchVendorTab(tab) {
        const ordersSec = document.getElementById('vendor-orders-section');
        const menuSec = document.getElementById('vendor-menu-section');
        const promosSec = document.getElementById('vendor-promos-section');
        const reviewsSec = document.getElementById('vendor-reviews-section');
        const payoutsSec = document.getElementById('vendor-payouts-section');
        const tabOrders = document.getElementById('tab-btn-orders');
        const tabMenu = document.getElementById('tab-btn-menu');
        const tabPromos = document.getElementById('tab-btn-promos');
        const tabReviews = document.getElementById('tab-btn-reviews');
        const tabPayouts = document.getElementById('tab-btn-payouts');

        ordersSec.style.display = tab === 'orders' ? 'block' : 'none';
        menuSec.style.display = tab === 'menu' ? 'block' : 'none';
        if (promosSec) promosSec.style.display = tab === 'promos' ? 'block' : 'none';
        if (reviewsSec) reviewsSec.style.display = tab === 'reviews' ? 'block' : 'none';
        if (payoutsSec) payoutsSec.style.display = tab === 'payouts' ? 'block' : 'none';

        tabOrders.classList.toggle('active', tab === 'orders');
        tabMenu.classList.toggle('active', tab === 'menu');
        if (tabPromos) tabPromos.classList.toggle('active', tab === 'promos');
        if (tabReviews) tabReviews.classList.toggle('active', tab === 'reviews');
        if (tabPayouts) tabPayouts.classList.toggle('active', tab === 'payouts');

        if (tab === 'menu') renderVendorMenu();
        if (tab === 'promos') {
            renderVendorPromoDishCheckboxes();
            loadVendorPromos();
        }
        if (tab === 'reviews') loadVendorReviews();
        if (tab === 'payouts') {
            populateVendorSettingsUI();
            loadVendorPayouts();
        }
    }

    // ---- LIVE ORDER POLLING & WEB AUDIO KITCHEN CHIME ----
    let vendorSoundEnabled = localStorage.getItem('unifood_vendor_sound') !== 'false';
    let knownOrderCodes = new Set();
    let initialPollDone = false;

    function playKitchenChime() {
        if (!vendorSoundEnabled) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const now = ctx.currentTime;
            [[880, 0, 0.16], [1174.66, 0.16, 0.24]].forEach(([freq, start, dur]) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + start);
                gain.gain.setValueAtTime(0.001, now + start);
                gain.gain.exponentialRampToValueAtTime(0.18, now + start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, now + start + dur);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + start);
                osc.stop(now + start + dur + 0.02);
            });
        } catch (e) {}
    }

    function toggleOrderSoundAlert() {
        vendorSoundEnabled = !vendorSoundEnabled;
        localStorage.setItem('unifood_vendor_sound', vendorSoundEnabled ? 'true' : 'false');
        const btn = document.getElementById('btn-sound-toggle');
        if (btn) btn.textContent = vendorSoundEnabled ? 'Sound: On' : 'Sound: Off';
        if (vendorSoundEnabled) {
            playKitchenChime();
            showToast('New order kitchen chime enabled.', null);
        } else {
            showToast('New order sound muted.', null);
        }
    }

    async function pollLiveVendorOrders(silent = true) {
        try {
            const res = await fetch('api_vendor_ops.php?action=get_orders&seller_id=' + encodeURIComponent(CURRENT_VENDOR_ID) + '&_=' + Date.now());
            const data = await res.json();
            if (!data || !data.success || !Array.isArray(data.orders)) return;

            let newOrderAlerted = null;
            const mapped = data.orders.map(o => {
                const st = String(o.status || 'preparing').toLowerCase();
                if (initialPollDone && st === 'preparing' && !knownOrderCodes.has(o.order_code)) {
                    newOrderAlerted = o;
                }
                knownOrderCodes.add(o.order_code);
                const lineItems = (Array.isArray(o.items) && o.items.length)
                    ? o.items
                    : [{ title: o.items_summary || 'Stall Order', qty: 1, price: Number(o.total_amount || 0), notes: '' }];
                const foodSub = lineItems.reduce((acc, it) => acc + (Number(it.price || 0) * Number(it.qty || 1)), 0);
                const spRaw = String(o.delivery_speed || 'normal').toLowerCase();
                const spLabel = spRaw === 'fast' ? 'Fast Delivery' : (spRaw === 'slower' ? 'Slower Delivery' : 'Normal Delivery');
                const schedStr = String(o.scheduled_for || '').trim();
                const timeDisplay = schedStr
                    ? ('Scheduled: ' + schedStr + (o.order_type === 'delivery' ? (' · ' + spLabel) : ''))
                    : (o.order_type === 'delivery' ? spLabel : 'Self Pickup');
                return {
                    code: o.order_code,
                    customer: o.customer_name || 'Campus Student',
                    mode: o.order_type || 'pickup',
                    spot: o.order_type === 'delivery' ? (o.delivery_spot || 'UTeM Campus') : CURRENT_VENDOR_STALL,
                    time: timeDisplay,
                    deliverySpeed: spRaw,
                    scheduledFor: schedStr,
                    placedAt: o.placed_at || '',
                    status: st,
                    rejectReason: o.reject_reason || '',
                    items: lineItems,
                    total: foodSub > 0 ? foodSub : Number(o.total_amount || 0),
                    createdTimestamp: Number(o.created_ts || Date.now()),
                    fromDb: true
                };
            });

            initialPollDone = true;
            if (mapped.length > 0) {
                vendorOrders = mapped;
                localStorage.setItem(VENDOR_ORDERS_KEY, JSON.stringify(vendorOrders));
                renderVendorOrders();
            }
            if (newOrderAlerted) {
                playKitchenChime();
                showToast('New order #' + newOrderAlerted.order_code + ' from ' + newOrderAlerted.customer_name + '!', null);
                if (typeof refreshWalletBalance === 'function') refreshWalletBalance();
            } else if (!silent) {
                showToast('Orders refreshed (' + mapped.length + ' total).', null);
            }
        } catch (e) {}
    }

    // ---- REJECT ORDER + AUTO-REFUND ----
    function openRejectOrderModal(orderCode) {
        document.getElementById('reject-order-code').value = orderCode;
        document.getElementById('reject-modal-code').textContent = '#' + orderCode;
        document.getElementById('reject-reason-select').value = 'Out of ingredients';
        const customEl = document.getElementById('reject-reason-custom');
        customEl.value = '';
        customEl.style.display = 'none';
        document.getElementById('reject-order-modal').classList.add('open');
    }

    function closeRejectOrderModal() {
        document.getElementById('reject-order-modal').classList.remove('open');
    }

    async function confirmRejectOrder(e) {
        e.preventDefault();
        const code = document.getElementById('reject-order-code').value;
        const sel = document.getElementById('reject-reason-select').value;
        const custom = document.getElementById('reject-reason-custom').value.trim();
        const reason = sel === 'Other' ? (custom || 'Unable to fulfill order') : sel;
        const btn = document.getElementById('btn-confirm-reject');
        if (btn) { btn.disabled = true; btn.textContent = 'Refunding...'; }

        try {
            const fd = new FormData();
            fd.append('action', 'reject_order');
            fd.append('seller_id', String(CURRENT_VENDOR_ID));
            fd.append('order_code', code);
            fd.append('reason', reason);
            const res = await fetch('api_vendor_ops.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data && data.success) {
                closeRejectOrderModal();
                showToast(data.message, null);
                if (typeof refreshWalletBalance === 'function') refreshWalletBalance();
                await pollLiveVendorOrders(true);
            } else {
                showToast((data && data.error) || 'Could not reject order.', null);
            }
        } catch (err) {
            showToast('Network error rejecting order.', null);
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Reject & Refund Customer'; }
        }
    }

    // ---- BUSY MODE & OPERATING HOURS ----
    function populateVendorSettingsUI() {
        const po = String(VENDOR_BOOT.prepOffset || 0);
        const qBusy = document.getElementById('quick-busy-select');
        const vsBusy = document.getElementById('vs-prep-offset');
        const vsOpen = document.getElementById('vs-open-time');
        const vsClose = document.getElementById('vs-close-time');
        const vsAuto = document.getElementById('vs-auto-schedule');
        if (qBusy) qBusy.value = ['0', '10', '20'].includes(po) ? po : '20';
        if (vsBusy) vsBusy.value = po;
        if (vsOpen) vsOpen.value = VENDOR_BOOT.openingTime || '08:00';
        if (vsClose) vsClose.value = VENDOR_BOOT.closingTime || '22:00';
        if (vsAuto) vsAuto.checked = Boolean(VENDOR_BOOT.autoSchedule);
    }

    async function quickSetBusyMode(val) {
        VENDOR_BOOT.prepOffset = parseInt(val, 10) || 0;
        const vsBusy = document.getElementById('vs-prep-offset');
        if (vsBusy) vsBusy.value = String(VENDOR_BOOT.prepOffset);
        await persistVendorSettings();
    }

    async function saveVendorSettings(e) {
        e.preventDefault();
        VENDOR_BOOT.prepOffset = parseInt(document.getElementById('vs-prep-offset').value, 10) || 0;
        VENDOR_BOOT.openingTime = document.getElementById('vs-open-time').value || '08:00';
        VENDOR_BOOT.closingTime = document.getElementById('vs-close-time').value || '22:00';
        VENDOR_BOOT.autoSchedule = document.getElementById('vs-auto-schedule').checked;
        const qBusy = document.getElementById('quick-busy-select');
        if (qBusy) qBusy.value = ['0', '10', '20'].includes(String(VENDOR_BOOT.prepOffset)) ? String(VENDOR_BOOT.prepOffset) : '20';
        await persistVendorSettings();
    }

    async function persistVendorSettings() {
        try {
            const fd = new FormData();
            fd.append('action', 'update_settings');
            fd.append('seller_id', String(CURRENT_VENDOR_ID));
            fd.append('prep_offset_mins', String(VENDOR_BOOT.prepOffset || 0));
            fd.append('opening_time', VENDOR_BOOT.openingTime || '08:00');
            fd.append('closing_time', VENDOR_BOOT.closingTime || '22:00');
            fd.append('auto_schedule', VENDOR_BOOT.autoSchedule ? 'true' : 'false');
            const res = await fetch('api_vendor_ops.php', { method: 'POST', body: fd });
            const data = await res.json();
            showToast((data && data.message) || 'Settings saved!', null);
        } catch (err) {
            showToast('Could not save settings.', null);
        }
    }

    // ---- BANK WITHDRAWAL / PAYOUTS ----
    async function loadVendorPayouts() {
        const box = document.getElementById('vendor-payouts-list');
        if (!box) return;
        try {
            const res = await fetch('api_vendor_ops.php?action=list_payouts&seller_id=' + encodeURIComponent(CURRENT_VENDOR_ID) + '&_=' + Date.now());
            const data = await res.json();
            const list = (data && data.payouts) ? data.payouts : [];
            if (!list.length) {
                box.innerHTML = '<div style="text-align:center; padding:22px; color:#686256; font-size:13px;">No withdrawal requests submitted yet.</div>';
                return;
            }
            box.innerHTML = list.map(p => {
                const st = String(p.status || 'pending').toLowerCase();
                const pill = st === 'paid'
                    ? '<span style="background:#e8f3eb; color:#1e462c; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px;">PAID</span>'
                    : (st === 'rejected'
                        ? '<span style="background:#fef3f2; color:#b42318; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px;">REJECTED &amp; REFUNDED</span>'
                        : '<span style="background:#f5eedc; color:#8c6a27; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px;">PENDING ADMIN</span>');
                return `
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid #f0e9db; flex-wrap:wrap;">
                        <div>
                            <strong style="font-size:13.5px; color:#181b18;">#PAYOUT-${p.id} · ${String(p.bank_name || '').replace(/</g, '&lt;')} (${String(p.account_number || '').replace(/</g, '&lt;')})</strong>
                            <div style="font-size:11.5px; color:#686256; margin-top:2px;">Holder: ${String(p.account_holder || '').replace(/</g, '&lt;')} · Requested ${p.created_fmt || ''}${p.admin_note ? ' · Note: ' + String(p.admin_note).replace(/</g, '&lt;') : ''}</div>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <strong style="font-size:14.5px; color:var(--forest);">RM ${Number(p.amount || 0).toFixed(2)}</strong>
                            ${pill}
                        </div>
                    </div>
                `;
            }).join('');
        } catch (e) {}
    }

    async function submitVendorPayoutRequest(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-submit-payout');
        if (btn) { btn.disabled = true; btn.textContent = 'Submitting...'; }
        try {
            const fd = new FormData();
            fd.append('action', 'request_payout');
            fd.append('seller_id', String(CURRENT_VENDOR_ID));
            fd.append('amount', document.getElementById('po-amount').value);
            fd.append('bank_name', document.getElementById('po-bank').value);
            fd.append('account_number', document.getElementById('po-account').value.trim());
            fd.append('account_holder', document.getElementById('po-holder').value.trim());
            const res = await fetch('api_vendor_ops.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data && data.success) {
                document.getElementById('vendor-payout-form').reset();
                showToast(data.message, null);
                if (typeof refreshWalletBalance === 'function') refreshWalletBalance();
                loadVendorPayouts();
            } else {
                showToast((data && data.error) || 'Withdrawal failed.', null);
            }
        } catch (err) {
            showToast('Network error submitting withdrawal.', null);
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Submit Withdrawal Request →'; }
        }
    }

    // ---- OFFICIAL REVIEW REPLY ----
    async function submitVendorReviewReply(e, reviewId) {
        e.preventDefault();
        const input = document.getElementById('vrep-input-' + reviewId);
        const text = input ? input.value.trim() : '';
        if (!text) return;
        try {
            const fd = new FormData();
            fd.append('action', 'reply');
            fd.append('review_id', String(reviewId));
            fd.append('reply', text);
            const res = await fetch('api_review.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data && data.success) {
                showToast(data.message, null);
                loadVendorReviews();
            } else {
                showToast((data && data.error) || 'Could not post reply.', null);
            }
        } catch (err) {
            showToast('Network error posting reply.', null);
        }
    }

    // ---- ADD-ONS TEXT <-> JSON HELPERS ----
    function parseAddonsTextarea(text) {
        const lines = String(text || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
        const out = [];
        lines.forEach(line => {
            const parts = line.split('|');
            const name = (parts[0] || '').trim();
            const price = parts.length > 1 ? Math.max(0, parseFloat(parts[1]) || 0) : 0;
            if (name) out.push({ name, price: Number(price.toFixed(2)) });
        });
        return JSON.stringify(out);
    }

    function formatAddonsToTextarea(addonsJson) {
        try {
            const arr = typeof addonsJson === 'string' ? JSON.parse(addonsJson) : addonsJson;
            if (!Array.isArray(arr) || !arr.length) return '';
            return arr.map(a => `${a.name} | ${Number(a.price || 0).toFixed(2)}`).join('\n');
        } catch (e) {
            return '';
        }
    }

    async function quickRestockMeal(mealId, addQty = 20) {
        const meal = vendorMeals.find(m => m.id === mealId);
        if (!meal) return;
        const nextQty = (parseInt(meal.quantity, 10) || 0) + addQty;
        meal.quantity = nextQty;
        meal.available = true;
        try {
            const fd = new FormData();
            fd.append('action', 'edit');
            fd.append('id', meal.id);
            fd.append('title', meal.title);
            fd.append('category', meal.category || 'local');
            fd.append('price', meal.price);
            fd.append('quantity', nextQty);
            fd.append('badge', meal.badge || 'SPECIAL');
            fd.append('description', meal.desc || '');
            fd.append('available', 'true');
            await fetch('api_menu.php', { method: 'POST', body: fd });
        } catch (e) {}
        renderVendorMenu();
        showToast(`Restocked "${meal.title}" (+${addQty} -> ${nextQty} portions).`, null);
    }

    async function loadVendorReviews() {
        const box = document.getElementById('vendor-reviews-list');
        const cntEl = document.getElementById('vendor-reviews-count');
        const ratingEl = document.getElementById('vendor-stat-rating');
        const badgeEl = document.getElementById('vendor-stat-rating-badge');
        if (!box) return;
        try {
            const res = await fetch('api_review.php?action=list&seller_scope_id=' + encodeURIComponent(CURRENT_VENDOR_ID) + '&_=' + Date.now());
            const data = await res.json();
            const list = (data && data.reviews) ? data.reviews : [];
            if (cntEl) cntEl.textContent = list.length;
            if (ratingEl) ratingEl.textContent = Number(data.average_rating || 5.0).toFixed(1);
            if (badgeEl) badgeEl.textContent = list.length ? (list.length + ' review' + (list.length > 1 ? 's' : '')) : 'No reviews yet';

            if (!list.length) {
                box.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:34px; background:#fffdf9; border:1px dashed #dfd6c3; border-radius:14px; color:#686256;">No customer reviews yet for this stall or its menu items.</div>';
                return;
            }
            box.innerHTML = list.map(r => {
                const stars = '★'.repeat(Number(r.rating)) + '☆'.repeat(Math.max(0, 5 - Number(r.rating)));
                const safeComment = String(r.comment || 'Great food and service!').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const safeReply = String(r.vendor_reply || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const scopeTag = r.target_type === 'menu'
                    ? '<span style="background:#f5eedc; color:#8c6a27; font-size:10.5px; font-weight:600; padding:2px 7px; border-radius:5px;">Menu · ' + String(r.target_name || '').replace(/</g, '&lt;') + '</span>'
                    : '<span style="background:#edf3ea; color:#1e462c; font-size:10.5px; font-weight:600; padding:2px 7px; border-radius:5px;">Stall Review</span>';
                const replyBlock = safeReply
                    ? `<div style="background:#f5f1e8; border-left:3px solid #1e462c; border-radius:7px; padding:8px 10px; font-size:12px; color:#1e462c;"><strong>Your reply:</strong> ${safeReply}</div>`
                    : '';
                return `
                    <div style="background:#fffdf9; border:1px solid #e4dccb; border-radius:14px; padding:16px; display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                            <strong style="font-size:13.5px; color:#181b18;">${String(r.reviewer_name || 'Customer').replace(/</g, '&lt;')}</strong>
                            <span style="color:#c68a1a; font-size:14px; letter-spacing:1px;">${stars}</span>
                        </div>
                        <div>${scopeTag}</div>
                        <p style="margin:0; font-size:13px; color:#394a3d; line-height:1.5;">"${safeComment}"</p>
                        ${replyBlock}
                        <form onsubmit="submitVendorReviewReply(event, ${r.id})" style="display:flex; gap:6px; margin-top:4px;">
                            <input type="text" id="vrep-input-${r.id}" value="${safeReply}" placeholder="Write an official stall reply..." style="flex:1; height:34px; border:1px solid #dfd6c3; border-radius:7px; padding:0 9px; font-size:12px;">
                            <button type="submit" style="background:#1e462c; color:#f4dfab; border:none; padding:0 11px; border-radius:7px; font-size:11.5px; font-weight:600; cursor:pointer;">${safeReply ? 'Update' : 'Reply'}</button>
                        </form>
                        <div style="display:flex; justify-content:space-between; font-size:11px; color:#748577; margin-top:auto; padding-top:6px; border-top:1px solid #f0f4ee;">
                            <span>${r.order_code ? 'Order #' + r.order_code : 'Direct Stall Review'}</span>
                            <span>${r.created_fmt || ''}</span>
                        </div>
                    </div>
                `;
            }).join('');
        } catch (e) {}
    }

    function renderVendorPromoDishCheckboxes() {
        const wrap = document.getElementById('vp-dish-checkboxes');
        if (!wrap) return;
        const dbDishes = vendorMeals.filter(m => String(m.id).startsWith('db_') || !isNaN(Number(m.id)));
        if (!dbDishes.length) {
            wrap.innerHTML = '<span style="font-size:12px; color:#6b776d;">No database dishes found for this stall yet.</span>';
            return;
        }
        wrap.innerHTML = dbDishes.map(m => {
            const rawId = String(m.id).replace(/^db_/, '');
            return `<label style="display:inline-flex; align-items:center; gap:6px; background:#ffffff; border:1px solid #cdd8c9; padding:5px 10px; border-radius:999px; font-size:12px; font-weight:700; cursor:pointer;">
                <input type="checkbox" class="vp-dish-chk" value="${rawId}">
                <span>${m.title} (RM ${Number(m.price).toFixed(2)})</span>
            </label>`;
        }).join('');
    }

    async function loadVendorPromos() {
        const box = document.getElementById('vendor-promos-list');
        const cntEl = document.getElementById('vendor-promos-count');
        if (!box) return;
        try {
            const res = await fetch('api_promo.php?action=list&seller_id=' + encodeURIComponent(CURRENT_VENDOR_ID) + '&_=' + Date.now());
            const data = await res.json();
            const list = (data && data.promos) ? data.promos : [];
            if (cntEl) cntEl.textContent = list.length;

            if (!list.length) {
                box.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:32px; background:#ffffff; border:1px dashed #cdd8c9; border-radius:16px; color:#6b776d;">No promos yet for this stall. Create your first promo & attach dishes above!</div>';
                return;
            }

            const dbDishes = vendorMeals.filter(m => String(m.id).startsWith('db_') || !isNaN(Number(m.id)));

            box.innerHTML = list.map(p => {
                const attached = Array.isArray(p.items) ? p.items : [];
                const attachedIds = attached.map(i => Number(i.menu_item_id));
                const availableToAdd = dbDishes.filter(d => !attachedIds.includes(Number(String(d.id).replace(/^db_/, ''))));

                const itemsHtml = attached.length
                    ? attached.map(it => `
                        <span style="display:inline-flex; align-items:center; gap:5px; background:#eef5e8; border:1px solid #c3dab9; color:#1e462c; font-size:11.5px; font-weight:700; padding:4px 9px; border-radius:999px;">
                            🍲 ${it.title}
                            <button type="button" onclick="removeVendorPromoItem('${p.promo_id}', ${it.menu_item_id})" title="Remove dish from promo" style="background:none; border:none; color:#b42318; font-weight:800; cursor:pointer; padding:0 2px;">✕</button>
                        </span>
                    `).join('')
                    : '<span style="font-size:11.5px; color:#68786a; font-style:italic;">Applies to all stall items (no specific dish filter)</span>';

                const addSelectHtml = availableToAdd.length
                    ? `<div style="display:flex; gap:6px; margin-top:8px;">
                        <select id="vp-add-sel-${p.promo_id}" style="flex:1; height:32px; border:1px solid #cdd8c9; border-radius:8px; padding:0 8px; font-size:11.5px; background:#ffffff;">
                            ${availableToAdd.map(d => `<option value="${String(d.id).replace(/^db_/, '')}">${d.title} (RM ${Number(d.price).toFixed(2)})</option>`).join('')}
                        </select>
                        <button type="button" onclick="addVendorPromoItem('${p.promo_id}')" style="background:#1e462c; color:#cbe896; border:none; padding:0 10px; border-radius:8px; font-size:11px; font-weight:800; cursor:pointer;">+ Add Item</button>
                       </div>`
                    : '';

                return `
                    <div style="background:#ffffff; border:1.5px solid #dce5d8; border-radius:16px; padding:16px; display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                            <span style="background:#1e462c; color:#cbe896; font-size:12px; font-weight:800; padding:4px 10px; border-radius:8px; letter-spacing:0.6px;">🏷️ ${p.promo_id}</span>
                            <span style="font-size:16px; font-weight:800; color:#1b6830;">-RM ${Number(p.discount_value).toFixed(2)}</span>
                        </div>
                        <div style="font-size:14px; font-weight:800; color:#16231a;">${p.promo_name}</div>
                        <div style="font-size:12px; color:#68786a;">Valid: <strong>${p.start_date}</strong> → <strong>${p.end_date}</strong></div>
                        <div style="background:#f8fbf6; border:1px solid #e4ece0; border-radius:10px; padding:10px;">
                            <div style="font-size:11px; font-weight:800; color:#4f6153; text-transform:uppercase; margin-bottom:6px;">Promo Items (${attached.length})</div>
                            <div style="display:flex; flex-wrap:wrap; gap:5px;">${itemsHtml}</div>
                            ${addSelectHtml}
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                            <button type="button" onclick="toggleVendorPromo('${p.promo_id}', ${!p.is_active})" style="background:${p.is_active ? '#e6f5e4' : '#fdecea'}; color:${p.is_active ? '#196127' : '#b42318'}; border:none; padding:5px 11px; border-radius:999px; font-size:11px; font-weight:800; cursor:pointer;">
                                ${p.is_active ? '● Active' : '● Paused'}
                            </button>
                            <button type="button" onclick="deleteVendorPromo('${p.promo_id}')" style="background:#fdecea; color:#b42318; border:1px solid #f5c2be; padding:5px 11px; border-radius:8px; font-size:11.5px; font-weight:800; cursor:pointer;">🗑️ Delete Promo</button>
                        </div>
                    </div>
                `;
            }).join('');
        } catch (e) {
            box.innerHTML = '<div style="color:#b42318;">Failed to load promos.</div>';
        }
    }

    async function handleSaveVendorPromo(e) {
        e.preventDefault();
        const selectedIds = Array.from(document.querySelectorAll('.vp-dish-chk:checked')).map(cb => cb.value);
        const fd = new FormData();
        fd.append('action', 'store');
        fd.append('seller_id', CURRENT_VENDOR_ID);
        fd.append('promo_id', document.getElementById('vp-code').value.trim().toUpperCase());
        fd.append('promo_name', document.getElementById('vp-name').value.trim());
        fd.append('discount_value', document.getElementById('vp-discount').value);
        fd.append('start_date', document.getElementById('vp-start').value);
        fd.append('end_date', document.getElementById('vp-end').value);
        fd.append('menu_item_ids', JSON.stringify(selectedIds));

        const res = await fetch('api_promo.php', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.success ? '🏷️ ' + data.message : '⚠️ ' + (data.error || 'Failed to create promo'), null);
        if (data.success) {
            e.target.reset();
            renderVendorPromoDishCheckboxes();
            loadVendorPromos();
        }
    }

    async function addVendorPromoItem(promoId) {
        const sel = document.getElementById('vp-add-sel-' + promoId);
        if (!sel || !sel.value) return;
        const fd = new FormData();
        fd.append('action', 'add_item');
        fd.append('promo_id', promoId);
        fd.append('menu_item_id', sel.value);
        const res = await fetch('api_promo.php', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.success ? '🍲 ' + data.message : '⚠️ ' + (data.error || 'Error'), null);
        loadVendorPromos();
    }

    async function removeVendorPromoItem(promoId, menuItemId) {
        const fd = new FormData();
        fd.append('action', 'remove_item');
        fd.append('promo_id', promoId);
        fd.append('menu_item_id', menuItemId);
        const res = await fetch('api_promo.php', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.success ? '✓ ' + data.message : '⚠️ ' + (data.error || 'Error'), null);
        loadVendorPromos();
    }

    async function toggleVendorPromo(promoId, nextState) {
        const fd = new FormData();
        fd.append('action', 'toggle');
        fd.append('promo_id', promoId);
        fd.append('is_active', nextState ? 'true' : 'false');
        await fetch('api_promo.php', { method: 'POST', body: fd });
        loadVendorPromos();
    }

    async function deleteVendorPromo(promoId) {
        if (!confirm('Delete promo "' + promoId + '" and all of its promo items?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('promo_id', promoId);
        const res = await fetch('api_promo.php', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.success ? '🗑️ ' + data.message : '⚠️ ' + (data.error || 'Error'), null);
        loadVendorPromos();
    }

    function filterVendorOrders(filter, btn) {
        currentVendorFilter = filter;
        document.querySelectorAll('.v-pill').forEach(p => p.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderVendorOrders();
    }

    async function updateOrderStatus(orderCode, newStatus) {
        const ord = vendorOrders.find(vo => vo && vo.code === orderCode);
        if (!ord) return;

        ord.status = newStatus;
        localStorage.setItem(VENDOR_ORDERS_KEY, JSON.stringify(vendorOrders));
        localStorage.setItem('unifood_vendor_orders', JSON.stringify(vendorOrders));

        // Sync status to unifood_orders in localStorage so Student and Rider see it immediately
        try {
            const studentOrders = JSON.parse(localStorage.getItem('unifood_orders') || '[]');
            studentOrders.forEach(so => {
                if (so && so.code === orderCode) {
                    so.vendorStatus = newStatus;
                    if (newStatus === 'ready') {
                        so.status = so.mode === 'delivery'
                            ? 'Order Ready at Stall · Waiting for Campus Runner ⚡'
                            : 'Ready for Self-Pickup at Counter ⚡';
                    } else if (newStatus === 'completed') {
                        so.status = so.mode === 'delivery' ? 'Delivered ✓' : 'Picked up ✓';
                    }
                }
            });
            localStorage.setItem('unifood_orders', JSON.stringify(studentOrders));
        } catch (e) { }

        // Persist status change to PostgreSQL database (triggers 10% platform commission if completed)
        let commDeducted = 0;
        try {
            const fd = new FormData();
            fd.append('action', 'vendor_status');
            fd.append('order_code', orderCode);
            fd.append('status', newStatus);
            const res = await fetch('api_rider.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data && data.platform_commission) {
                commDeducted = Number(data.platform_commission);
            }
        } catch (e) { }

        renderVendorOrders();
        if (newStatus === 'completed' && typeof refreshWalletBalance === 'function') {
            refreshWalletBalance();
        }
        if (newStatus === 'ready') {
            showToast(`⚡ Order #${orderCode} marked as READY at ${CURRENT_VENDOR_STALL}! Campus Runner can now pick it up.`, null);
        } else if (newStatus === 'completed' && commDeducted > 0) {
            showToast(`Order #${orderCode} completed! 10% platform commission (RM ${commDeducted.toFixed(2)}) deducted from E-Wallet.`, null);
        } else {
            showToast(`Order #${orderCode} updated to: ${newStatus.toUpperCase()}`, null);
        }
    }

    function renderVendorOrders() {
        const container = document.getElementById('vendor-orders-container');
        if (!container) return;

        if (vendorMeals.length === 0) {
            initVendorMeals();
        }

        // Remove any legacy orders in vendorOrders that do not belong to this stall
        vendorOrders = vendorOrders.filter(vo => {
            if (!vo || !Array.isArray(vo.items)) return false;
            return vo.items.some(itemBelongsToThisStall);
        });

        // Sync customer orders placed strictly for THIS vendor's shop (e.g. Cafe Abang Mirul)
        // studentOrders has the newest orders first (index 0 = most recent)
        const studentOrders = JSON.parse(localStorage.getItem('unifood_orders') || '[]');
        const existingMap = {};
        vendorOrders.forEach(vo => {
            if (vo && vo.code) {
                existingMap[vo.code] = vo;
            }
        });

        const orderedList = [];
        const seenCodes = new Set();

        studentOrders.forEach((so, index) => {
            if (!so || !Array.isArray(so.items)) return;
            const myStallItems = so.items.filter(itemBelongsToThisStall);
            // Only show this order if the customer ordered items from THIS vendor's shop
            if (myStallItems.length === 0) return;

            const stallSubtotal = myStallItems.reduce((sum, it) => sum + (Number(it.price) || 0) * (Number(it.qty) || 1), 0);
            const existing = existingMap[so.code];
            const orderTs = so.createdTimestamp || (existing && existing.createdTimestamp) || (Date.now() - index * 1000);

            if (!existing) {
                orderedList.push({
                    code: so.code,
                    sellerId: CURRENT_VENDOR_ID,
                    stallName: CURRENT_VENDOR_STALL,
                    customer: so.customerName || 'Campus Student',
                    userId: so.userId || null,
                    mode: so.mode || 'pickup',
                    spot: so.mode === 'delivery' ? (so.deliverySpot || 'Kolej Kediaman Satria') : CURRENT_VENDOR_STALL,
                    time: so.pickupTime || 'ASAP',
                    status: so.vendorStatus || 'preparing',
                    items: myStallItems,
                    total: stallSubtotal,
                    placedAt: so.createdAt || 'Just now',
                    createdTimestamp: orderTs,
                    sortOrder: index
                });
            } else {
                existing.items = myStallItems;
                existing.total = stallSubtotal;
                existing.createdTimestamp = orderTs;
                existing.sortOrder = index;
                if (so.riderState === 'completed' && existing.status !== 'completed') {
                    existing.status = 'completed';
                }
                orderedList.push(existing);
            }
            seenCodes.add(so.code);
        });

        // Append any remaining vendorOrders not in studentOrders
        vendorOrders.forEach((vo, idx) => {
            if (vo && vo.code && !seenCodes.has(vo.code)) {
                vo.sortOrder = studentOrders.length + idx;
                orderedList.push(vo);
            }
        });

        // Sort so the latest orders are always at the very top
        orderedList.sort((a, b) => {
            if (a.sortOrder !== undefined && b.sortOrder !== undefined && a.sortOrder !== b.sortOrder) {
                return a.sortOrder - b.sortOrder;
            }
            return (b.createdTimestamp || 0) - (a.createdTimestamp || 0);
        });

        vendorOrders = orderedList;
        localStorage.setItem(VENDOR_ORDERS_KEY, JSON.stringify(vendorOrders));
        localStorage.setItem('unifood_vendor_orders', JSON.stringify(vendorOrders));

        // Filter
        const filtered = vendorOrders.filter(o => {
            if (currentVendorFilter === 'all') return true;
            return o.status === currentVendorFilter;
        });

        // Update active stats
        const activeCount = vendorOrders.filter(o => o.status !== 'completed').length;
        const activeBadge = document.getElementById('vendor-stat-active');
        const tabCount = document.getElementById('active-orders-count');
        if (activeBadge) activeBadge.textContent = activeCount;
        if (tabCount) tabCount.textContent = activeCount;

        if (typeof refreshWalletBalance === 'function') {
            refreshWalletBalance();
        } else {
            const paidRev = vendorOrders.reduce((sum, o) => sum + (Number(o.total) || 0), 0);
            const salesEl = document.getElementById('vendor-stat-sales');
            if (salesEl) salesEl.textContent = 'RM ' + paidRev.toFixed(2);
        }

        const deliveryCount = vendorOrders.filter(o => o.mode === 'delivery').length;
        const delEl = document.getElementById('vendor-stat-deliveries');
        if (delEl) delEl.textContent = deliveryCount;

        if (filtered.length === 0) {
            container.innerHTML = `
                <div style="grid-column: 1 / -1; text-align:center; padding: 48px 16px; background:#fff; border-radius:16px; border:1px solid var(--border-color);">
                    <div style="font-size:32px; margin-bottom:8px;">☕</div>
                    <h4 style="font-size:16px; color:var(--text-dark); margin-bottom:4px;">No ${currentVendorFilter} orders found</h4>
                    <p style="font-size:13px; color:var(--text-muted);">Incoming student orders will appear right here automatically.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = filtered.map((ord) => {
            const isDelivery = ord.mode === 'delivery';
            const badgeClass = isDelivery ? 'v-badge-delivery' : 'v-badge-pickup';
            const badgeText = isDelivery ? `🛵 Delivery #${ord.code}` : `🏃 Pickup #${ord.code}`;
            const destLabel = isDelivery ? `Destination: <strong>${ord.spot}</strong>` : `Pickup Counter: <strong>${ord.spot}</strong>`;

            let actionBtn = '';
            if (ord.status === 'preparing') {
                actionBtn = `<button type="button" onclick="openRejectOrderModal('${ord.code}')" style="background:#fef3f2; border:1px solid #f5c2c0; color:#b42318; padding:7px 10px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer;">Reject</button>`
                    + `<button type="button" class="v-status-btn prep" onclick="updateOrderStatus('${ord.code}', 'ready')">Mark as Ready ⚡</button>`;
            } else if (ord.status === 'ready') {
                actionBtn = `<button type="button" class="v-status-btn ready" onclick="updateOrderStatus('${ord.code}', 'completed')">Mark Completed ✓</button>`;
            } else if (ord.status === 'cancelled') {
                actionBtn = `<span style="background:#fef3f2; color:#b42318; padding:6px 10px; border-radius:8px; font-size:11.5px; font-weight:700;">Rejected &amp; Refunded</span>`;
            } else {
                actionBtn = `<span class="v-status-btn done">Completed ✓</span>`;
            }

            const itemsHtml = ord.items.map(it => {
                const itemTotal = (it.price * it.qty).toFixed(2);
                const noteTag = it.notes ? `<div style="font-size:11px; color:#8c6a27; margin-top:2px;">+ ${String(it.notes).replace(/</g, '&lt;')}</div>` : '';
                return `<div class="v-order-item-row"><span><strong>${it.qty}x</strong> ${it.title}${noteTag}</span><span>RM ${itemTotal}</span></div>`;
            }).join('');

            const rejectBanner = ord.rejectReason
                ? `<div style="font-size:11.5px; color:#b42318; background:#fef3f2; border:1px solid #f5c2c0; border-radius:7px; padding:6px 9px; margin-bottom:8px;">Reason: ${String(ord.rejectReason).replace(/</g, '&lt;')}</div>`
                : '';

            return `
                <div class="vendor-order-card">
                    <div>
                        <div class="v-order-head">
                            <div>
                                <span class="${badgeClass}">${badgeText}</span>
                                <div style="font-size:11.5px; color:#78867a; margin-top:6px;">${ord.customer} · Placed at ${ord.placedAt}</div>
                            </div>
                            <span style="font-size:12px; font-weight:700; color:#4e5e51;">⏰ ${ord.time}</span>
                        </div>

                        <div style="font-size:12px; color:#4a5b4d; margin-bottom:8px;">📍 ${destLabel}</div>
                        ${rejectBanner}

                        <div class="v-order-items">
                            ${itemsHtml}
                        </div>
                    </div>

                    <div class="v-order-footer" style="gap:8px; flex-wrap:wrap;">
                        <div style="font-size:14px; font-weight:800; color:var(--forest);">Total: RM ${Number(ord.total).toFixed(2)}</div>
                        <div style="display:flex; align-items:center; gap:7px; flex-wrap:wrap;">
                            <a href="receipt.php?code=${encodeURIComponent(ord.code)}" target="_blank" rel="noopener"
                               style="display:inline-flex; align-items:center; gap:5px; padding:7px 11px; border-radius:8px; border:1px solid #dfd6c3; background:#fffdf9; color:#1e462c; font-size:12px; font-weight:600; text-decoration:none; cursor:pointer;">
                                Print receipt
                            </a>
                            ${actionBtn}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderVendorMenu() {
        const container = document.getElementById('vendor-menu-container');
        if (!container) return;

        const countEl = document.getElementById('menu-items-count');
        if (countEl) countEl.textContent = vendorMeals.length;

        // Low-stock alert banner (<= 5 portions or Sold Out)
        const lowBanner = document.getElementById('vendor-low-stock-banner');
        if (lowBanner) {
            const lowItems = vendorMeals.filter(m => {
                const q = m.quantity !== undefined ? parseInt(m.quantity, 10) : 50;
                return q <= 5 || m.available === false;
            });
            if (lowItems.length > 0) {
                lowBanner.style.display = 'block';
                lowBanner.innerHTML = `<div style="font-size:12.5px; font-weight:700; color:#92400e; margin-bottom:8px;">Low Stock Alert (${lowItems.length} dish${lowItems.length === 1 ? '' : 'es'} running low or sold out):</div>`
                    + `<div style="display:flex; flex-wrap:wrap; gap:8px;">`
                    + lowItems.map(li => {
                        const q = li.quantity !== undefined ? parseInt(li.quantity, 10) : 0;
                        return `<span style="display:inline-flex; align-items:center; gap:6px; background:#fff; border:1px solid #f0d49b; border-radius:8px; padding:4px 9px; font-size:12px;"><strong>${li.title}</strong> (${q} left) <button type="button" onclick="quickRestockMeal('${li.id}', 20)" style="background:#1e462c; color:#f4dfab; border:none; border-radius:5px; padding:2px 7px; font-size:11px; font-weight:600; cursor:pointer;">+20 Restock</button></span>`;
                    }).join('')
                    + `</div>`;
            } else {
                lowBanner.style.display = 'none';
            }
        }

        if (vendorMeals.length === 0) {
            container.innerHTML = `
                <div style="grid-column: 1 / -1; text-align:center; padding: 48px 16px; background:#fff; border-radius:16px; border:1px solid var(--border-color);">
                    <div style="font-size:36px; margin-bottom:8px;">🍽️</div>
                    <h4 style="font-size:16px; color:var(--text-dark); margin-bottom:4px;">No dishes in your stall menu yet</h4>
                    <p style="font-size:13px; color:var(--text-muted); margin-bottom:16px;">Add dishes to start taking customer orders for ${CURRENT_VENDOR_STALL}.</p>
                    <button type="button" class="banner-cta" onclick="openAddDishModal()">+ Add First Dish</button>
                </div>
            `;
            return;
        }

        container.innerHTML = vendorMeals.map(meal => {
            const isAvailable = meal.available !== false && (meal.quantity === undefined || parseInt(meal.quantity, 10) > 0);
            const qty = meal.quantity !== undefined ? parseInt(meal.quantity, 10) : 50;

            const thumbHTML = meal.imageUrl
                ? `<img src="${meal.imageUrl}" alt="${meal.title}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">`
                : (meal.svg || `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><circle cx="32" cy="32" r="26" fill="#e8f3e5"/><text x="32" y="38" font-size="22" text-anchor="middle">🍲</text></svg>`);

            return `
                <div class="v-menu-card">
                    <div>
                        <div class="v-menu-top">
                            <div class="v-menu-thumb" style="position:relative; overflow:hidden;">${thumbHTML}</div>
                            <div style="flex:1;">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:4px;">
                                    <h4 style="font-size:14px; font-weight:700; color:var(--text-dark); margin-bottom:2px;">${meal.title}</h4>
                                    <span style="font-size:10px; font-weight:800; background:#e8f4e6; color:#1e462c; padding:2px 6px; border-radius:999px;">${(meal.category || 'LOCAL').toUpperCase()}</span>
                                </div>
                                <div style="font-size:11.5px; color:#78867a;">${meal.stall}</div>
                                <div style="display:flex; align-items:center; gap:8px; margin-top:4px; flex-wrap:wrap;">
                                    <span style="font-size:14px; font-weight:800; color:var(--forest);">RM ${Number(meal.price).toFixed(2)}</span>
                                    <span style="font-size:11px; font-weight:700; background:${qty <= 0 ? '#fde8e8' : (qty <= 5 ? '#fff3cd' : '#f0f5ec')}; color:${qty <= 0 ? '#b42318' : (qty <= 5 ? '#92400e' : '#305b38')}; padding:2px 6px; border-radius:6px;">📦 Stock: ${qty}${qty <= 5 && qty > 0 ? ' (Low!)' : ''}</span>
                                    ${(() => { try { const a = JSON.parse(meal.addonsJson || '[]'); return a.length ? `<span style="font-size:10.5px; font-weight:600; background:#f5eedc; color:#8c6a27; padding:2px 6px; border-radius:6px;">+${a.length} add-on${a.length > 1 ? 's' : ''}</span>` : ''; } catch(e){ return ''; } })()}
                                </div>
                            </div>
                        </div>
                        <p style="font-size:12px; color:#68786a; line-height:1.4; margin-top:10px;">${meal.desc || 'No description provided.'}</p>
                    </div>

                    <div class="v-stock-toggle" style="display:flex; justify-content:space-between; align-items:center; gap:6px; flex-wrap:wrap; margin-top:12px; padding-top:10px; border-top:1px solid #eef2ec;">
                        <span style="font-size:11.5px; font-weight:700; color:${isAvailable ? '#256531' : '#b23725'};">
                            ${isAvailable ? '🟢 In Stock' : '🔴 Sold Out'}
                        </span>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn-outline" style="padding:5px 10px; font-size:11.5px; display:inline-flex; align-items:center; gap:4px;"
                                    data-id="${meal.id}" onclick="openEditDishModal(this.dataset.id)">
                                ✏️ Edit Dish
                            </button>
                            <button type="button" class="btn-outline" style="padding:5px 10px; font-size:11.5px;"
                                    data-id="${meal.id}" onclick="toggleMealStock(this.dataset.id)">
                                ${isAvailable ? 'Set Sold Out' : 'Set Available'}
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function toggleMealStock(mealId) {
        const meal = vendorMeals.find(m => m.id === mealId);
        if (!meal) return;
        meal.available = !(meal.available !== false);

        // Sync with PostgreSQL API if db item
        try {
            const formData = new FormData();
            formData.append('action', 'toggle_stock');
            formData.append('id', mealId);
            formData.append('available', meal.available);
            fetch('api_menu.php', { method: 'POST', body: formData });
        } catch (e) {
            // Ignore network errors
        }

        // Update localStorage
        const customMeals = JSON.parse(localStorage.getItem('unifood_custom_meals') || '[]');
        const idx = customMeals.findIndex(m => m.id === mealId);
        if (idx !== -1) {
            customMeals[idx].available = meal.available;
            localStorage.setItem('unifood_custom_meals', JSON.stringify(customMeals));
        }

        renderVendorMenu();
        showToast(`${meal.title}: ${meal.available ? 'In Stock (Available)' : 'Sold Out (Habis)'}`, null);
    }

    function openAddDishModal() {
        const modal = document.getElementById('add-dish-modal');
        if (modal) modal.classList.add('open');
    }

    function closeAddDishModal() {
        const modal = document.getElementById('add-dish-modal');
        if (modal) modal.classList.remove('open');
    }

    // Image preview helper for file input
    function previewDishImage(input, type) {
        const file = input.files && input.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            const previewEl = document.getElementById(type === 'edit' ? 'edit-dish-preview' : 'new-dish-preview');
            const wrapEl = document.getElementById(type === 'edit' ? 'edit-dish-preview-wrap' : 'new-dish-preview-wrap');
            if (previewEl) {
                previewEl.src = e.target.result;
                previewEl.style.display = 'block';
            }
            if (wrapEl) wrapEl.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    // Image preview helper for URL input
    function previewUrlImage(url, type) {
        const previewEl = document.getElementById(type === 'edit' ? 'edit-dish-preview' : 'new-dish-preview');
        const wrapEl = document.getElementById(type === 'edit' ? 'edit-dish-preview-wrap' : 'new-dish-preview-wrap');
        if (url && url.trim().length > 5) {
            if (previewEl) {
                previewEl.src = url.trim();
                previewEl.style.display = 'block';
            }
            if (wrapEl) wrapEl.style.display = 'block';
        } else {
            if (previewEl) previewEl.style.display = 'none';
        }
    }

    // OPEN EDIT MODAL
    function openEditDishModal(mealId) {
        const meal = vendorMeals.find(m => m.id === mealId);
        if (!meal) return;

        document.getElementById('edit-dish-id').value = meal.id;
        document.getElementById('edit-dish-title').value = meal.title || '';
        document.getElementById('edit-dish-category').value = meal.category || 'local';
        document.getElementById('edit-dish-price').value = meal.price ? Number(meal.price).toFixed(2) : '5.00';
        document.getElementById('edit-dish-quantity').value = meal.quantity !== undefined ? meal.quantity : 50;
        document.getElementById('edit-dish-badge').value = meal.badge || '';
        document.getElementById('edit-dish-desc').value = meal.desc || '';
        const editAddonsEl = document.getElementById('edit-dish-addons');
        if (editAddonsEl) editAddonsEl.value = formatAddonsToTextarea(meal.addonsJson || '[]');
        document.getElementById('edit-dish-available').checked = meal.available !== false && (meal.quantity === undefined || meal.quantity > 0);

        const previewEl = document.getElementById('edit-dish-preview');
        const wrapEl = document.getElementById('edit-dish-preview-wrap');
        const urlInput = document.getElementById('edit-dish-url');
        const fileInput = document.getElementById('edit-dish-file');
        if (fileInput) fileInput.value = '';

        if (meal.imageUrl) {
            if (urlInput) urlInput.value = meal.imageUrl;
            if (previewEl) {
                previewEl.src = meal.imageUrl;
                previewEl.style.display = 'block';
            }
            if (wrapEl) wrapEl.style.display = 'block';
        } else {
            if (urlInput) urlInput.value = '';
            if (previewEl) previewEl.style.display = 'none';
        }

        const modal = document.getElementById('edit-dish-modal');
        if (modal) modal.classList.add('open');
    }

    function closeEditDishModal() {
        const modal = document.getElementById('edit-dish-modal');
        if (modal) modal.classList.remove('open');
    }

    // SAVE EDITED DISH
    async function handleSaveEditedDish(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('btn-save-edit-dish');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving changes...';
        }

        const dishId = document.getElementById('edit-dish-id').value;
        const title = document.getElementById('edit-dish-title').value.trim();
        const category = document.getElementById('edit-dish-category').value;
        const price = parseFloat(document.getElementById('edit-dish-price').value) || 5.00;
        const quantity = parseInt(document.getElementById('edit-dish-quantity').value, 10) || 0;
        const badge = document.getElementById('edit-dish-badge').value.trim().toUpperCase() || 'SPECIAL';
        const desc = document.getElementById('edit-dish-desc').value.trim();
        const editAddonsEl = document.getElementById('edit-dish-addons');
        const addonsJson = parseAddonsTextarea(editAddonsEl ? editAddonsEl.value : '');
        const available = document.getElementById('edit-dish-available').checked && quantity > 0;
        const fileInput = document.getElementById('edit-dish-file');
        const urlInput = document.getElementById('edit-dish-url');
        const imageUrl = urlInput ? urlInput.value.trim() : '';

        const formData = new FormData();
        formData.append('action', 'edit');
        formData.append('id', dishId);
        formData.append('title', title);
        formData.append('category', category);
        formData.append('price', price);
        formData.append('quantity', quantity);
        formData.append('badge', badge);
        formData.append('description', desc);
        formData.append('addons_json', addonsJson);
        formData.append('image_url', imageUrl);
        formData.append('available', available);

        if (fileInput && fileInput.files && fileInput.files[0]) {
            formData.append('photo', fileInput.files[0]);
        }

        let updatedItem = null;

        try {
            const res = await fetch('api_menu.php', {
                method: 'POST',
                body: formData
            });
            const result = await res.json();
            if (result.success && result.item) {
                updatedItem = result.item;
            }
        } catch (err) {
            console.warn('API edit error, saving locally:', err);
        }

        // Update in-memory vendorMeals
        const meal = vendorMeals.find(m => m.id === dishId);
        if (meal) {
            meal.title = title;
            meal.category = category;
            meal.price = price;
            meal.quantity = quantity;
            meal.badge = badge;
            meal.desc = desc;
            meal.addonsJson = addonsJson;
            meal.available = available;
            if (updatedItem && updatedItem.imageUrl) {
                meal.imageUrl = updatedItem.imageUrl;
            } else if (imageUrl) {
                meal.imageUrl = imageUrl;
            }
        }

        // Update localStorage
        const customMeals = JSON.parse(localStorage.getItem('unifood_custom_meals') || '[]');
        const cIdx = customMeals.findIndex(m => m.id === dishId);
        if (cIdx !== -1) {
            customMeals[cIdx].title = title;
            customMeals[cIdx].category = category;
            customMeals[cIdx].price = price;
            customMeals[cIdx].quantity = quantity;
            customMeals[cIdx].badge = badge;
            customMeals[cIdx].desc = desc;
            customMeals[cIdx].available = available;
            if (meal && meal.imageUrl) customMeals[cIdx].imageUrl = meal.imageUrl;
        } else if (meal) {
            customMeals.unshift(meal);
        }
        localStorage.setItem('unifood_custom_meals', JSON.stringify(customMeals));

        closeEditDishModal();
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Save Changes ↗';
        }

        renderVendorMenu();
        showToast(`✅ "${title}" updated successfully!`, null);
    }

    async function handleAddNewDish(e) {
        e.preventDefault();
        const submitBtn = e.target.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Adding dish...';
        }

        const title = document.getElementById('new-dish-title').value.trim();
        const category = document.getElementById('new-dish-category').value;
        const price = parseFloat(document.getElementById('new-dish-price').value) || 5.00;
        const quantity = parseInt(document.getElementById('new-dish-quantity').value, 10) || 50;
        const prep = parseInt(document.getElementById('new-dish-prep').value, 10) || 8;
        const badge = document.getElementById('new-dish-badge').value.trim().toUpperCase() || 'NEW ITEM';
        const desc = document.getElementById('new-dish-desc').value.trim() || 'Freshly made at campus stall.';
        const newAddonsEl = document.getElementById('new-dish-addons');
        const addonsJson = parseAddonsTextarea(newAddonsEl ? newAddonsEl.value : '');
        const fileInput = document.getElementById('new-dish-file');
        const urlInput = document.getElementById('new-dish-url');
        const imageUrl = urlInput ? urlInput.value.trim() : '';

        const currentStall = CURRENT_VENDOR_STALL;
        const currentCampus = CURRENT_VENDOR_CAMPUS;

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('title', title);
        formData.append('category', category);
        formData.append('price', price);
        formData.append('quantity', quantity);
        formData.append('prep_mins', prep);
        formData.append('badge', badge);
        formData.append('description', desc);
        formData.append('addons_json', addonsJson);
        formData.append('image_url', imageUrl);

        if (fileInput && fileInput.files && fileInput.files[0]) {
            formData.append('photo', fileInput.files[0]);
        }

        let newMeal = null;

        // 1. Submit to PostgreSQL database via api_menu.php
        try {
            const response = await fetch('api_menu.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success && result.item) {
                newMeal = result.item;
            }
        } catch (err) {
            console.warn('API error, saving locally:', err);
        }

        // Fallback meal object if offline
        if (!newMeal) {
            newMeal = {
                id: 'custom_' + Date.now(),
                sellerId: CURRENT_VENDOR_ID,
                title: title,
                stall: currentStall + ' · ' + currentCampus,
                category: category,
                badge: badge,
                price: price,
                prepMins: prep,
                quantity: quantity,
                imageUrl: imageUrl,
                rating: 5.0,
                popularRank: 1,
                desc: desc,
                available: true
            };
        }

        if (!newMeal.svg) {
            newMeal.svg = typeof getDishSvg === 'function' ? getDishSvg(category) : `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><circle cx="32" cy="32" r="26" fill="#e8f3e5"/><text x="32" y="38" font-size="22" text-anchor="middle">🍲</text></svg>`;
        }

        // 2. Save into localStorage tagged with this vendor
        const customMeals = JSON.parse(localStorage.getItem('unifood_custom_meals') || '[]');
        customMeals.unshift(newMeal);
        localStorage.setItem('unifood_custom_meals', JSON.stringify(customMeals));

        // 3. Prepend to vendorMeals
        vendorMeals.unshift(newMeal);

        // 4. Reset modal form
        closeAddDishModal();
        e.target.reset();
        const previewEl = document.getElementById('new-dish-preview');
        const wrapEl = document.getElementById('new-dish-preview-wrap');
        if (previewEl) previewEl.style.display = 'none';
        if (wrapEl) wrapEl.style.display = 'none';

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Save Dish to Menu ↗';
        }

        renderVendorMenu();
        showToast(`🎉 "${title}" added to ${CURRENT_VENDOR_STALL} menu!`, null);
    }

    // Init on load
    document.addEventListener('DOMContentLoaded', () => {
        initVendorMeals();
        populateVendorSettingsUI();
        const sndBtn = document.getElementById('btn-sound-toggle');
        if (sndBtn) sndBtn.textContent = vendorSoundEnabled ? 'Sound: On' : 'Sound: Off';
        renderVendorMenu();
        updateStallUI();
        renderVendorOrders();
        pollLiveVendorOrders(true);
        setInterval(() => pollLiveVendorOrders(true), 10000);
        renderVendorPromoDishCheckboxes();
        loadVendorPromos();
        loadVendorReviews();
        loadVendorPayouts();
    });
</script>

<?php require_once 'footer.php'; ?>

