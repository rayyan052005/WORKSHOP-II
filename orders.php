<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_login();

// Vendor and Admin accounts are strictly for business/management, not customer orders
$curRoleOrd = strtolower(trim((string)($_SESSION['role'] ?? '')));
if (in_array($curRoleOrd, ['admin', 'superadmin'], true)) {
    header('Location: admin.php');
    exit;
}
if (in_array($curRoleOrd, ['seller', 'vendor'], true)) {
    header('Location: vendor.php');
    exit;
}

$pageTitle = 'UniFood | My Orders';
$activePage = 'orders';
require_once 'header.php';
?>

<div class="page-header">
    <div class="header-title">
        <h1>My orders</h1>
        <p>Orders placed by <strong><?= htmlspecialchars($fullName ?? 'your account', ENT_QUOTES, 'UTF-8') ?></strong>. Track preparation, pickup codes, and campus delivery.</p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <button type="button" onclick="openReviewModal('menu', 0, '', '')" style="background:#1e462c; color:#f4dfab; border:1px solid rgba(198,160,82,0.35); padding:8px 14px; border-radius:8px; font-size:12.5px; font-weight:600; cursor:pointer;">Review delivered orders</button>
        <a href="index.php" class="header-tag">← Back to menu</a>
    </div>
</div>

<div class="orders-list" id="orders-container"></div>

<?php require_once 'footer.php'; ?>

