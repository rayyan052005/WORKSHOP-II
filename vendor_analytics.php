<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_login(['seller', 'vendor', 'admin', 'superadmin']);

$roleLower = strtolower(trim((string)($_SESSION['role'] ?? '')));
$isAdmin = in_array($roleLower, ['admin', 'superadmin'], true);

$vendorSellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
if ($isAdmin && isset($_GET['seller_id']) && is_numeric($_GET['seller_id']) && (int)$_GET['seller_id'] > 0) {
    $vendorSellerId = (int)$_GET['seller_id'];
}

$vendorStallName = $_SESSION['stall_name'] ?? 'Cafe Abang Mirul';
$vendorCampusLocation = $_SESSION['campus_location'] ?? 'Main Campus';
$allSellersList = [];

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

    $stCur = $pdo->prepare('SELECT id, stall_name, campus_location FROM sellers WHERE id = :id LIMIT 1');
    $stCur->execute(['id' => $vendorSellerId]);
    if ($sRow = $stCur->fetch()) {
        $vendorStallName = $sRow['stall_name'];
        $vendorCampusLocation = $sRow['campus_location'] ?: 'Main Campus';
    }

    if ($isAdmin) {
        $allSellersList = $pdo->query('SELECT id, stall_name FROM sellers ORDER BY id DESC')->fetchAll();
    }
} catch (Throwable $e) {
    // Graceful fallback
}

$pageTitle = 'UniFood | Business & Sales Analytics';
$activePage = 'vendor_analytics';
$stallNameEsc = htmlspecialchars($vendorStallName, ENT_QUOTES, 'UTF-8');
$campusEsc = htmlspecialchars($vendorCampusLocation, ENT_QUOTES, 'UTF-8');
$analyticsBootJson = json_encode([
    'sellerId' => $vendorSellerId,
    'stallName' => $vendorStallName,
    'campusLocation' => $vendorCampusLocation,
    'isAdmin' => $isAdmin,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

require_once 'header.php';
?>

<style>
    .va-hero {
        background: #fffdf9;
        border: 1px solid #e4dccb;
        border-top: 2.5px solid #c6a052;
        border-radius: 16px;
        padding: 22px 26px;
        margin-bottom: 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        box-shadow: 0 10px 28px rgba(30, 70, 44, 0.055);
    }

    .va-hero-left h1 {
        font-size: 25px;
        font-weight: 700;
        color: var(--forest);
        letter-spacing: -0.5px;
        margin: 4px 0 4px;
    }

    .va-hero-left p {
        font-size: 13.5px;
        color: var(--text-muted);
    }

    .va-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .va-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 14px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 600;
        border: 1px solid #dfd6c3;
        background: #fffdf9;
        color: var(--text-dark);
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .va-btn:hover {
        background: #f5eedc;
        border-color: #c6a052;
    }

    .va-btn-primary {
        background: var(--forest);
        border-color: var(--forest);
        color: #f4dfab;
    }

    .va-btn-primary:hover {
        background: #112a1a;
        border-color: #112a1a;
        color: #f4dfab;
    }

    /* Period Summary Cards (Daily / Weekly / Monthly) */
    .va-period-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }

    .va-period-card {
        background: #fffdf9;
        border: 1.5px solid #e4dccb;
        border-radius: 14px;
        padding: 18px 20px;
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
        overflow: hidden;
    }

    .va-period-card:hover {
        border-color: #c6a052;
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(30, 70, 44, 0.08);
    }

    .va-period-card.active {
        background: radial-gradient(circle at 80% 15%, #2d6641 0%, #1e462c 55%, #112a1a 100%);
        border-color: #c6a052;
        color: #fbf8f0;
        box-shadow: 0 16px 32px rgba(17, 42, 26, 0.22);
    }

    .va-period-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .va-period-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #8c6a27;
    }

    .va-period-card.active .va-period-eyebrow {
        color: #e7cb88;
    }

    .va-period-pill {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f5eedc;
        color: #1e462c;
    }

    .va-period-card.active .va-period-pill {
        background: rgba(198, 160, 82, 0.24);
        color: #f4dfab;
        border: 1px solid rgba(198, 160, 82, 0.45);
    }

    .va-period-val {
        font-size: 27px;
        font-weight: 700;
        letter-spacing: -0.6px;
        color: var(--forest);
        font-variant-numeric: tabular-nums;
        margin-bottom: 4px;
    }

    .va-period-card.active .va-period-val {
        color: #fbf8f0;
    }

    .va-period-sub {
        font-size: 12px;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-variant-numeric: tabular-nums;
    }

    .va-period-card.active .va-period-sub {
        color: rgba(246, 241, 230, 0.8);
    }

    /* Controls Bar */
    .va-controls {
        background: #fffdf9;
        border: 1px solid #e4dccb;
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .va-seg {
        display: inline-flex;
        background: #f2ece0;
        border: 1px solid #e0d6c2;
        border-radius: 10px;
        padding: 3px;
        gap: 3px;
    }

    .va-seg-btn {
        border: none;
        background: transparent;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: #5b554a;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .va-seg-btn.active {
        background: var(--forest);
        color: #f4dfab;
        box-shadow: 0 2px 8px rgba(17, 42, 26, 0.18);
    }

    .va-select {
        height: 38px;
        border: 1px solid #d7ccb6;
        border-radius: 9px;
        background: #ffffff;
        color: var(--text-dark);
        padding: 0 12px;
        font-size: 13px;
        font-weight: 600;
        outline: none;
        min-width: 210px;
        cursor: pointer;
    }

    .va-select:focus {
        border-color: var(--forest);
    }

    /* Secondary KPI strip */
    .va-mini-kpis {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    .va-mini-card {
        background: #fffdf9;
        border: 1px solid #e4dccb;
        border-radius: 12px;
        padding: 14px 16px;
    }

    .va-mini-lbl {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #7a7365;
        margin-bottom: 6px;
    }

    .va-mini-val {
        font-size: 19px;
        font-weight: 700;
        color: var(--forest);
        font-variant-numeric: tabular-nums;
    }

    .va-mini-note {
        font-size: 11.5px;
        color: #686256;
        margin-top: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Charts Row */
    .va-charts-grid {
        display: grid;
        grid-template-columns: 1.65fr 1fr;
        gap: 18px;
        margin-bottom: 22px;
    }

    .va-card {
        background: #fffdf9;
        border: 1px solid #e4dccb;
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 6px 20px rgba(30, 70, 44, 0.04);
    }

    .va-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .va-card-head h3 {
        font-size: 16px;
        font-weight: 700;
        color: var(--forest);
        margin-bottom: 2px;
    }

    .va-card-head p {
        font-size: 12px;
        color: var(--text-muted);
    }

    .va-chart-wrap {
        position: relative;
        height: 280px;
        width: 100%;
    }

    /* Per-Menu Table */
    .va-table-wrap {
        overflow-x: auto;
    }

    table.va-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    table.va-table th {
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #686256;
        padding: 11px 10px;
        border-bottom: 1.5px solid #e4dccb;
        white-space: nowrap;
    }

    table.va-table th.num,
    table.va-table td.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    table.va-table td {
        padding: 12px 10px;
        border-bottom: 1px solid #f0e9db;
        vertical-align: middle;
    }

    table.va-table tbody tr:hover {
        background: #faf6ed;
    }

    table.va-table tbody tr.row-selected {
        background: #eef6f0;
    }

    .va-dish-cell {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 210px;
    }

    .va-dish-img {
        width: 42px;
        height: 42px;
        border-radius: 9px;
        object-fit: cover;
        border: 1px solid #e4dccb;
        flex-shrink: 0;
        background: #f5f1e8;
    }

    .va-cat-pill {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        background: #f5eedc;
        color: #8c6a27;
        padding: 2px 7px;
        border-radius: 5px;
        margin-top: 2px;
    }

    .va-share-bar {
        width: 78px;
        height: 7px;
        background: #eee7d8;
        border-radius: 999px;
        overflow: hidden;
        display: inline-block;
        vertical-align: middle;
        margin-right: 6px;
    }

    .va-share-fill {
        height: 100%;
        background: linear-gradient(90deg, #1e462c, #2d6641);
        border-radius: 999px;
    }

    .va-inspect-btn {
        background: #fffdf9;
        border: 1px solid #d7ccb6;
        color: var(--forest);
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .va-inspect-btn:hover,
    .va-inspect-btn.active {
        background: var(--forest);
        border-color: var(--forest);
        color: #f4dfab;
    }

    .va-insight-pill {
        background: #f8f4ea;
        border: 1px solid #e4dccb;
        border-left: 3.5px solid #c6a052;
        border-radius: 10px;
        padding: 11px 13px;
        font-size: 12px;
        color: #3f3a32;
        line-height: 1.5;
        margin-top: 12px;
    }

    @media (max-width: 1120px) {
        .va-charts-grid { grid-template-columns: 1fr; }
        .va-mini-kpis { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 760px) {
        .va-period-grid { grid-template-columns: 1fr; }
        .va-mini-kpis { grid-template-columns: 1fr; }
    }

    @media print {
        aside.sidebar, header.top-nav, .va-actions, .va-controls { display: none !important; }
        main.main-content { padding: 0 !important; }
        .va-card, .va-period-card, .va-hero { box-shadow: none !important; break-inside: avoid; }
    }
</style>

<!-- Vendor Analytics Header -->
<div class="va-hero">
    <div class="va-hero-left">
        <div style="display:inline-flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <span style="background:#f5eedc; color:#8c6a27; font-size:10.5px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; padding:3px 9px; border-radius:5px;">Business Analytics</span>
            <span id="va-stall-pill" style="background:#1e462c; color:#f4dfab; font-size:11px; font-weight:600; padding:3px 9px; border-radius:5px;"><?= $stallNameEsc ?></span>
            <span id="va-campus-pill" style="color:#686256; font-size:12.5px;"><?= $campusEsc ?></span>
        </div>
        <h1>Sales &amp; Menu Performance</h1>
        <p>Analyse daily, weekly, and monthly revenue, units sold, and net earnings after 10% platform commission for every dish.</p>
    </div>
    <div class="va-actions">
        <?php if ($isAdmin && !empty($allSellersList)): ?>
            <select id="va-admin-seller-select" class="va-select" style="min-width:190px;" onchange="switchAnalyticsSeller(this.value)">
                <?php foreach ($allSellersList as $sl): ?>
                    <?php $selAttr = ((int)$sl['id'] === $vendorSellerId) ? ' selected' : ''; ?>
                    <option value="<?= (int)$sl['id'] ?>"<?= $selAttr ?>><?= htmlspecialchars($sl['stall_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <a href="vendor.php" class="va-btn">← Vendor portal</a>
        <a id="va-statement-link" href="vendor_statement.php?seller_id=<?= (int)$vendorSellerId ?>" target="_blank" rel="noopener" class="va-btn">Monthly statement (PDF)</a>
        <button type="button" class="va-btn" onclick="exportAnalyticsCsv()">Export CSV</button>
        <button type="button" class="va-btn va-btn-primary" onclick="window.print()">Print report</button>
    </div>
</div>

<!-- 3 At-a-Glance Period Cards: Daily / Weekly / Monthly -->
<div class="va-period-grid">
    <div class="va-period-card active" id="card-period-daily" onclick="setAnalyticsPeriod('daily')">
        <div class="va-period-top">
            <span class="va-period-eyebrow">Daily Sales (Today)</span>
            <span class="va-period-pill" id="pill-daily-orders">0 orders</span>
        </div>
        <div class="va-period-val" id="val-daily-rev">RM 0.00</div>
        <div class="va-period-sub">
            <span id="sub-daily-net">Net: RM 0.00</span>
            <span id="sub-daily-units">0 dishes sold</span>
        </div>
    </div>

    <div class="va-period-card" id="card-period-weekly" onclick="setAnalyticsPeriod('weekly')">
        <div class="va-period-top">
            <span class="va-period-eyebrow">Weekly Sales (Last 7 Days)</span>
            <span class="va-period-pill" id="pill-weekly-orders">0 orders</span>
        </div>
        <div class="va-period-val" id="val-weekly-rev">RM 0.00</div>
        <div class="va-period-sub">
            <span id="sub-weekly-net">Net: RM 0.00</span>
            <span id="sub-weekly-units">0 dishes sold</span>
        </div>
    </div>

    <div class="va-period-card" id="card-period-monthly" onclick="setAnalyticsPeriod('monthly')">
        <div class="va-period-top">
            <span class="va-period-eyebrow">Monthly Sales (Last 30 Days)</span>
            <span class="va-period-pill" id="pill-monthly-orders">0 orders</span>
        </div>
        <div class="va-period-val" id="val-monthly-rev">RM 0.00</div>
        <div class="va-period-sub">
            <span id="sub-monthly-net">Net: RM 0.00</span>
            <span id="sub-monthly-units">0 dishes sold</span>
        </div>
    </div>
</div>

<!-- Interactive Period & Per-Menu Drilldown Toolbar -->
<div class="va-controls">
    <div class="va-seg" role="tablist" aria-label="Sales timeframe">
        <button type="button" class="va-seg-btn active" id="seg-daily" onclick="setAnalyticsPeriod('daily')">Daily (7 Days)</button>
        <button type="button" class="va-seg-btn" id="seg-weekly" onclick="setAnalyticsPeriod('weekly')">Weekly (8 Weeks)</button>
        <button type="button" class="va-seg-btn" id="seg-monthly" onclick="setAnalyticsPeriod('monthly')">Monthly (6 Months)</button>
    </div>

    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <label for="va-menu-filter" style="font-size:12px; font-weight:600; color:#686256;">Filter by menu:</label>
        <select id="va-menu-filter" class="va-select" onchange="setAnalyticsMenuFilter(this.value)">
            <option value="0">All menu items</option>
        </select>
        <button type="button" class="va-btn" id="va-clear-dish-btn" style="display:none;" onclick="setAnalyticsMenuFilter(0)">Show all dishes</button>
    </div>
</div>

<!-- Selected Window KPIs -->
<div class="va-mini-kpis">
    <div class="va-mini-card">
        <div class="va-mini-lbl" id="lbl-win-gross">7-Day Gross Sales</div>
        <div class="va-mini-val" id="val-win-gross">RM 0.00</div>
        <div class="va-mini-note" id="note-win-comm">10% platform fee: RM 0.00</div>
    </div>
    <div class="va-mini-card">
        <div class="va-mini-lbl">Net Vendor Earnings</div>
        <div class="va-mini-val" id="val-win-net">RM 0.00</div>
        <div class="va-mini-note" id="note-win-aov">Avg order value: RM 0.00</div>
    </div>
    <div class="va-mini-card">
        <div class="va-mini-lbl">Orders &amp; Units</div>
        <div class="va-mini-val" id="val-win-units">0 dishes</div>
        <div class="va-mini-note" id="note-win-split">Pickup: 0 · Delivery: 0</div>
    </div>
    <div class="va-mini-card">
        <div class="va-mini-lbl">Top Performing Dish</div>
        <div class="va-mini-val" id="val-win-top" style="font-size:16px; line-height:1.25;">—</div>
        <div class="va-mini-note" id="note-win-top">No sales yet in this period</div>
    </div>
</div>

<!-- Charts Row -->
<div class="va-charts-grid">
    <div class="va-card">
        <div class="va-card-head">
            <div>
                <h3 id="va-trend-title">Daily Sales Trend (Last 7 Days)</h3>
                <p id="va-trend-subtitle">Gross sales (RM) vs net vendor earnings after 10% commission</p>
            </div>
            <span id="va-active-dish-tag" style="display:none; background:#f5eedc; color:#8c6a27; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:999px;"></span>
        </div>
        <div class="va-chart-wrap">
            <canvas id="va-trend-canvas"></canvas>
        </div>
    </div>

    <div class="va-card">
        <div class="va-card-head">
            <div>
                <h3>Menu Revenue Share</h3>
                <p id="va-share-subtitle">Top dishes contributing to sales</p>
            </div>
        </div>
        <div class="va-chart-wrap" style="height:215px;">
            <canvas id="va-share-canvas"></canvas>
        </div>
        <div class="va-insight-pill" id="va-insight-box">
            Loading business insights...
        </div>
    </div>
</div>

<!-- Peak Hours Heatmap -->
<div class="va-card" style="margin-bottom:22px;">
    <div class="va-card-head">
        <div>
            <h3>Peak Ordering Hours Heatmap</h3>
            <p>Discover which hours of the day bring the highest campus order volume so you can prep extra stock ahead of rush hour.</p>
        </div>
        <span id="va-peak-hour-badge" style="background:#f5eedc; color:#8c6a27; font-size:11.5px; font-weight:700; padding:5px 11px; border-radius:999px;">Peak hour: —</span>
    </div>
    <div id="va-peak-heatmap" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(54px, 1fr)); gap:8px;"></div>
</div>

<!-- Full Per-Menu Performance Table -->
<div class="va-card">
    <div class="va-card-head">
        <div>
            <h3>Every Menu Item · Daily, Weekly &amp; Monthly Sales</h3>
            <p>Click <strong>Inspect trend</strong> on any dish to view its individual sales chart above.</p>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="search" id="va-table-search" placeholder="Search dish..." oninput="renderAnalyticsTable()" style="height:36px; border:1px solid #d7ccb6; border-radius:8px; padding:0 12px; font-size:12.5px; outline:none; min-width:170px;">
            <select id="va-table-sort" class="va-select" style="height:36px; min-width:165px; font-size:12.5px;" onchange="renderAnalyticsTable()">
                <option value="monthly">Sort: Monthly sales</option>
                <option value="weekly">Sort: Weekly sales</option>
                <option value="daily">Sort: Daily sales</option>
                <option value="units">Sort: Most units sold</option>
                <option value="name">Sort: Dish name (A-Z)</option>
            </select>
        </div>
    </div>

    <div class="va-table-wrap">
        <table class="va-table">
            <thead>
                <tr>
                    <th>Menu Item</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Daily (Today)</th>
                    <th class="num">Weekly (7 Days)</th>
                    <th class="num">Monthly (30 Days)</th>
                    <th class="num">Net (After 10%)</th>
                    <th class="num">Share</th>
                    <th class="num">Chart</th>
                </tr>
            </thead>
            <tbody id="va-menu-tbody">
                <tr><td colspan="8" style="text-align:center; padding:28px; color:#686256;">Loading menu sales analytics...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script id="vendor-analytics-boot" type="application/json"><?= $analyticsBootJson ?></script>
<script>
(function () {
    const BOOT = JSON.parse(document.getElementById('vendor-analytics-boot').textContent || '{}');
    let currentSellerId = BOOT.sellerId || 1;
    let currentPeriod = 'daily';
    let currentMenuItemId = 0;
    let analyticsCache = null;
    let trendChart = null;
    let shareChart = null;

    function esc(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function fmtRm(v) {
        return 'RM ' + Number(v || 0).toFixed(2);
    }

    window.setAnalyticsPeriod = function (p) {
        currentPeriod = p;
        ['daily', 'weekly', 'monthly'].forEach(k => {
            const c = document.getElementById('card-period-' + k);
            const s = document.getElementById('seg-' + k);
            if (c) c.classList.toggle('active', k === p);
            if (s) s.classList.toggle('active', k === p);
        });
        loadVendorAnalytics();
    };

    window.setAnalyticsMenuFilter = function (menuId) {
        currentMenuItemId = parseInt(menuId, 10) || 0;
        const sel = document.getElementById('va-menu-filter');
        if (sel) sel.value = String(currentMenuItemId);
        const clr = document.getElementById('va-clear-dish-btn');
        if (clr) clr.style.display = currentMenuItemId > 0 ? 'inline-flex' : 'none';
        loadVendorAnalytics();
    };

    window.switchAnalyticsSeller = function (sellerId) {
        currentSellerId = parseInt(sellerId, 10) || 1;
        currentMenuItemId = 0;
        const stLink = document.getElementById('va-statement-link');
        if (stLink) stLink.href = 'vendor_statement.php?seller_id=' + currentSellerId;
        const sel = document.getElementById('va-menu-filter');
        if (sel) sel.value = '0';
        const clr = document.getElementById('va-clear-dish-btn');
        if (clr) clr.style.display = 'none';
        loadVendorAnalytics();
    };

    async function loadVendorAnalytics() {
        try {
            const qs = new URLSearchParams({
                seller_id: String(currentSellerId),
                period: currentPeriod,
                menu_item_id: String(currentMenuItemId),
                _: String(Date.now())
            });
            const res = await fetch('api_vendor_analytics.php?' + qs.toString());
            const data = await res.json();
            if (!data || !data.success) {
                const tb = document.getElementById('va-menu-tbody');
                if (tb) tb.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:24px; color:#b42318;">' + esc((data && data.error) || 'Failed to load analytics.') + '</td></tr>';
                return;
            }
            analyticsCache = data;
            renderDashboard(data);
        } catch (err) {
            const tb = document.getElementById('va-menu-tbody');
            if (tb) tb.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:24px; color:#b42318;">Network error loading analytics.</td></tr>';
        }
    }

    function renderDashboard(data) {
        // Update header stall info
        if (data.seller) {
            const sp = document.getElementById('va-stall-pill');
            const cp = document.getElementById('va-campus-pill');
            if (sp) sp.textContent = data.seller.stall_name;
            if (cp) cp.textContent = data.seller.campus_location || 'Main Campus';
        }

        // Populate dish filter dropdown
        const sel = document.getElementById('va-menu-filter');
        if (sel) {
            const prev = String(currentMenuItemId);
            sel.innerHTML = '<option value="0">All menu items (' + (data.menu_items || []).length + ')</option>' +
                (data.menu_items || []).map(m =>
                    '<option value="' + m.id + '">' + esc(m.name) + ' (' + fmtRm(m.price) + ')</option>'
                ).join('');
            sel.value = prev;
        }

        const sum = data.summaries || {};
        const d = sum.daily || {};
        const w = sum.weekly || {};
        const mo = sum.monthly || {};
        const win = sum.window || {};

        // 1. Period comparison cards
        document.getElementById('val-daily-rev').textContent = fmtRm(d.revenue);
        document.getElementById('pill-daily-orders').textContent = (d.orders || 0) + ' order' + ((d.orders || 0) === 1 ? '' : 's');
        document.getElementById('sub-daily-net').textContent = 'Net: ' + fmtRm(d.net);
        document.getElementById('sub-daily-units').textContent = (d.units || 0) + ' dishes sold';

        document.getElementById('val-weekly-rev').textContent = fmtRm(w.revenue);
        document.getElementById('pill-weekly-orders').textContent = (w.orders || 0) + ' order' + ((w.orders || 0) === 1 ? '' : 's');
        document.getElementById('sub-weekly-net').textContent = 'Net: ' + fmtRm(w.net);
        document.getElementById('sub-weekly-units').textContent = (w.units || 0) + ' dishes sold';

        document.getElementById('val-monthly-rev').textContent = fmtRm(mo.revenue);
        document.getElementById('pill-monthly-orders').textContent = (mo.orders || 0) + ' order' + ((mo.orders || 0) === 1 ? '' : 's');
        document.getElementById('sub-monthly-net').textContent = 'Net: ' + fmtRm(mo.net);
        document.getElementById('sub-monthly-units').textContent = (mo.units || 0) + ' dishes sold';

        // 2. Window mini-KPIs
        const winLabels = { daily: '7-Day Gross Sales', weekly: '8-Week Gross Sales', monthly: '6-Month Gross Sales' };
        document.getElementById('lbl-win-gross').textContent = winLabels[currentPeriod] || 'Period Gross Sales';
        document.getElementById('val-win-gross').textContent = fmtRm(win.revenue);
        document.getElementById('note-win-comm').textContent = '10% platform fee: -' + fmtRm(win.commission);
        document.getElementById('val-win-net').textContent = fmtRm(win.net);
        document.getElementById('note-win-aov').textContent = 'Avg order value: ' + fmtRm(win.avg_order_value);
        document.getElementById('val-win-units').textContent = (win.units || 0) + ' dishes';
        document.getElementById('note-win-split').textContent = 'Pickup: ' + (win.pickup_orders || 0) + ' · Delivery: ' + (win.delivery_orders || 0);

        if (win.top_dish) {
            document.getElementById('val-win-top').textContent = win.top_dish.name;
            document.getElementById('note-win-top').textContent = win.top_dish.qty + ' sold · ' + fmtRm(win.top_dish.revenue);
        } else {
            document.getElementById('val-win-top').textContent = '—';
            document.getElementById('note-win-top').textContent = 'No sales recorded yet in this period';
        }

        // 3. Trend title & active dish badge
        const titleMap = {
            daily: 'Daily Sales Trend (Last 7 Days)',
            weekly: 'Weekly Sales Trend (Last 8 Weeks)',
            monthly: 'Monthly Sales Trend (Last 6 Months)'
        };
        document.getElementById('va-trend-title').textContent = titleMap[currentPeriod] || 'Sales Trend';
        const activeDishTag = document.getElementById('va-active-dish-tag');
        if (currentMenuItemId > 0) {
            const match = (data.menu_items || []).find(m => Number(m.id) === currentMenuItemId);
            activeDishTag.style.display = 'inline-block';
            activeDishTag.textContent = 'Dish: ' + (match ? match.name : ('#' + currentMenuItemId));
        } else {
            activeDishTag.style.display = 'none';
        }

        renderCharts(data);
        renderPeakHoursHeatmap(data.peak_hours || []);
        renderInsight(data);
        window.renderAnalyticsTable();
    }

    function renderPeakHoursHeatmap(hours) {
        const box = document.getElementById('va-peak-heatmap');
        const badge = document.getElementById('va-peak-hour-badge');
        if (!box) return;
        const maxRev = Math.max(0.01, ...hours.map(h => Number(h.revenue || 0)));
        let peak = null;
        hours.forEach(h => {
            if (h.revenue > 0 && (!peak || h.revenue > peak.revenue)) peak = h;
        });
        if (badge) {
            badge.textContent = peak
                ? ('Peak hour: ' + peak.label + ' (' + peak.orders + ' ord · ' + fmtRm(peak.revenue) + ')')
                : 'Peak hour: No orders yet';
        }
        // Display active hours (any hour with sales + standard campus hours 7 AM–11 PM)
        const visible = hours.filter(h => (h.hour >= 7 && h.hour <= 23) || h.revenue > 0);
        box.innerHTML = visible.map(h => {
            const intensity = h.revenue > 0 ? Math.max(0.18, Number(h.revenue) / maxRev) : 0;
            const bg = intensity > 0
                ? ('rgba(30, 70, 44, ' + (0.14 + intensity * 0.86).toFixed(2) + ')')
                : '#f6f2e8';
            const fg = intensity >= 0.45 ? '#f4dfab' : '#1e462c';
            const subFg = intensity >= 0.45 ? 'rgba(251,248,240,0.82)' : '#7a7365';
            return '<div title="' + esc(h.label + ': ' + h.orders + ' orders, ' + h.units + ' dishes, ' + fmtRm(h.revenue)) + '" style="background:' + bg + '; border:1px solid #e4dccb; border-radius:10px; padding:9px 6px; text-align:center;">'
                + '<div style="font-size:10.5px; font-weight:700; color:' + fg + ';">' + esc(h.label) + '</div>'
                + '<div style="font-size:13px; font-weight:700; color:' + fg + '; margin-top:4px; font-variant-numeric:tabular-nums;">' + h.orders + '</div>'
                + '<div style="font-size:9.5px; color:' + subFg + '; margin-top:1px;">' + (h.revenue > 0 ? ('RM ' + Math.round(h.revenue)) : '—') + '</div>'
                + '</div>';
        }).join('');
    }

    function renderCharts(data) {
        if (typeof Chart === 'undefined') return;
        const series = data.series || [];
        const labels = series.map(s => s.label);
        const grossVals = series.map(s => s.gross);
        const netVals = series.map(s => s.net);
        const unitVals = series.map(s => s.units);

        // Trend chart (Bar + Line)
        const ctx1 = document.getElementById('va-trend-canvas');
        if (trendChart) trendChart.destroy();
        trendChart = new Chart(ctx1, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Gross Sales (RM)',
                        data: grossVals,
                        backgroundColor: 'rgba(30, 70, 44, 0.88)',
                        hoverBackgroundColor: '#2d6641',
                        borderRadius: 7,
                        maxBarThickness: 40,
                        order: 2
                    },
                    {
                        label: 'Net Earnings after 10% (RM)',
                        data: netVals,
                        type: 'line',
                        borderColor: '#c6a052',
                        backgroundColor: 'rgba(198, 160, 82, 0.16)',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#fffdf9',
                        pointBorderColor: '#c6a052',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        tension: 0.32,
                        order: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { family: 'DM Sans, sans-serif', size: 12, weight: '600' }, color: '#4f4a40', usePointStyle: true }
                    },
                    tooltip: {
                        backgroundColor: '#112a1a',
                        titleColor: '#f4dfab',
                        bodyColor: '#fbf8f0',
                        padding: 11,
                        cornerRadius: 9,
                        callbacks: {
                            afterBody: function (items) {
                                const idx = items[0] ? items[0].dataIndex : 0;
                                const s = series[idx];
                                return s ? ['Units sold: ' + s.units, 'Orders: ' + s.orders] : [];
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#686256', font: { family: 'DM Sans, sans-serif', size: 11.5 } } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#efe8da' },
                        ticks: {
                            color: '#686256',
                            font: { family: 'DM Sans, sans-serif', size: 11.5 },
                            callback: v => 'RM ' + v
                        }
                    }
                }
            }
        });

        // Revenue share Doughnut chart
        const ctx2 = document.getElementById('va-share-canvas');
        if (shareChart) shareChart.destroy();
        const menuItems = (data.menu_items || []).filter(m => m.period_revenue > 0);
        const top5 = menuItems.slice(0, 5);
        const othersRev = menuItems.slice(5).reduce((acc, m) => acc + m.period_revenue, 0);
        const shareLabels = top5.map(m => m.name);
        const shareVals = top5.map(m => m.period_revenue);
        if (othersRev > 0) {
            shareLabels.push('Other dishes');
            shareVals.push(Number(othersRev.toFixed(2)));
        }
        const palette = ['#1e462c', '#c6a052', '#2d6641', '#8c6a27', '#4c7c5c', '#d8c394'];

        shareChart = new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: shareLabels.length ? shareLabels : ['No sales yet'],
                datasets: [{
                    data: shareVals.length ? shareVals : [1],
                    backgroundColor: shareVals.length ? palette.slice(0, shareVals.length) : ['#ece5d6'],
                    borderColor: '#fffdf9',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { family: 'DM Sans, sans-serif', size: 11 }, color: '#4f4a40', boxWidth: 10, padding: 10 }
                    },
                    tooltip: {
                        backgroundColor: '#112a1a',
                        titleColor: '#f4dfab',
                        bodyColor: '#fbf8f0',
                        callbacks: {
                            label: ctx => shareVals.length ? (' ' + ctx.label + ': ' + fmtRm(ctx.parsed)) : ' No sales in this period'
                        }
                    }
                }
            }
        });
    }

    function renderInsight(data) {
        const box = document.getElementById('va-insight-box');
        if (!box) return;
        const win = (data.summaries && data.summaries.window) || {};
        const totalItems = (data.menu_items || []).length;
        const soldItems = (data.menu_items || []).filter(m => m.monthly_qty > 0).length;

        if (!win.top_dish) {
            box.innerHTML = '<strong>Business Tip:</strong> No orders recorded in this timeframe yet. Try adding a promo voucher in your Vendor Portal to boost initial campus orders.';
            return;
        }
        let html = '<strong>Best Seller:</strong> <strong>' + esc(win.top_dish.name) + '</strong> leads with ' + win.top_dish.qty + ' sold (' + fmtRm(win.top_dish.revenue) + '). ';
        if (win.slowest_dish && win.slowest_dish.name !== win.top_dish.name) {
            html += '<strong>Opportunity:</strong> <em>' + esc(win.slowest_dish.name) + '</em> has ' + win.slowest_dish.qty + ' sold — consider featuring it in a promo. ';
        }
        html += '(' + soldItems + '/' + totalItems + ' dishes sold this month.)';
        box.innerHTML = html;
    }

    window.renderAnalyticsTable = function () {
        const tbody = document.getElementById('va-menu-tbody');
        if (!tbody || !analyticsCache) return;

        const q = (document.getElementById('va-table-search').value || '').trim().toLowerCase();
        const sortBy = document.getElementById('va-table-sort').value || 'monthly';

        let rows = (analyticsCache.menu_items || []).filter(m => {
            if (!q) return true;
            return (m.name + ' ' + m.category).toLowerCase().includes(q);
        });

        rows.sort((a, b) => {
            if (sortBy === 'daily') return b.daily_revenue - a.daily_revenue || b.daily_qty - a.daily_qty;
            if (sortBy === 'weekly') return b.weekly_revenue - a.weekly_revenue || b.weekly_qty - a.weekly_qty;
            if (sortBy === 'units') return b.monthly_qty - a.monthly_qty || b.monthly_revenue - a.monthly_revenue;
            if (sortBy === 'name') return a.name.localeCompare(b.name);
            return b.monthly_revenue - a.monthly_revenue || b.monthly_qty - a.monthly_qty;
        });

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:28px; color:#686256;">No menu items match your search.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(m => {
            const isSel = Number(m.id) === currentMenuItemId;
            const imgHtml = m.image_url
                ? '<img src="' + esc(m.image_url) + '" alt="" class="va-dish-img">'
                : '<div class="va-dish-img" style="display:flex; align-items:center; justify-content:center; font-size:15px;">🍽</div>';
            const pct = Math.min(100, Math.max(0, Number(m.share_pct || 0)));

            return '<tr class="' + (isSel ? 'row-selected' : '') + '">'
                + '<td><div class="va-dish-cell">' + imgHtml + '<div><strong>' + esc(m.name) + '</strong><br><span class="va-cat-pill">' + esc(m.category) + '</span></div></div></td>'
                + '<td class="num">' + fmtRm(m.price) + '</td>'
                + '<td class="num"><strong>' + fmtRm(m.daily_revenue) + '</strong><br><small style="color:#7a7365;">' + m.daily_qty + ' sold</small></td>'
                + '<td class="num"><strong>' + fmtRm(m.weekly_revenue) + '</strong><br><small style="color:#7a7365;">' + m.weekly_qty + ' sold</small></td>'
                + '<td class="num"><strong>' + fmtRm(m.monthly_revenue) + '</strong><br><small style="color:#7a7365;">' + m.monthly_qty + ' sold</small></td>'
                + '<td class="num" style="color:#1e462c; font-weight:700;">' + fmtRm(m.net_revenue) + '</td>'
                + '<td class="num"><span class="va-share-bar"><span class="va-share-fill" style="width:' + pct + '%;"></span></span><small style="color:#686256; font-weight:600;">' + pct.toFixed(1) + '%</small></td>'
                + '<td class="num"><button type="button" class="va-inspect-btn ' + (isSel ? 'active' : '') + '" onclick="setAnalyticsMenuFilter(' + (isSel ? 0 : m.id) + ')">' + (isSel ? 'Viewing ✓' : 'Inspect trend') + '</button></td>'
                + '</tr>';
        }).join('');
    };

    window.exportAnalyticsCsv = function () {
        if (!analyticsCache || !analyticsCache.menu_items) return;
        const headers = ['Dish Name', 'Category', 'Unit Price (RM)', 'Daily Qty', 'Daily Sales (RM)', 'Weekly Qty', 'Weekly Sales (RM)', 'Monthly Qty', 'Monthly Sales (RM)', 'Selected Period Net After 10% (RM)', 'Share (%)'];
        const lines = [headers.join(',')];
        analyticsCache.menu_items.forEach(m => {
            lines.push([
                '"' + String(m.name || '').replace(/"/g, '""') + '"',
                '"' + String(m.category || '') + '"',
                Number(m.price || 0).toFixed(2),
                m.daily_qty,
                Number(m.daily_revenue || 0).toFixed(2),
                m.weekly_qty,
                Number(m.weekly_revenue || 0).toFixed(2),
                m.monthly_qty,
                Number(m.monthly_revenue || 0).toFixed(2),
                Number(m.net_revenue || 0).toFixed(2),
                Number(m.share_pct || 0).toFixed(1)
            ].join(','));
        });
        const blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        const safeStall = String((analyticsCache.seller && analyticsCache.seller.stall_name) || 'vendor').replace(/[^a-z0-9]+/gi, '_').toLowerCase();
        a.href = url;
        a.download = safeStall + '_sales_analytics_' + (analyticsCache.today_date || 'report') + '.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    };

    document.addEventListener('DOMContentLoaded', loadVendorAnalytics);
})();
</script>

<?php require_once 'footer.php'; ?>
