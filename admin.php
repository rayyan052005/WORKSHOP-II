<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_login(['admin', 'superadmin']);

$pageTitle = 'UniFood | Admin Dashboard';
$activePage = 'admin';
require_once 'header.php';
?>

<style>
    .admin-hero {
        background: radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
        border: 1px solid rgba(198, 160, 82, 0.36);
        border-radius: 16px;
        padding: 26px 30px;
        color: #fbf8f0;
        margin-bottom: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
        box-shadow: 0 16px 38px rgba(14, 33, 25, 0.14);
        position: relative;
    }
    .admin-pill {
        display: inline-block;
        background: rgba(198, 160, 82, 0.16);
        border: 1px solid rgba(198, 160, 82, 0.35);
        color: #e7cb88;
        padding: 3px 10px;
        border-radius: 5px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .admin-hero h1 {
        font-family: var(--font-sans);
        font-size: 26px;
        font-weight: 700;
        letter-spacing: -0.5px;
        margin-bottom: 4px;
        color: #fbf8f0;
        line-height: 1.15;
    }
    .admin-hero p {
        font-size: 13px;
        color: rgba(246, 241, 230, 0.76);
        max-width: 560px;
    }
    .admin-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .adm-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        transition: background-color 0.14s ease, border-color 0.14s ease, filter 0.14s ease;
    }
    .adm-btn-lime { background: linear-gradient(135deg, #c9a456 0%, #b58d3d 100%); color: #112a1a; font-weight: 700; }
    .adm-btn-lime:hover { filter: brightness(1.06); }
    .adm-btn-glass { background: rgba(255, 253, 249, 0.08); color: #f6efe0; border-color: rgba(198, 160, 82, 0.3); }
    .adm-btn-glass:hover { background: rgba(255, 253, 249, 0.15); border-color: rgba(198, 160, 82, 0.55); }
    .adm-btn-dark { background: #1e462c; color: #f4dfab; border-color: rgba(198, 160, 82, 0.35); }
    .adm-btn-outline { background: #fffdf9; color: #181b18; border-color: #e4dccb; }
    .adm-btn-outline:hover { background: #f5eedc; border-color: #d4bc88; }
    .adm-btn-danger { background: #fdf3f0; color: #b42318; border-color: #edc8c0; }
    .adm-btn-sm { padding: 5px 10px; font-size: 11.5px; border-radius: 7px; }

    /* KPI Grid */
    .admin-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 12px;
        margin-bottom: 22px;
    }
    .admin-kpi-card {
        background: var(--surface);
        border: 1px solid var(--border-color);
        border-radius: 13px;
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 4px 16px rgba(18, 43, 32, 0.035);
        transition: border-color 0.16s ease;
    }
    .admin-kpi-card:hover { border-color: #cbb075; }
    .kpi-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
    .kpi-icon { font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: #7a7365; }
    .kpi-tag { font-size: 10px; font-weight: 600; padding: 2px 7px; border-radius: 5px; background: var(--gold-soft); color: var(--gold-text); }
    .kpi-val { font-family: var(--font-sans); font-size: 22px; font-weight: 700; color: var(--forest); letter-spacing: -0.4px; line-height: 1.15; }
    .kpi-lbl { font-size: 11.5px; color: var(--text-muted); font-weight: 500; }

    /* Tabs */
    .admin-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e4dccb;
    }
    .admin-tab-btn {
        background: var(--surface);
        border: 1px solid #e4dccb;
        color: #5b554a;
        padding: 8px 13px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background-color 0.14s, border-color 0.14s, color 0.14s;
    }
    .admin-tab-btn:hover { background: var(--gold-soft); border-color: #d6bf8d; color: var(--forest); }
    .admin-tab-btn.active { background: #1e462c; color: #f4dfab; border-color: #c6a052; font-weight: 600; }
    .tab-pill-cnt {
        background: #f2ece0;
        color: #5b554a;
        padding: 1px 6px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 600;
    }
    .admin-tab-btn.active .tab-pill-cnt { background: rgba(198, 160, 82, 0.24); color: #f4dfab; }

    /* Panels & Tables */
    .admin-panel { display: none; }
    .admin-panel.active { display: block; }
    .admin-card {
        background: var(--surface);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 20px 22px;
        margin-bottom: 18px;
        box-shadow: 0 4px 16px rgba(18, 43, 32, 0.03);
    }
    .admin-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .admin-search {
        height: 36px;
        border: 1px solid #dfd6c3;
        border-radius: 8px;
        padding: 0 12px;
        font-size: 13px;
        min-width: 220px;
        background: #ffffff;
        outline: none;
    }
    .admin-search:focus { border-color: #c6a052; }
    .admin-select {
        height: 34px;
        border: 1px solid #dfd6c3;
        border-radius: 7px;
        padding: 0 8px;
        font-size: 12px;
        font-weight: 600;
        background: #ffffff;
        color: #181b18;
        cursor: pointer;
    }
    .admin-table-wrap { overflow-x: auto; }
    .admin-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .admin-table th {
        text-align: left;
        padding: 10px 10px;
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #7a7365;
        background: #f8f4eb;
        border-bottom: 1px solid #e4dccb;
        white-space: nowrap;
    }
    .admin-table td {
        padding: 11px 10px;
        border-bottom: 1px solid #f0eadc;
        vertical-align: middle;
    }
    .admin-table tr:hover td { background: #fbf8f1; }

    .badge-chip {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }
    .chip-green { background: #eaf3ea; color: #1d572a; }
    .chip-amber { background: #f7eed9; color: #8c6a27; }
    .chip-red { background: #fdf2f0; color: #b42318; }
    .chip-blue { background: #edf2f8; color: #1f528c; }
    .chip-purple { background: #f3eff9; color: #5b2d8a; }
    .chip-dark { background: #1e462c; color: #f4dfab; }

    .adm-field { margin-bottom: 12px; }
    .adm-field label { display: block; font-size: 12px; font-weight: 600; color: #2b302c; margin-bottom: 5px; }
    .adm-field input, .adm-field select, .adm-field textarea {
        width: 100%;
        border: 1px solid #dfd6c3;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: 13px;
        background: #ffffff;
        outline: none;
    }
    .adm-field input:focus, .adm-field select:focus, .adm-field textarea:focus { border-color: #c6a052; }

    @media (max-width: 1200px) {
        .admin-kpi-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 720px) {
        .admin-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
</style>

<!-- ADMIN HEADER -->
<div class="admin-hero">
    <div>
        <div class="admin-pill">System Administration</div>
        <h1>Admin Dashboard</h1>
        <p>Manage users, vendor stalls, riders, menus, orders, E-Wallet balances, chats, and synced databases.</p>
    </div>
    <div class="admin-hero-actions">
        <button type="button" class="adm-btn adm-btn-lime" onclick="openCreateAccountModal()">+ Create account</button>
        <button type="button" class="adm-btn adm-btn-glass" onclick="openDishModal(null)">+ Add dish</button>
        <button type="button" class="adm-btn adm-btn-glass" onclick="loadAdminDashboard(true)">Refresh</button>
    </div>
</div>

<!-- LIVE KPI METRICS -->
<div class="admin-kpi-grid">
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">Volume</span><span class="kpi-tag" id="kpi-commission">10% Comm: RM 0.00</span></div>
        <div class="kpi-val" id="kpi-revenue">RM 0.00</div>
        <div class="kpi-lbl">Total order volume</div>
    </div>
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">Orders</span><span class="kpi-tag" id="kpi-active-orders">0 Active</span></div>
        <div class="kpi-val" id="kpi-orders">0</div>
        <div class="kpi-lbl">Total orders</div>
    </div>
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">Customers</span><span class="kpi-tag">Accounts</span></div>
        <div class="kpi-val" id="kpi-users">0</div>
        <div class="kpi-lbl">Customers &amp; admins</div>
    </div>
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">Vendors</span><span class="kpi-tag" id="kpi-dishes">0 Dishes</span></div>
        <div class="kpi-val" id="kpi-sellers">0</div>
        <div class="kpi-lbl">Vendor stalls</div>
    </div>
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">Riders</span><span class="kpi-tag">Runners</span></div>
        <div class="kpi-val" id="kpi-riders">0</div>
        <div class="kpi-lbl">Campus riders</div>
    </div>
    <div class="admin-kpi-card">
        <div class="kpi-top"><span class="kpi-icon">E-Wallets</span><span class="kpi-tag">Float</span></div>
        <div class="kpi-val" id="kpi-wallets">RM 0.00</div>
        <div class="kpi-lbl">Total wallet balance</div>
    </div>
</div>

<!-- NAVIGATION TABS -->
<div class="admin-tabs">
    <button type="button" class="admin-tab-btn active" onclick="switchAdminTab('orders', this)">Orders <span class="tab-pill-cnt" id="cnt-orders">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('menus', this)">Menus <span class="tab-pill-cnt" id="cnt-menus">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('users', this)">Users &amp; Admins <span class="tab-pill-cnt" id="cnt-users">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('sellers', this)">Vendors <span class="tab-pill-cnt" id="cnt-sellers">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('riders', this)">Riders <span class="tab-pill-cnt" id="cnt-riders">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('wallets', this)">E-Wallets <span class="tab-pill-cnt" id="cnt-wallets">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('chats', this)">Order Chats <span class="tab-pill-cnt" id="cnt-chats">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('promos', this)">Promos <span class="tab-pill-cnt" id="cnt-promos">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('reviews', this)">Reviews <span class="tab-pill-cnt" id="cnt-reviews">0</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('sync', this); loadDistributedNodes();">Multi-DB Sync <span class="tab-pill-cnt" id="cnt-nodes">5</span></button>
    <button type="button" class="admin-tab-btn" onclick="switchAdminTab('system', this)">Email &amp; System</button>
</div>

<!-- TAB 1: ALL ORDERS -->
<section class="admin-panel active" id="panel-orders">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <input type="text" id="search-orders" class="admin-search" placeholder="Search order code, customer, stall..." oninput="renderOrdersTable()">
                <select id="filter-order-status" class="admin-select" onchange="renderOrdersTable()">
                    <option value="all">All Statuses</option>
                    <option value="preparing">Preparing</option>
                    <option value="ready">Ready</option>
                    <option value="delivering">Delivering</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="clearAllOrdersAdmin()">🗑️ Purge All Orders</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order Code</th>
                        <th>Customer & Items</th>
                        <th>Stall & Mode</th>
                        <th>Total</th>
                        <th>Status Override</th>
                        <th>Assign Rider</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-orders"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 2: ALL MENUS & DISHES -->
<section class="admin-panel" id="panel-menus">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <input type="text" id="search-menus" class="admin-search" placeholder="Search dish title or category..." oninput="renderMenusTable()">
                <select id="filter-menu-stall" class="admin-select" onchange="renderMenusTable()">
                    <option value="all">All Stalls</option>
                </select>
            </div>
            <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openDishModal(null)">+ Add Dish to Any Stall</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Dish</th>
                        <th>Stall</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-menus"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 3: USERS & ADMINS -->
<section class="admin-panel" id="panel-users">
    <div class="admin-card">
        <div class="admin-toolbar">
            <input type="text" id="search-users" class="admin-search" placeholder="Search name, email, role..." oninput="renderUsersTable()">
            <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openCreateAccountModal('student')">+ Create User / Admin</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email / Username</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-users"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 4: VENDORS & STALLS -->
<section class="admin-panel" id="panel-sellers">
    <div class="admin-card">
        <div class="admin-toolbar">
            <h3 style="font-size:15px; font-weight:800;">All Campus Vendor Stalls</h3>
            <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openCreateAccountModal('seller')">+ Add New Vendor Stall</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Stall Name</th>
                        <th>Owner & Email</th>
                        <th>Location & Hours</th>
                        <th>Dishes / Orders</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-sellers"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 5: RIDERS -->
<section class="admin-panel" id="panel-riders">
    <div class="admin-card">
        <div class="admin-toolbar">
            <h3 style="font-size:15px; font-weight:800;">All Campus Runners / Riders</h3>
            <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openCreateAccountModal('rider')">+ Add New Rider</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Rider Name</th>
                        <th>Email & Phone</th>
                        <th>Vehicle & Zone</th>
                        <th>Delivered / Earnings</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-riders"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 6: E-WALLETS & LEDGER -->
<section class="admin-panel" id="panel-wallets">
    <!-- Stripe Malaysia Payment Gateway Setup (FPX / Card / GrabPay) -->
    <div class="admin-card" style="margin-bottom:16px; border:1px solid #d5e2d2; background:#fbfdf9;">
        <div class="admin-toolbar" style="margin-bottom:10px;">
            <div>
                <h3 style="font-size:15px; font-weight:800; margin:0; color:#1e462c;">Stripe Malaysia Gateway (FPX Online Banking · Card · GrabPay)</h3>
                <div style="font-size:12px; color:#5a655c; margin-top:2px;">Paste your Stripe Secret Key once to activate real/test Malaysian online banking immediately (no server restart needed).</div>
            </div>
            <span id="admin-stripe-status-badge" style="font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:999px; background:#f5f1e8; color:#686256; border:1px solid #dfd7c5;">Checking...</span>
        </div>
        <form onsubmit="saveAdminStripeKeys(event)" style="display:grid; grid-template-columns:1.4fr 1.1fr auto; gap:10px; align-items:end;">
            <div>
                <label style="display:block; font-size:11.5px; font-weight:700; color:#2b362d; margin-bottom:4px;">Stripe Secret Key (`sk_test_...` or `sk_live_...`)</label>
                <input type="password" id="admin-stripe-sk" placeholder="sk_test_51... or sk_live_51..." required style="width:100%; height:36px; border:1px solid #d5d3cb; border-radius:8px; padding:0 10px; font-size:12.5px; background:#ffffff;">
            </div>
            <div>
                <label style="display:block; font-size:11.5px; font-weight:700; color:#2b362d; margin-bottom:4px;">Webhook Signing Secret (`whsec_...`, optional)</label>
                <input type="password" id="admin-stripe-wh" placeholder="whsec_..." style="width:100%; height:36px; border:1px solid #d5d3cb; border-radius:8px; padding:0 10px; font-size:12.5px; background:#ffffff;">
            </div>
            <button type="submit" id="admin-stripe-save-btn" class="adm-btn adm-btn-primary" style="height:36px; white-space:nowrap;">Save &amp; Verify</button>
        </form>
        <div id="admin-stripe-msg" style="margin-top:8px; font-size:12px; color:#5a655c;"></div>
    </div>

    <!-- Vendor Bank Withdrawal Requests -->
    <div class="admin-card">
        <div class="admin-toolbar">
            <h3 style="font-size:15px; font-weight:800; margin:0;">Vendor Bank Withdrawal / Payout Requests</h3>
            <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="loadAdminPayouts()">Refresh</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vendor Stall</th>
                        <th>Bank Details</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-admin-payouts">
                    <tr><td colspan="6" style="text-align:center; padding:18px; color:#6b776d;">Loading payout requests...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-toolbar">
            <input type="text" id="search-wallets" class="admin-search" placeholder="Search wallet owner, key, role..." oninput="renderWalletsTable()">
            <span style="font-size:12px; color:#5a6b5e; font-weight:700;">Instant Credit, Deduct, or Balance Override for Every Account</span>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Wallet Key</th>
                        <th>Owner Name</th>
                        <th>Role</th>
                        <th>Balance</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody-wallets"></tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <h3 style="font-size:15px; font-weight:800; margin-bottom:12px;">Recent System-Wide E-Wallet Transactions</h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Wallet</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Description</th>
                        <th>Order</th>
                    </tr>
                </thead>
                <tbody id="tbody-transactions"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 7: ORDER CHATS -->
<section class="admin-panel" id="panel-chats">
    <div class="admin-card">
        <div class="admin-toolbar">
            <h3 style="font-size:15px; font-weight:800;">Live Rider ↔ Customer Chat Monitor & Admin Reply</h3>
            <form onsubmit="handleAdminSendChat(event)" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <input type="text" id="admin-chat-order-code" placeholder="Order code (e.g. UF-1234)" required style="height:36px; border:1.5px solid #d5dfd2; border-radius:9px; padding:0 10px; font-size:12.5px; width:165px;">
                <input type="text" id="admin-chat-text" placeholder="Type official Admin message..." required style="height:36px; border:1.5px solid #d5dfd2; border-radius:9px; padding:0 10px; font-size:12.5px; width:260px;">
                <button type="submit" class="adm-btn adm-btn-dark adm-btn-sm">👑 Send as Admin</button>
            </form>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Order Code</th>
                        <th>Sender</th>
                        <th>Role</th>
                        <th>Message</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="tbody-chats"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 8: PROMOS & PROMO ITEMS -->
<section class="admin-panel" id="panel-promos">
    <div class="admin-card">
        <h3 style="font-size:15px; font-weight:800; margin-bottom:10px;">🏷️ Create Campus Promo & Attach Promo Items (Any Stall)</h3>
        <form id="admin-promo-form" onsubmit="handleAdminCreatePromo(event)">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; align-items:end; margin-bottom:12px;">
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Promo Code</label>
                    <input type="text" id="ap-code" maxlength="20" required placeholder="e.g. CAMPUS5" style="text-transform:uppercase; font-weight:800;">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Stall</label>
                    <select id="ap-seller-id" required onchange="renderAdminPromoDishCheckboxes()"></select>
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Promo Name</label>
                    <input type="text" id="ap-name" required placeholder="e.g. Weekend Special RM5 Off">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Discount (RM)</label>
                    <input type="number" id="ap-discount" step="0.50" min="0.50" max="999.99" required value="2.00">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Start Date</label>
                    <input type="date" id="ap-start" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>End Date</label>
                    <input type="date" id="ap-end" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                </div>
            </div>
            <div style="background:#f6f9f4; border:1px solid #dce5d8; border-radius:12px; padding:12px; margin-bottom:12px;">
                <div style="font-size:12px; font-weight:800; color:#1e462c; margin-bottom:6px;">🍲 Select Dishes for This Promo (Promo Items):</div>
                <div id="ap-dish-checkboxes" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
            </div>
            <button type="submit" class="adm-btn adm-btn-dark" style="margin-bottom:16px;">+ Publish Promo & Promo Items</button>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Code & Stall</th>
                        <th>Promo Name & Dates</th>
                        <th>Discount</th>
                        <th>Attached Promo Items (Add / Remove)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="tbody-promos"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 9: USER REVIEWS (SELLERS & RIDERS) -->
<section class="admin-panel" id="panel-reviews">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <h3 style="font-size:15px; font-weight:700; margin:0;">Customer Reviews (Dishes &amp; Riders)</h3>
                <select id="filter-review-type" class="admin-select" onchange="loadAdminReviews()">
                    <option value="all">All Reviews</option>
                    <option value="menu">Dish / Menu Reviews</option>
                    <option value="rider">Rider / Runner Reviews</option>
                </select>
            </div>
            <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openReviewModal('menu', 0, '', '')">+ Add Review</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Reviewer</th>
                        <th>Target</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Order / Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="tbody-reviews"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 10: DISTRIBUTED MULTI-DB SYNC MONITOR -->
<section class="admin-panel" id="panel-sync">
    <div class="admin-card">
        <div class="admin-toolbar">
            <div>
                <h3 style="font-size:16px; font-weight:800; margin:0 0 3px;">Distributed Multi-DBMS Integration Hub (5 Heterogeneous Nodes)</h3>
                <p style="font-size:12.5px; color:#5a6b5e; margin:0;">Bi-directional sync, row-count drift detection, and transactional outbox queueing across PostgreSQL, MariaDB, MySQL 8, and MS SQL Server.</p>
            </div>
            <div style="display:flex; gap:7px; flex-wrap:wrap;">
                <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="loadDistributedNodes()">Test Connections</button>
                <button type="button" class="adm-btn adm-btn-dark adm-btn-sm" id="btn-sync-all-nodes" onclick="syncAllDistributedNodesUI()">Push All →</button>
                <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" id="btn-pull-all-nodes" onclick="pullAllDistributedNodesUI()">← Pull All</button>
                <button type="button" class="adm-btn adm-btn-lime adm-btn-sm" id="btn-flush-outbox" onclick="flushOutboxUI()">Retry Outbox (<span id="sync-outbox-badge">0</span>)</button>
            </div>
        </div>

        <!-- Visual Distributed Topology Diagram -->
        <div id="sync-topology-strip" style="background:radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%); border:1px solid rgba(198,160,82,0.42); border-radius:14px; padding:16px 20px; margin-bottom:16px; color:#fbf8f0;">
            <div style="font-size:10.5px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#e7cb88; margin-bottom:10px;">Live Federated Topology · Master Hub ↔ Team DBMS Nodes</div>
            <div id="sync-topology-nodes" style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                <span style="font-size:12.5px; color:rgba(251,248,240,0.8);">Click "Test Connections" to render live distributed topology...</span>
            </div>
        </div>

        <div id="sync-report-banner" style="display:none; background:#eaf6e7; border:1.5px solid #b6d9b0; color:#1b5e28; padding:10px 14px; border-radius:12px; font-size:12.5px; font-weight:700; margin-bottom:14px;"></div>
        <div id="sync-nodes-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(310px, 1fr)); gap:14px;">
            <div style="color:#6b776d; padding:20px;">Click "Test Connections" to inspect all 5 database nodes...</div>
        </div>
    </div>

    <!-- Partner REST Integration API Explorer -->
    <div class="admin-card">
        <div class="admin-toolbar">
            <div>
                <h3 style="font-size:15px; font-weight:800; margin:0 0 2px;">Partner REST Integration API (JSON Feed)</h3>
                <p style="font-size:12px; color:#5a6b5e; margin:0;">External apps or your team's Laravel/mobile services can consume live campus data with header <code>X-UniFood-Key: unifood-utem-2026</code>.</p>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <a href="api_integration.php?resource=health" target="_blank" rel="noopener" class="adm-btn adm-btn-outline adm-btn-sm">/health</a>
                <a href="api_integration.php?resource=stalls" target="_blank" rel="noopener" class="adm-btn adm-btn-outline adm-btn-sm">/stalls</a>
                <a href="api_integration.php?resource=catalog" target="_blank" rel="noopener" class="adm-btn adm-btn-outline adm-btn-sm">/catalog</a>
                <a href="api_integration.php?resource=promos" target="_blank" rel="noopener" class="adm-btn adm-btn-outline adm-btn-sm">/promos</a>
                <a href="api_integration.php?resource=summary" target="_blank" rel="noopener" class="adm-btn adm-btn-dark adm-btn-sm">/summary</a>
            </div>
        </div>
    </div>

    <!-- Outbox Queue & Replication Audit Log -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(380px, 1fr)); gap:16px;">
        <div class="admin-card" style="margin-bottom:0;">
            <h3 style="font-size:15px; font-weight:800; margin-bottom:10px;">Transactional Sync Outbox (Offline Auto-Queue)</h3>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Node</th>
                            <th>Event</th>
                            <th>Status</th>
                            <th>Attempts</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-sync-outbox">
                        <tr><td colspan="4" style="text-align:center; padding:16px; color:#6b776d;">No queued events.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card" style="margin-bottom:0;">
            <h3 style="font-size:15px; font-weight:800; margin-bottom:10px;">Live Replication Audit Log</h3>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Node &amp; Dir</th>
                            <th>Status</th>
                            <th>Summary / Error</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-sync-logs">
                        <tr><td colspan="4" style="text-align:center; padding:16px; color:#6b776d;">No replication events logged yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- MODAL: EDIT REMOTE DB NODE CREDENTIALS -->
<div class="modal-backdrop" id="modal-edit-node" onclick="if(event.target===this) closeModal('modal-edit-node')">
    <div class="modal-card" style="width:min(440px, 100%);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 id="en-title">⚙️ Edit Remote DB Connection</h3>
            <button type="button" class="close-drawer-btn" onclick="closeModal('modal-edit-node')">✕</button>
        </div>
        <form onsubmit="submitEditNode(event)">
            <input type="hidden" id="en-key">
            <div style="display:grid; grid-template-columns:2fr 1fr; gap:10px;">
                <div class="adm-field"><label>Host / ZeroTier IP</label><input type="text" id="en-host" required></div>
                <div class="adm-field"><label>Port</label><input type="number" id="en-port" required></div>
            </div>
            <div class="adm-field"><label>Database Name</label><input type="text" id="en-dbname" required></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="adm-field"><label>Username</label><input type="text" id="en-user" required></div>
                <div class="adm-field"><label>Password (leave blank for empty)</label><input type="password" id="en-pass" placeholder="Enter password"></div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px;">
                <button type="button" class="adm-btn adm-btn-outline" onclick="closeModal('modal-edit-node')">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-dark">Save & Re-Test Connection ✓</button>
            </div>
        </form>
    </div>
</div>

<!-- TAB 11: EMAIL VERIFICATIONS & SYSTEM -->
<section class="admin-panel" id="panel-system">
    <div class="admin-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
            <div>
                <h3 style="font-size:15px; font-weight:800;">Email Verification & SMTP Engine</h3>
                <p id="smtp-status-text" style="font-size:12.5px; color:#5a6b5e; margin-top:4px;">Checking Gmail SMTP configuration...</p>
            </div>
            <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="clearVerificationsAdmin()">Clear OTP Logs</button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Recipient Email</th>
                        <th>6-Digit OTP</th>
                        <th>Status</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody id="tbody-verifications"></tbody>
            </table>
        </div>
    </div>
</section>

<!-- MODAL: CREATE ANY ACCOUNT -->
<div class="modal-backdrop" id="modal-create-account" onclick="if(event.target===this) closeModal('modal-create-account')">
    <div class="modal-card" style="width:min(520px, 100%); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3>👑 Create New System Account</h3>
            <button type="button" class="close-drawer-btn" onclick="closeModal('modal-create-account')">✕</button>
        </div>
        <form id="form-create-account" onsubmit="submitCreateAccount(event)">
            <div class="adm-field">
                <label>Account Role</label>
                <select id="ca-role" onchange="toggleCreateAccountFields()">
                    <option value="student">🎓 Customer / Student (RM 50 starter wallet)</option>
                    <option value="seller">🏪 Vendor / Stall Owner (Creates new stall + wallet)</option>
                    <option value="rider">🛵 Campus Rider / Runner (Creates runner + wallet)</option>
                    <option value="admin">👑 Super Admin (Unrestricted full access)</option>
                </select>
            </div>
            <div class="adm-field">
                <label>Full Name</label>
                <input type="text" id="ca-name" required placeholder="e.g. Nurul Aina">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="adm-field">
                    <label>Email Address</label>
                    <input type="email" id="ca-email" required placeholder="user@utem.edu.my">
                </div>
                <div class="adm-field">
                    <label>Phone Number</label>
                    <input type="text" id="ca-phone" value="012-3456789" required>
                </div>
            </div>
            <div id="ca-vendor-box" style="display:none; background:#f4f8f1; border:1px solid #d5e2d0; border-radius:12px; padding:12px; margin-bottom:12px;">
                <div class="adm-field">
                    <label>Stall / Cafe Name</label>
                    <input type="text" id="ca-stall-name" placeholder="e.g. Warung Bonda">
                </div>
                <div class="adm-field" style="margin-bottom:0;">
                    <label>Campus Location</label>
                    <input type="text" id="ca-campus" value="Main Campus">
                </div>
            </div>
            <div id="ca-rider-box" style="display:none; background:#f4f8f1; border:1px solid #d5e2d0; border-radius:12px; padding:12px; margin-bottom:12px;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="adm-field" style="margin-bottom:0;">
                        <label>Vehicle Type</label>
                        <input type="text" id="ca-vtype" value="Motorcycle (Honda EX5)">
                    </div>
                    <div class="adm-field" style="margin-bottom:0;">
                        <label>Plate Number</label>
                        <input type="text" id="ca-vplate" placeholder="MCL 8821">
                    </div>
                </div>
            </div>
            <div class="adm-field">
                <label>Password (min 6 characters)</label>
                <input type="password" id="ca-password" required minlength="6" placeholder="At least 6 characters">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="adm-btn adm-btn-outline" onclick="closeModal('modal-create-account')">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-dark">Create Account ✓</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT USER / STALL / RIDER -->
<div class="modal-backdrop" id="modal-edit-entity" onclick="if(event.target===this) closeModal('modal-edit-entity')">
    <div class="modal-card" style="width:min(500px, 100%); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 id="ee-title">✏️ Edit Account</h3>
            <button type="button" class="close-drawer-btn" onclick="closeModal('modal-edit-entity')">✕</button>
        </div>
        <form id="form-edit-entity" onsubmit="submitEditEntity(event)">
            <input type="hidden" id="ee-type">
            <input type="hidden" id="ee-id">
            <div id="ee-fields"></div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="adm-btn adm-btn-outline" onclick="closeModal('modal-edit-entity')">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-dark">Save Changes ✓</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: ADD / EDIT DISH -->
<div class="modal-backdrop" id="modal-admin-dish" onclick="if(event.target===this) closeModal('modal-admin-dish')">
    <div class="modal-card" style="width:min(540px, 100%); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 id="ad-modal-title">🍲 Add / Edit Campus Dish</h3>
            <button type="button" class="close-drawer-btn" onclick="closeModal('modal-admin-dish')">✕</button>
        </div>
        <form id="form-admin-dish" onsubmit="submitAdminDish(event)">
            <input type="hidden" id="ad-id" value="0">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="adm-field">
                    <label>Assign to Stall</label>
                    <select id="ad-seller-id" required></select>
                </div>
                <div class="adm-field">
                    <label>Category</label>
                    <select id="ad-category">
                        <option value="local">🍲 Local Favorites</option>
                        <option value="western">🍔 Western</option>
                        <option value="healthy">🥗 Healthy</option>
                        <option value="drinks">🥤 Drinks</option>
                        <option value="snacks">🥪 Snacks</option>
                    </select>
                </div>
            </div>
            <div class="adm-field">
                <label>Dish Title</label>
                <input type="text" id="ad-title" required placeholder="e.g. Nasi Goreng Kampung Special">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                <div class="adm-field">
                    <label>Price (RM)</label>
                    <input type="number" step="0.10" min="0.50" id="ad-price" required value="7.50">
                </div>
                <div class="adm-field">
                    <label>Stock Qty</label>
                    <input type="number" min="0" id="ad-stock" required value="50">
                </div>
                <div class="adm-field">
                    <label>Prep Mins</label>
                    <input type="number" min="1" id="ad-prep" value="10">
                </div>
            </div>
            <div class="adm-field">
                <label>Badge Tag</label>
                <input type="text" id="ad-badge" value="CAMPUS SPECIAL">
            </div>
            <div class="adm-field">
                <label>Description</label>
                <textarea id="ad-desc" rows="2" placeholder="Freshly cooked campus dish..."></textarea>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="adm-field">
                    <label>Upload Dish Photo</label>
                    <input type="file" id="ad-photo" accept="image/*">
                </div>
                <div class="adm-field">
                    <label>Or Image URL</label>
                    <input type="text" id="ad-image-url" placeholder="https://... or uploads/...">
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="adm-btn adm-btn-outline" onclick="closeModal('modal-admin-dish')">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-dark">Save Dish ✓</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: ADJUST E-WALLET -->
<div class="modal-backdrop" id="modal-wallet-adjust" onclick="if(event.target===this) closeModal('modal-wallet-adjust')">
    <div class="modal-card" style="width:min(440px, 100%);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3>💳 Admin E-Wallet Control</h3>
            <button type="button" class="close-drawer-btn" onclick="closeModal('modal-wallet-adjust')">✕</button>
        </div>
        <p id="wa-owner-info" style="font-size:12.5px; color:#4f6153; margin-bottom:12px;"></p>
        <form onsubmit="submitWalletAdjust(event)">
            <input type="hidden" id="wa-key">
            <div class="adm-field">
                <label>Action Mode</label>
                <select id="wa-mode">
                    <option value="credit">➕ Credit / Add Funds (+RM)</option>
                    <option value="deduct">➖ Deduct Funds (-RM)</option>
                    <option value="set">🎯 Set Exact Balance (= RM)</option>
                </select>
            </div>
            <div class="adm-field">
                <label>Amount (RM)</label>
                <input type="number" step="0.01" min="0" id="wa-amount" required value="50.00">
            </div>
            <div class="adm-field">
                <label>Audit Note / Reason</label>
                <input type="text" id="wa-note" value="Super Admin E-Wallet Adjustment" required>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="adm-btn adm-btn-outline" onclick="closeModal('modal-wallet-adjust')">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-dark">Apply Balance Update ✓</button>
            </div>
        </form>
    </div>
</div>

<script>
let ADMIN_DATA = {
    stats: {},
    smtp_info: {},
    users: [],
    sellers: [],
    riders: [],
    menu_items: [],
    orders: [],
    wallets: [],
    transactions: [],
    messages: [],
    verifications: []
};

function escHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function notifyAdmin(msg) {
    if (typeof showToast === 'function') {
        showToast(msg);
    } else {
        alert(msg);
    }
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

function switchAdminTab(tab, btn) {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.admin-panel').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    const panel = document.getElementById('panel-' + tab);
    if (panel) panel.classList.add('active');
}

async function apiAdminPost(formData) {
    const res = await fetch('api_admin.php', { method: 'POST', body: formData });
    return await res.json();
}

async function loadAdminDashboard(showNotice = false) {
    try {
        const res = await fetch('api_admin.php?action=dashboard&_=' + Date.now());
        const data = await res.json();
        if (!data.success) {
            notifyAdmin('Error: ' + (data.error || 'Could not load admin dashboard'));
            return;
        }
        ADMIN_DATA = data;
        renderKpis();
        populateStallDropdowns();
        renderOrdersTable();
        renderMenusTable();
        renderUsersTable();
        renderSellersTable();
        renderRidersTable();
        renderWalletsTable();
        renderTransactionsTable();
        renderChatsTable();
        renderAdminPromoDishCheckboxes();
        loadAdminPromos();
        loadAdminReviews();
        renderSystemTab();
        if (showNotice) notifyAdmin('👑 Admin dashboard synced with live database');
    } catch (e) {
        notifyAdmin('Network error loading admin data');
    }
}

function renderKpis() {
    const s = ADMIN_DATA.stats || {};
    document.getElementById('kpi-revenue').textContent = 'RM ' + Number(s.total_revenue || 0).toFixed(2);
    const commEl = document.getElementById('kpi-commission');
    if (commEl) commEl.textContent = '10% Comm: RM ' + Number(s.total_commission || 0).toFixed(2);
    document.getElementById('kpi-orders').textContent = s.total_orders || 0;
    document.getElementById('kpi-active-orders').textContent = (s.active_orders || 0) + ' Active';
    document.getElementById('kpi-users').textContent = s.total_users || 0;
    document.getElementById('kpi-sellers').textContent = s.total_sellers || 0;
    document.getElementById('kpi-dishes').textContent = (s.total_dishes || 0) + ' Dishes';
    document.getElementById('kpi-riders').textContent = s.total_riders || 0;
    document.getElementById('kpi-wallets').textContent = 'RM ' + Number(s.total_wallet_float || 0).toFixed(2);

    document.getElementById('cnt-orders').textContent = ADMIN_DATA.orders.length;
    document.getElementById('cnt-menus').textContent = ADMIN_DATA.menu_items.length;
    document.getElementById('cnt-users').textContent = ADMIN_DATA.users.length;
    document.getElementById('cnt-sellers').textContent = ADMIN_DATA.sellers.length;
    document.getElementById('cnt-riders').textContent = ADMIN_DATA.riders.length;
    document.getElementById('cnt-wallets').textContent = ADMIN_DATA.wallets.length;
    document.getElementById('cnt-chats').textContent = ADMIN_DATA.messages.length;
}

function populateStallDropdowns() {
    const filterSel = document.getElementById('filter-menu-stall');
    const dishSel = document.getElementById('ad-seller-id');
    const promoSel = document.getElementById('ap-seller-id');
    const prevFilter = filterSel.value;
    const prevPromo = promoSel ? promoSel.value : '';
    filterSel.innerHTML = '<option value="all">All Stalls</option>';
    dishSel.innerHTML = '';
    if (promoSel) promoSel.innerHTML = '';
    ADMIN_DATA.sellers.forEach(s => {
        filterSel.innerHTML += '<option value="' + s.id + '">' + escHtml(s.stall_name) + '</option>';
        dishSel.innerHTML += '<option value="' + s.id + '">' + escHtml(s.stall_name) + ' (' + escHtml(s.campus_location || 'Main Campus') + ')</option>';
        if (promoSel) promoSel.innerHTML += '<option value="' + s.id + '">' + escHtml(s.stall_name) + '</option>';
    });
    if (prevFilter) filterSel.value = prevFilter;
    if (promoSel && prevPromo) promoSel.value = prevPromo;
}

function renderOrdersTable() {
    const q = (document.getElementById('search-orders').value || '').toLowerCase();
    const stFilter = document.getElementById('filter-order-status').value;
    const tbody = document.getElementById('tbody-orders');

    const rows = ADMIN_DATA.orders.filter(o => {
        if (stFilter !== 'all' && String(o.status).toLowerCase() !== stFilter) return false;
        const hay = (o.order_code + ' ' + o.customer_name + ' ' + o.stall_name + ' ' + o.items_summary).toLowerCase();
        return hay.includes(q);
    });

    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:26px; color:#6b776d;">No orders match your filter.</td></tr>';
        return;
    }

    const statuses = ['preparing', 'ready', 'delivering', 'completed', 'cancelled'];
    tbody.innerHTML = rows.map(o => {
        const statusOpts = statuses.map(st =>
            '<option value="' + st + '"' + (String(o.status).toLowerCase() === st ? ' selected' : '') + '>' + st.toUpperCase() + '</option>'
        ).join('');
        const riderOpts = '<option value="">-- Unassigned --</option>' + ADMIN_DATA.riders.map(r =>
            '<option value="' + r.id + '"' + (Number(o.rider_id) === Number(r.id) ? ' selected' : '') + '>' + escHtml(r.rider_name) + '</option>'
        ).join('');
        const modeChip = o.order_type === 'delivery'
            ? '<span class="badge-chip chip-amber">🛵 Delivery · ' + escHtml(o.delivery_spot || 'Campus') + '</span>'
            : '<span class="badge-chip chip-green">🏃 Self Pickup</span>';

        const commVal = Number(o.platform_commission || 0);
        const commLine = commVal > 0
            ? '<br><small style="color:#8c6a27; font-weight:600;">10% Comm: RM ' + commVal.toFixed(2) + '</small>'
            : '';

        return '<tr>'
            + '<td><strong>' + escHtml(o.order_code) + '</strong><br><small style="color:#6c7b6f;">' + escHtml(o.created_fmt || '') + '</small></td>'
            + '<td><strong>' + escHtml(o.customer_name) + '</strong><br><small style="color:#58685c;">' + escHtml(o.items_summary) + '</small></td>'
            + '<td><strong>' + escHtml(o.stall_name) + '</strong><br>' + modeChip + '</td>'
            + '<td><strong>RM ' + Number(o.total_amount || 0).toFixed(2) + '</strong><br><small style="color:#6c7b6f;">' + escHtml(o.payment_method || 'E-Wallet') + '</small>' + commLine + '</td>'
            + '<td><select class="admin-select" onchange="updateOrderAdmin(' + o.id + ', this.value, null)">' + statusOpts + '</select></td>'
            + '<td><select class="admin-select" onchange="updateOrderAdmin(' + o.id + ', null, this.value)">' + riderOpts + '</select></td>'
            + '<td style="white-space:nowrap;">'
            + '  <a class="adm-btn adm-btn-outline adm-btn-sm" href="receipt.php?code=' + encodeURIComponent(o.order_code) + '" target="_blank" rel="noopener">🧾 Receipt</a> '
            + '  <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="jumpToOrderChat(\'' + escHtml(o.order_code) + '\')">💬 Chat</button> '
            + '  <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteOrderAdmin(' + o.id + ')">🗑️</button>'
            + '</td>'
            + '</tr>';
    }).join('');
}

async function updateOrderAdmin(id, status, riderId) {
    const fd = new FormData();
    fd.append('action', 'update_order');
    fd.append('id', id);
    if (status !== null) fd.append('status', status);
    if (riderId !== null) fd.append('rider_id', riderId);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '✓ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

async function deleteOrderAdmin(id) {
    if (!confirm('Delete this order permanently from the database?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_order');
    fd.append('id', id);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

async function clearAllOrdersAdmin() {
    if (!confirm('WARNING: Permanently delete ALL orders and order chat messages in the system?')) return;
    const fd = new FormData();
    fd.append('action', 'clear_all_orders');
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

function renderMenusTable() {
    const q = (document.getElementById('search-menus').value || '').toLowerCase();
    const stallId = document.getElementById('filter-menu-stall').value;
    const tbody = document.getElementById('tbody-menus');

    const rows = ADMIN_DATA.menu_items.filter(m => {
        if (stallId !== 'all' && String(m.seller_id) !== stallId) return false;
        return (m.title + ' ' + m.category + ' ' + m.stall_name).toLowerCase().includes(q);
    });

    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:26px; color:#6b776d;">No dishes found.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(m => {
        const avail = Boolean(m.is_available);
        const imgHtml = m.image_url
            ? '<img src="' + escHtml(m.image_url) + '" alt="" style="width:40px; height:40px; object-fit:cover; border-radius:8px; border:1px solid #dce4d8;">'
            : '<div style="width:40px; height:40px; border-radius:8px; background:#edf3e8; display:flex; align-items:center; justify-content:center;">🍲</div>';
        return '<tr>'
            + '<td><div style="display:flex; align-items:center; gap:10px;">' + imgHtml + '<div><strong>' + escHtml(m.title) + '</strong><br><small style="color:#6b776d;">' + escHtml(m.badge || '') + '</small></div></div></td>'
            + '<td><strong>' + escHtml(m.stall_name) + '</strong></td>'
            + '<td><span class="badge-chip chip-blue">' + escHtml(m.category) + '</span></td>'
            + '<td><strong>RM ' + Number(m.price || 0).toFixed(2) + '</strong></td>'
            + '<td>' + escHtml(m.stock_quantity) + ' pcs</td>'
            + '<td><button type="button" class="badge-chip ' + (avail ? 'chip-green' : 'chip-red') + '" style="border:none; cursor:pointer;" onclick="toggleDishAdmin(' + m.id + ', ' + (!avail) + ')">' + (avail ? '● In Stock' : '● Sold Out') + '</button></td>'
            + '<td style="white-space:nowrap;">'
            + '  <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="openDishModal(' + m.id + ')">✏️ Edit</button> '
            + '  <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteDishAdmin(' + m.id + ')">🗑️</button>'
            + '</td>'
            + '</tr>';
    }).join('');
}

function openDishModal(dishId) {
    document.getElementById('ad-photo').value = '';
    if (!dishId) {
        document.getElementById('ad-modal-title').textContent = '🍲 Add New Dish to Any Stall';
        document.getElementById('ad-id').value = '0';
        document.getElementById('ad-title').value = '';
        document.getElementById('ad-price').value = '7.50';
        document.getElementById('ad-stock').value = '50';
        document.getElementById('ad-prep').value = '10';
        document.getElementById('ad-badge').value = 'CAMPUS SPECIAL';
        document.getElementById('ad-desc').value = '';
        document.getElementById('ad-image-url').value = '';
    } else {
        const m = ADMIN_DATA.menu_items.find(x => Number(x.id) === Number(dishId));
        if (!m) return;
        document.getElementById('ad-modal-title').textContent = '✏️ Edit Dish #' + m.id;
        document.getElementById('ad-id').value = m.id;
        document.getElementById('ad-seller-id').value = m.seller_id;
        document.getElementById('ad-category').value = m.category || 'local';
        document.getElementById('ad-title').value = m.title || '';
        document.getElementById('ad-price').value = Number(m.price || 0).toFixed(2);
        document.getElementById('ad-stock').value = m.stock_quantity || 0;
        document.getElementById('ad-prep').value = m.prep_mins || 10;
        document.getElementById('ad-badge').value = m.badge || '';
        document.getElementById('ad-desc').value = m.description || '';
        document.getElementById('ad-image-url').value = m.image_url || '';
    }
    openModal('modal-admin-dish');
}

async function submitAdminDish(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_dish');
    fd.append('id', document.getElementById('ad-id').value);
    fd.append('seller_id', document.getElementById('ad-seller-id').value);
    fd.append('category', document.getElementById('ad-category').value);
    fd.append('title', document.getElementById('ad-title').value);
    fd.append('price', document.getElementById('ad-price').value);
    fd.append('stock_quantity', document.getElementById('ad-stock').value);
    fd.append('prep_mins', document.getElementById('ad-prep').value);
    fd.append('badge', document.getElementById('ad-badge').value);
    fd.append('description', document.getElementById('ad-desc').value);
    fd.append('image_url', document.getElementById('ad-image-url').value);
    const fileInput = document.getElementById('ad-photo');
    if (fileInput.files && fileInput.files[0]) {
        fd.append('photo', fileInput.files[0]);
    }
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '✓ ' + res.message : 'Error: ' + res.error);
    if (res.success) {
        closeModal('modal-admin-dish');
        loadAdminDashboard(false);
    }
}

async function toggleDishAdmin(id, avail) {
    const fd = new FormData();
    fd.append('action', 'toggle_dish');
    fd.append('id', id);
    fd.append('is_available', avail ? 'true' : 'false');
    const res = await apiAdminPost(fd);
    if (res.success) loadAdminDashboard(false);
}

async function deleteDishAdmin(id) {
    if (!confirm('Delete this dish permanently from the campus menu?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_dish');
    fd.append('id', id);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

function renderUsersTable() {
    const q = (document.getElementById('search-users').value || '').toLowerCase();
    const tbody = document.getElementById('tbody-users');
    const rows = ADMIN_DATA.users.filter(u =>
        (u.full_name + ' ' + u.email + ' ' + u.username + ' ' + u.role).toLowerCase().includes(q)
    );
    tbody.innerHTML = rows.map(u => {
        const isAdm = String(u.role).toLowerCase() === 'admin';
        const chip = isAdm ? '<span class="badge-chip chip-dark">👑 ADMIN</span>' : '<span class="badge-chip chip-green">' + escHtml(u.role || 'Student') + '</span>';
        return '<tr>'
            + '<td>#' + u.id + '</td>'
            + '<td><strong>' + escHtml(u.full_name) + '</strong></td>'
            + '<td>' + escHtml(u.email) + '<br><small style="color:#6c7b6f;">@' + escHtml(u.username) + '</small></td>'
            + '<td>' + escHtml(u.phone || '-') + '</td>'
            + '<td>' + chip + '</td>'
            + '<td><small>' + escHtml(u.created_fmt || '-') + '</small></td>'
            + '<td style="white-space:nowrap;">'
            + '  <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="openEditUser(' + u.id + ')">✏️ Edit</button> '
            + '  <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteUserAdmin(' + u.id + ')">🗑️</button>'
            + '</td>'
            + '</tr>';
    }).join('');
}

function renderSellersTable() {
    const tbody = document.getElementById('tbody-sellers');
    tbody.innerHTML = ADMIN_DATA.sellers.map(s => {
        const open = Boolean(s.is_open);
        return '<tr>'
            + '<td><strong>🏪 ' + escHtml(s.stall_name) + '</strong><br><small style="color:#6c7b6f;">Seller #' + s.id + '</small></td>'
            + '<td>' + escHtml(s.owner_name) + '<br><small style="color:#6c7b6f;">' + escHtml(s.email) + '</small></td>'
            + '<td>' + escHtml(s.campus_location || 'Main Campus') + '<br><small style="color:#6c7b6f;">' + escHtml(s.operating_hours || '') + '</small></td>'
            + '<td><strong>' + s.dish_count + '</strong> dishes · <strong>' + s.order_count + '</strong> orders</td>'
            + '<td><button type="button" class="badge-chip ' + (open ? 'chip-green' : 'chip-red') + '" style="border:none; cursor:pointer;" onclick="toggleStallAdmin(' + s.id + ', ' + (!open) + ')">' + (open ? '● OPEN' : '● CLOSED') + '</button></td>'
            + '<td style="white-space:nowrap;">'
            + '  <a href="vendor.php?seller_id=' + s.id + '" class="adm-btn adm-btn-dark adm-btn-sm">Manage ↗</a> '
            + '  <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="openEditStall(' + s.id + ')">✏️</button> '
            + '  <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteStallAdmin(' + s.id + ')">🗑️</button>'
            + '</td>'
            + '</tr>';
    }).join('');
}

function renderRidersTable() {
    const tbody = document.getElementById('tbody-riders');
    tbody.innerHTML = ADMIN_DATA.riders.map(r => {
        const online = Boolean(r.is_online);
        return '<tr>'
            + '<td><strong>🛵 ' + escHtml(r.rider_name) + '</strong><br><small style="color:#6c7b6f;">Rider #' + r.id + ' · ⭐ ' + Number(r.rating || 5).toFixed(1) + '</small></td>'
            + '<td>' + escHtml(r.email) + '<br><small style="color:#6c7b6f;">' + escHtml(r.phone || '-') + '</small></td>'
            + '<td>' + escHtml(r.vehicle_type || 'Motorcycle') + ' · <strong>' + escHtml(r.vehicle_plate || '') + '</strong><br><small style="color:#6c7b6f;">' + escHtml(r.current_zone || 'Main Campus') + '</small></td>'
            + '<td><strong>' + r.total_delivered + '</strong> trips · <strong>RM ' + Number(r.earnings_today || 0).toFixed(2) + '</strong></td>'
            + '<td><button type="button" class="badge-chip ' + (online ? 'chip-green' : 'chip-red') + '" style="border:none; cursor:pointer;" onclick="toggleRiderAdmin(' + r.id + ', ' + (!online) + ')">' + (online ? '● ONLINE' : '● OFFLINE') + '</button></td>'
            + '<td style="white-space:nowrap;">'
            + '  <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="openEditRider(' + r.id + ')">✏️ Edit</button> '
            + '  <button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteRiderAdmin(' + r.id + ')">🗑️</button>'
            + '</td>'
            + '</tr>';
    }).join('');
}

function renderWalletsTable() {
    const q = (document.getElementById('search-wallets').value || '').toLowerCase();
    const tbody = document.getElementById('tbody-wallets');
    const rows = ADMIN_DATA.wallets.filter(w =>
        (w.wallet_key + ' ' + w.owner_name + ' ' + w.role_type).toLowerCase().includes(q)
    );
    tbody.innerHTML = rows.map(w => {
        const roleCls = w.role_type === 'admin' ? 'chip-dark' : (w.role_type === 'seller' ? 'chip-purple' : (w.role_type === 'rider' ? 'chip-amber' : 'chip-green'));
        return '<tr>'
            + '<td><code>' + escHtml(w.wallet_key) + '</code></td>'
            + '<td><strong>' + escHtml(w.owner_name) + '</strong></td>'
            + '<td><span class="badge-chip ' + roleCls + '">' + escHtml(w.role_type).toUpperCase() + '</span></td>'
            + '<td><strong style="font-size:14px; color:#185c29;">RM ' + Number(w.balance || 0).toFixed(2) + '</strong></td>'
            + '<td><small>' + escHtml(w.updated_fmt || '-') + '</small></td>'
            + '<td><button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="openWalletAdjust(\'' + escHtml(w.wallet_key) + '\', \'' + escHtml(w.owner_name) + '\', ' + Number(w.balance || 0) + ')">💳 Adjust Balance</button></td>'
            + '</tr>';
    }).join('');
}

function renderTransactionsTable() {
    loadAdminPayouts();
    const tbody = document.getElementById('tbody-transactions');
    if (!ADMIN_DATA.transactions.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px; color:#6b776d;">No wallet transactions yet.</td></tr>';
        return;
    }
    tbody.innerHTML = ADMIN_DATA.transactions.map(t => {
        const amt = Number(t.amount || 0);
        const color = amt >= 0 ? '#196127' : '#b42318';
        return '<tr>'
            + '<td><small>' + escHtml(t.created_fmt || '') + '</small></td>'
            + '<td><code>' + escHtml(t.wallet_key) + '</code></td>'
            + '<td><span class="badge-chip chip-blue">' + escHtml(t.tx_type) + '</span></td>'
            + '<td style="font-weight:800; color:' + color + ';">' + (amt >= 0 ? '+' : '') + 'RM ' + amt.toFixed(2) + '</td>'
            + '<td>' + escHtml(t.description) + '</td>'
            + '<td><small>' + escHtml(t.order_code || '-') + '</small></td>'
            + '</tr>';
    }).join('');
}

async function loadAdminPayouts() {
    const tbody = document.getElementById('tbody-admin-payouts');
    if (!tbody) return;
    try {
        const res = await fetch('api_vendor_ops.php?action=list_payouts&_=' + Date.now());
        const data = await res.json();
        const rows = (data && data.payouts) ? data.payouts : [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:18px; color:#6b776d;">No vendor bank withdrawal requests yet.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(p => {
            const st = String(p.status || 'pending').toLowerCase();
            const chip = st === 'paid'
                ? '<span class="badge-chip chip-green">PAID</span>'
                : (st === 'rejected' ? '<span class="badge-chip chip-red">REJECTED</span>' : '<span class="badge-chip chip-amber">PENDING</span>');
            const actions = st === 'pending'
                ? '<button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="processAdminPayout(' + p.id + ', \'paid\')">✓ Mark Paid</button> '
                  + '<button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="processAdminPayout(' + p.id + ', \'rejected\')">✕ Reject &amp; Refund</button>'
                : '<small style="color:#6c7b6f;">' + escHtml(p.processed_fmt || 'Processed') + '</small>';
            return '<tr>'
                + '<td><strong>#PAYOUT-' + p.id + '</strong><br><small style="color:#6c7b6f;">' + escHtml(p.created_fmt || '') + '</small></td>'
                + '<td><strong>' + escHtml(p.stall_name) + '</strong></td>'
                + '<td><strong>' + escHtml(p.bank_name) + '</strong> · ' + escHtml(p.account_number) + '<br><small style="color:#58685c;">' + escHtml(p.account_holder) + '</small></td>'
                + '<td><strong style="color:#1e462c; font-size:14px;">RM ' + Number(p.amount || 0).toFixed(2) + '</strong></td>'
                + '<td>' + chip + '</td>'
                + '<td style="white-space:nowrap;">' + actions + '</td>'
                + '</tr>';
        }).join('');
    } catch (e) {}
}

async function processAdminPayout(id, decision) {
    const note = decision === 'rejected' ? (prompt('Reason for rejecting withdrawal #' + id + ' (funds will be refunded to vendor wallet):', 'Invalid bank account details') || '') : 'Bank transfer completed';
    const fd = new FormData();
    fd.append('action', 'process_payout');
    fd.append('id', String(id));
    fd.append('decision', decision);
    fd.append('admin_note', note);
    const res = await fetch('api_vendor_ops.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data && data.success ? '✓ ' + data.message : 'Error: ' + ((data && data.error) || 'Failed'));
    loadAdminDashboard(false);
    loadAdminPayouts();
}

function renderChatsTable() {
    const tbody = document.getElementById('tbody-chats');
    if (!ADMIN_DATA.messages.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:24px; color:#6b776d;">No order chat messages yet.</td></tr>';
        return;
    }
    tbody.innerHTML = ADMIN_DATA.messages.map(m => {
        const rCls = m.sender_role === 'admin' ? 'chip-dark' : (m.sender_role === 'rider' ? 'chip-amber' : 'chip-green');
        return '<tr>'
            + '<td><small>' + escHtml(m.created_fmt || '') + '</small></td>'
            + '<td><strong>' + escHtml(m.order_code) + '</strong></td>'
            + '<td>' + escHtml(m.sender_name) + '</td>'
            + '<td><span class="badge-chip ' + rCls + '">' + escHtml(m.sender_role).toUpperCase() + '</span></td>'
            + '<td>' + escHtml(m.message) + '</td>'
            + '<td><button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteChatAdmin(' + m.id + ')">🗑️</button></td>'
            + '</tr>';
    }).join('');
}

function renderSystemTab() {
    const info = ADMIN_DATA.smtp_info || {};
    document.getElementById('smtp-status-text').innerHTML = info.configured
        ? '✅ Real Gmail SMTP Active via <strong>' + escHtml(info.host) + '</strong> · Sender: <strong>' + escHtml(info.sender) + '</strong>'
        : '⚠️ External SMTP not configured. Sender set to <strong>' + escHtml(info.sender || 'rayyan.anuar@gmail.com') + '</strong>.';

    const tbody = document.getElementById('tbody-verifications');
    if (!ADMIN_DATA.verifications.length) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:20px; color:#6b776d;">No email verification records.</td></tr>';
        return;
    }
    tbody.innerHTML = ADMIN_DATA.verifications.map(v => {
        const ok = Boolean(v.verified);
        return '<tr>'
            + '<td>#' + v.id + '</td>'
            + '<td><strong>' + escHtml(v.email) + '</strong></td>'
            + '<td><code style="font-weight:800; letter-spacing:2px;">' + escHtml(v.otp_code) + '</code></td>'
            + '<td><span class="badge-chip ' + (ok ? 'chip-green' : 'chip-amber') + '">' + (ok ? '✓ Verified' : '⏳ Pending') + '</span></td>'
            + '<td><small>' + escHtml(v.created_fmt || '') + '</small></td>'
            + '</tr>';
    }).join('');
}

function openCreateAccountModal(defaultRole) {
    document.getElementById('form-create-account').reset();
    if (defaultRole) document.getElementById('ca-role').value = defaultRole;
    toggleCreateAccountFields();
    openModal('modal-create-account');
}

function toggleCreateAccountFields() {
    const r = document.getElementById('ca-role').value;
    document.getElementById('ca-vendor-box').style.display = r === 'seller' ? 'block' : 'none';
    document.getElementById('ca-rider-box').style.display = r === 'rider' ? 'block' : 'none';
}

async function submitCreateAccount(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'create_account');
    fd.append('account_type', document.getElementById('ca-role').value);
    fd.append('full_name', document.getElementById('ca-name').value);
    fd.append('email', document.getElementById('ca-email').value);
    fd.append('phone', document.getElementById('ca-phone').value);
    fd.append('password', document.getElementById('ca-password').value);
    fd.append('stall_name', document.getElementById('ca-stall-name').value);
    fd.append('campus_location', document.getElementById('ca-campus').value);
    fd.append('vehicle_type', document.getElementById('ca-vtype').value);
    fd.append('vehicle_plate', document.getElementById('ca-vplate').value);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '✓ ' + res.message : 'Error: ' + res.error);
    if (res.success) {
        closeModal('modal-create-account');
        loadAdminDashboard(false);
    }
}

function openEditUser(id) {
    const u = ADMIN_DATA.users.find(x => Number(x.id) === Number(id));
    if (!u) return;
    document.getElementById('ee-title').textContent = '✏️ Edit User #' + u.id;
    document.getElementById('ee-type').value = 'user';
    document.getElementById('ee-id').value = u.id;
    document.getElementById('ee-fields').innerHTML =
        '<div class="adm-field"><label>Full Name</label><input type="text" name="full_name" required value="' + escHtml(u.full_name) + '"></div>'
        + '<div class="adm-field"><label>Email</label><input type="email" name="email" required value="' + escHtml(u.email) + '"></div>'
        + '<div class="adm-field"><label>Phone</label><input type="text" name="phone" value="' + escHtml(u.phone || '') + '"></div>'
        + '<div class="adm-field"><label>Role</label><select name="role">'
        + '<option value="Student"' + (String(u.role).toLowerCase() !== 'admin' ? ' selected' : '') + '>Student / Customer</option>'
        + '<option value="admin"' + (String(u.role).toLowerCase() === 'admin' ? ' selected' : '') + '>👑 Super Admin</option>'
        + '</select></div>'
        + '<div class="adm-field"><label>Reset Password (leave blank to keep current)</label><input type="password" name="password" placeholder="Optional new password (min 6 chars)"></div>';
    openModal('modal-edit-entity');
}

function openEditStall(id) {
    const s = ADMIN_DATA.sellers.find(x => Number(x.id) === Number(id));
    if (!s) return;
    document.getElementById('ee-title').textContent = '🏪 Edit Vendor Stall #' + s.id;
    document.getElementById('ee-type').value = 'stall';
    document.getElementById('ee-id').value = s.id;
    document.getElementById('ee-fields').innerHTML =
        '<div class="adm-field"><label>Stall / Cafe Name</label><input type="text" name="stall_name" required value="' + escHtml(s.stall_name) + '"></div>'
        + '<div class="adm-field"><label>Owner Name</label><input type="text" name="owner_name" required value="' + escHtml(s.owner_name) + '"></div>'
        + '<div class="adm-field"><label>Email</label><input type="email" name="email" required value="' + escHtml(s.email) + '"></div>'
        + '<div class="adm-field"><label>Phone</label><input type="text" name="phone" value="' + escHtml(s.phone || '') + '"></div>'
        + '<div class="adm-field"><label>Campus Location</label><input type="text" name="campus_location" value="' + escHtml(s.campus_location || 'Main Campus') + '"></div>'
        + '<div class="adm-field"><label>Operating Hours</label><input type="text" name="operating_hours" value="' + escHtml(s.operating_hours || '8:00 AM - 6:00 PM') + '"></div>'
        + '<div class="adm-field"><label>Reset Password (optional)</label><input type="password" name="password" placeholder="Leave blank to keep current"></div>';
    openModal('modal-edit-entity');
}

function openEditRider(id) {
    const r = ADMIN_DATA.riders.find(x => Number(x.id) === Number(id));
    if (!r) return;
    document.getElementById('ee-title').textContent = '🛵 Edit Rider #' + r.id;
    document.getElementById('ee-type').value = 'rider';
    document.getElementById('ee-id').value = r.id;
    document.getElementById('ee-fields').innerHTML =
        '<div class="adm-field"><label>Rider Name</label><input type="text" name="rider_name" required value="' + escHtml(r.rider_name) + '"></div>'
        + '<div class="adm-field"><label>Email</label><input type="email" name="email" required value="' + escHtml(r.email) + '"></div>'
        + '<div class="adm-field"><label>Phone</label><input type="text" name="phone" value="' + escHtml(r.phone || '') + '"></div>'
        + '<div class="adm-field"><label>Vehicle Type</label><input type="text" name="vehicle_type" value="' + escHtml(r.vehicle_type || 'Motorcycle') + '"></div>'
        + '<div class="adm-field"><label>Plate Number</label><input type="text" name="vehicle_plate" value="' + escHtml(r.vehicle_plate || '') + '"></div>'
        + '<div class="adm-field"><label>Active Zone</label><input type="text" name="current_zone" value="' + escHtml(r.current_zone || 'Main Campus') + '"></div>'
        + '<div class="adm-field"><label>Reset Password (optional)</label><input type="password" name="password" placeholder="Leave blank to keep current"></div>';
    openModal('modal-edit-entity');
}

async function submitEditEntity(e) {
    e.preventDefault();
    const type = document.getElementById('ee-type').value;
    const fd = new FormData(document.getElementById('form-edit-entity'));
    fd.append('id', document.getElementById('ee-id').value);
    fd.append('action', type === 'user' ? 'edit_user' : (type === 'stall' ? 'edit_stall' : 'edit_rider'));
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '✓ ' + res.message : 'Error: ' + res.error);
    if (res.success) {
        closeModal('modal-edit-entity');
        loadAdminDashboard(false);
    }
}

async function deleteUserAdmin(id) {
    if (!confirm('Delete this user account permanently?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_user');
    fd.append('id', id);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

async function toggleStallAdmin(id, isOpen) {
    const fd = new FormData();
    fd.append('action', 'toggle_stall');
    fd.append('id', id);
    fd.append('is_open', isOpen ? 'true' : 'false');
    await apiAdminPost(fd);
    loadAdminDashboard(false);
}

async function deleteStallAdmin(id) {
    if (!confirm('Delete this vendor stall and all of its dishes?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_stall');
    fd.append('id', id);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

async function toggleRiderAdmin(id, isOnline) {
    const fd = new FormData();
    fd.append('action', 'toggle_rider');
    fd.append('id', id);
    fd.append('is_online', isOnline ? 'true' : 'false');
    await apiAdminPost(fd);
    loadAdminDashboard(false);
}

async function deleteRiderAdmin(id) {
    if (!confirm('Delete this rider account permanently?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_rider');
    fd.append('id', id);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '🗑️ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

function openWalletAdjust(key, owner, curBal) {
    document.getElementById('wa-key').value = key;
    document.getElementById('wa-owner-info').innerHTML = 'Wallet: <strong>' + escHtml(owner) + '</strong> (<code>' + escHtml(key) + '</code>) · Current Balance: <strong>RM ' + Number(curBal).toFixed(2) + '</strong>';
    document.getElementById('wa-amount').value = '50.00';
    openModal('modal-wallet-adjust');
}

async function submitWalletAdjust(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'adjust_wallet');
    fd.append('wallet_key', document.getElementById('wa-key').value);
    fd.append('mode', document.getElementById('wa-mode').value);
    fd.append('amount', document.getElementById('wa-amount').value);
    fd.append('note', document.getElementById('wa-note').value);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '💳 ' + res.message : 'Error: ' + res.error);
    if (res.success) {
        closeModal('modal-wallet-adjust');
        loadAdminDashboard(false);
        if (typeof fetchWalletBalance === 'function') fetchWalletBalance();
    }
}

function jumpToOrderChat(orderCode) {
    const chatTabBtn = document.querySelectorAll('.admin-tab-btn')[6];
    switchAdminTab('chats', chatTabBtn);
    document.getElementById('admin-chat-order-code').value = orderCode;
    document.getElementById('admin-chat-text').focus();
}

async function handleAdminSendChat(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'send_chat');
    fd.append('order_code', document.getElementById('admin-chat-order-code').value);
    fd.append('message', document.getElementById('admin-chat-text').value);
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '💬 ' + res.message : 'Error: ' + res.error);
    if (res.success) {
        document.getElementById('admin-chat-text').value = '';
        loadAdminDashboard(false);
    }
}

async function deleteChatAdmin(id) {
    if (!confirm('Delete this chat message?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_chat');
    fd.append('id', id);
    await apiAdminPost(fd);
    loadAdminDashboard(false);
}

function renderAdminPromoDishCheckboxes() {
    const wrap = document.getElementById('ap-dish-checkboxes');
    const sel = document.getElementById('ap-seller-id');
    if (!wrap || !sel) return;
    const sid = Number(sel.value || 1);
    const dishes = ADMIN_DATA.menu_items.filter(m => Number(m.seller_id) === sid);
    if (!dishes.length) {
        wrap.innerHTML = '<span style="font-size:12px; color:#6b776d;">No dishes found for this stall.</span>';
        return;
    }
    wrap.innerHTML = dishes.map(m =>
        '<label style="display:inline-flex; align-items:center; gap:5px; background:#ffffff; border:1px solid #cdd8c9; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; cursor:pointer;">'
        + '<input type="checkbox" class="ap-dish-chk" value="' + m.id + '"> '
        + '<span>' + escHtml(m.title) + ' (RM ' + Number(m.price).toFixed(2) + ')</span></label>'
    ).join('');
}

async function loadAdminPromos() {
    const tbody = document.getElementById('tbody-promos');
    const cnt = document.getElementById('cnt-promos');
    if (!tbody) return;
    try {
        const res = await fetch('api_promo.php?action=list&_=' + Date.now());
        const data = await res.json();
        const list = (data && data.promos) ? data.promos : [];
        if (cnt) cnt.textContent = list.length;
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:22px; color:#6b776d;">No promos created yet.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(p => {
            const attached = Array.isArray(p.items) ? p.items : [];
            const attachedIds = attached.map(x => Number(x.menu_item_id));
            const stallDishes = ADMIN_DATA.menu_items.filter(m => Number(m.seller_id) === Number(p.seller_id) && !attachedIds.includes(Number(m.id)));
            const pills = attached.length
                ? attached.map(it => '<span class="badge-chip chip-green" style="margin:2px;">🍲 ' + escHtml(it.title) + ' <button type="button" onclick="removeAdminPromoItem(\'' + escHtml(p.promo_id) + '\', ' + it.menu_item_id + ')" style="background:none; border:none; color:#b42318; font-weight:800; cursor:pointer; padding:0 2px;">✕</button></span>').join('')
                : '<small style="color:#6c7b6f;">All stall dishes</small>';
            const addCtrl = stallDishes.length
                ? '<div style="display:flex; gap:5px; margin-top:6px;"><select id="ap-add-' + escHtml(p.promo_id) + '" class="admin-select" style="height:28px; font-size:11px;">'
                  + stallDishes.map(d => '<option value="' + d.id + '">' + escHtml(d.title) + '</option>').join('')
                  + '</select><button type="button" class="adm-btn adm-btn-dark adm-btn-sm" style="padding:3px 8px;" onclick="addAdminPromoItem(\'' + escHtml(p.promo_id) + '\')">+ Add</button></div>'
                : '';
            const act = Boolean(p.is_active);
            return '<tr>'
                + '<td><span class="badge-chip chip-dark">🏷️ ' + escHtml(p.promo_id) + '</span><br><small style="color:#58685c; font-weight:700;">' + escHtml(p.stall_name) + '</small></td>'
                + '<td><strong>' + escHtml(p.promo_name) + '</strong><br><small style="color:#6c7b6f;">' + escHtml(p.start_date) + ' → ' + escHtml(p.end_date) + '</small></td>'
                + '<td><strong style="color:#185c29;">-RM ' + Number(p.discount_value || 0).toFixed(2) + '</strong></td>'
                + '<td><div>' + pills + '</div>' + addCtrl + '</td>'
                + '<td><button type="button" class="badge-chip ' + (act ? 'chip-green' : 'chip-red') + '" style="border:none; cursor:pointer;" onclick="toggleAdminPromo(\'' + escHtml(p.promo_id) + '\', ' + (!act) + ')">' + (act ? '● Active' : '● Paused') + '</button></td>'
                + '<td><button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteAdminPromo(\'' + escHtml(p.promo_id) + '\')">🗑️</button></td>'
                + '</tr>';
        }).join('');
    } catch (e) {}
}

async function handleAdminCreatePromo(e) {
    e.preventDefault();
    const selectedIds = Array.from(document.querySelectorAll('.ap-dish-chk:checked')).map(cb => cb.value);
    const fd = new FormData();
    fd.append('action', 'store');
    fd.append('promo_id', document.getElementById('ap-code').value.trim().toUpperCase());
    fd.append('seller_id', document.getElementById('ap-seller-id').value);
    fd.append('promo_name', document.getElementById('ap-name').value.trim());
    fd.append('discount_value', document.getElementById('ap-discount').value);
    fd.append('start_date', document.getElementById('ap-start').value);
    fd.append('end_date', document.getElementById('ap-end').value);
    fd.append('menu_item_ids', JSON.stringify(selectedIds));
    const res = await fetch('api_promo.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data.success ? '🏷️ ' + data.message : 'Error: ' + data.error);
    if (data.success) {
        e.target.reset();
        renderAdminPromoDishCheckboxes();
        loadAdminPromos();
    }
}

async function addAdminPromoItem(promoId) {
    const sel = document.getElementById('ap-add-' + promoId);
    if (!sel || !sel.value) return;
    const fd = new FormData();
    fd.append('action', 'add_item');
    fd.append('promo_id', promoId);
    fd.append('menu_item_id', sel.value);
    const res = await fetch('api_promo.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data.success ? '🍲 ' + data.message : 'Error: ' + data.error);
    loadAdminPromos();
}

async function removeAdminPromoItem(promoId, menuItemId) {
    const fd = new FormData();
    fd.append('action', 'remove_item');
    fd.append('promo_id', promoId);
    fd.append('menu_item_id', menuItemId);
    const res = await fetch('api_promo.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data.success ? '✓ ' + data.message : 'Error: ' + data.error);
    loadAdminPromos();
}

async function toggleAdminPromo(promoId, nextState) {
    const fd = new FormData();
    fd.append('action', 'toggle');
    fd.append('promo_id', promoId);
    fd.append('is_active', nextState ? 'true' : 'false');
    await fetch('api_promo.php', { method: 'POST', body: fd });
    loadAdminPromos();
}

async function deleteAdminPromo(promoId) {
    if (!confirm('Delete promo "' + promoId + '" and its promo items?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('promo_id', promoId);
    const res = await fetch('api_promo.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data.success ? '🗑️ ' + data.message : 'Error: ' + data.error);
    loadAdminPromos();
}

async function loadAdminReviews() {
    const tbody = document.getElementById('tbody-reviews');
    const cnt = document.getElementById('cnt-reviews');
    const filterEl = document.getElementById('filter-review-type');
    const tType = filterEl ? filterEl.value : 'all';
    if (!tbody) return;
    try {
        const res = await fetch('api_review.php?action=list&target_type=' + encodeURIComponent(tType) + '&_=' + Date.now());
        const data = await res.json();
        const list = (data && data.reviews) ? data.reviews : [];
        if (cnt && tType === 'all') cnt.textContent = list.length;
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:22px; color:#6b776d;">No customer reviews yet.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(r => {
            const stars = '★'.repeat(Number(r.rating)) + '☆'.repeat(Math.max(0, 5 - Number(r.rating)));
            const tChip = r.target_type === 'menu'
                ? '<span class="badge-chip chip-green">Menu</span>'
                : (r.target_type === 'rider' ? '<span class="badge-chip chip-amber">Rider</span>' : '<span class="badge-chip chip-purple">Seller</span>');
            return '<tr>'
                + '<td><strong>' + escHtml(r.reviewer_name) + '</strong></td>'
                + '<td>' + tChip + ' <strong>' + escHtml(r.target_name) + '</strong></td>'
                + '<td style="color:#d98a00; font-weight:800; letter-spacing:1px;">' + stars + ' (' + r.rating + ')</td>'
                + '<td>' + escHtml(r.comment || '-') + '</td>'
                + '<td><small>' + escHtml(r.order_code || 'Direct') + '<br>' + escHtml(r.created_fmt || '') + '</small></td>'
                + '<td><button type="button" class="adm-btn adm-btn-danger adm-btn-sm" onclick="deleteAdminReview(' + r.id + ')">🗑️</button></td>'
                + '</tr>';
        }).join('');
    } catch (e) {}
}

async function deleteAdminReview(id) {
    if (!confirm('Delete this review permanently?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const res = await fetch('api_review.php', { method: 'POST', body: fd });
    const data = await res.json();
    notifyAdmin(data.success ? '🗑️ ' + data.message : 'Error: ' + data.error);
    loadAdminReviews();
}

let SYNC_NODES_CACHE = [];
let SYNC_LOGS_CACHE = [];
let SYNC_OUTBOX_CACHE = [];

async function loadDistributedNodes() {
    const grid = document.getElementById('sync-nodes-grid');
    if (!grid) return;
    grid.innerHTML = '<div style="grid-column:1/-1; padding:24px; text-align:center; color:#5a6b5e; font-weight:700;">⏳ Connecting to PostgreSQL, MariaDB, MySQL 8, and MS SQL Server nodes...</div>';
    try {
        const res = await fetch('api_sync.php?action=status&_=' + Date.now());
        const data = await res.json();
        if (!data.success) {
            grid.innerHTML = '<div style="color:#b42318;">Error: ' + escHtml(data.error) + '</div>';
            return;
        }
        SYNC_NODES_CACHE = data.nodes || [];
        SYNC_LOGS_CACHE = data.logs || [];
        SYNC_OUTBOX_CACHE = data.outbox || [];
        renderDistributedNodesGrid();
        renderSyncTelemetry();
    } catch (e) {
        grid.innerHTML = '<div style="color:#b42318;">Failed to fetch node status.</div>';
    }
}

function renderDistributedNodesGrid() {
    const grid = document.getElementById('sync-nodes-grid');
    const topo = document.getElementById('sync-topology-nodes');
    const cnt = document.getElementById('cnt-nodes');
    if (!grid) return;
    const onlineCount = SYNC_NODES_CACHE.filter(n => n.online).length;
    if (cnt) cnt.textContent = onlineCount + '/' + SYNC_NODES_CACHE.length;

    // Render live topology strip
    if (topo && SYNC_NODES_CACHE.length) {
        topo.innerHTML = SYNC_NODES_CACHE.map((n, idx) => {
            const isM = n.key === 'unifood_pg';
            const dotColor = n.online ? (n.sync_state === 'drift' ? '#f59e0b' : '#4ade80') : '#f87171';
            const stateTxt = isM ? 'MASTER HUB' : (n.online ? (n.sync_state === 'drift' ? 'DRIFT' : 'IN SYNC') : (n.pending_outbox > 0 ? (n.pending_outbox + ' QUEUED') : 'OFFLINE'));
            const arrow = idx === 0 ? '<span style="color:#e7cb88; font-weight:700; font-size:16px;">⇄</span>' : '';
            return '<div style="flex:1; min-width:140px; background:rgba(255,253,249,0.08); border:1px solid rgba(198,160,82,0.34); border-radius:10px; padding:9px 11px;">'
                + '<div style="display:flex; align-items:center; justify-content:space-between; gap:6px; margin-bottom:3px;">'
                + '<span style="font-size:11px; font-weight:700; color:#f4dfab;">' + escHtml(String(n.driver || '').toUpperCase()) + '</span>'
                + '<span style="display:inline-flex; align-items:center; gap:4px; font-size:10px; font-weight:700; color:' + dotColor + ';">● ' + stateTxt + '</span>'
                + '</div>'
                + '<div style="font-size:12px; font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + escHtml(n.dbname) + '</div>'
                + '<div style="font-size:10px; color:rgba(251,248,240,0.68);">' + escHtml(n.host) + ' · ' + n.latency_ms + 'ms</div>'
                + '</div>' + arrow;
        }).join('');
    }

    grid.innerHTML = SYNC_NODES_CACHE.map(n => {
        const isMaster = n.key === 'unifood_pg';
        const statusChip = n.online
            ? '<span class="badge-chip chip-green">● ONLINE · ' + n.latency_ms + 'ms</span>'
            : '<span class="badge-chip chip-red">● OFFLINE</span>';
        const outboxChip = (!isMaster && n.pending_outbox > 0)
            ? ' <span class="badge-chip chip-amber">' + n.pending_outbox + ' queued</span>'
            : '';

        let driftHtml = '';
        if (!isMaster && n.online && Array.isArray(n.drift) && n.drift.length) {
            driftHtml = '<div style="display:flex; flex-wrap:wrap; gap:4px; margin-top:4px;">' + n.drift.map(d => {
                const ok = d.diff === 0;
                return '<span style="font-size:10.5px; font-weight:700; padding:2px 7px; border-radius:6px; background:' + (ok ? '#eaf6e7' : '#fff3cd') + '; color:' + (ok ? '#1e462c' : '#92400e') + ';">'
                    + escHtml(d.remote_table) + ': ' + (ok ? 'In sync (' + d.remote_rows + ')' : ('Drift ' + (d.diff > 0 ? '+' + d.diff : d.diff) + ' vs Master'))
                    + '</span>';
            }).join('') + '</div>';
        }

        const tblChips = n.online && n.tables.length
            ? n.tables.map(t => '<span style="display:inline-block; background:#f1f6ee; border:1px solid #d5e2d0; color:#1e462c; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; margin:2px;">' + escHtml(t.name) + ' (' + t.rows + ')</span>').join('')
            : (n.error ? '<div style="font-size:11.5px; color:#b42318; background:#fdecea; padding:8px; border-radius:8px; margin-top:4px; word-break:break-word;">' + escHtml(n.error) + '</div>' : '<small style="color:#6c7b6f;">No tables yet</small>');

        const actions = isMaster
            ? '<span style="font-size:11px; font-weight:800; color:#1e5a2c;">👑 Source of Truth (Master)</span>'
            : '<div style="display:flex; gap:6px; flex-wrap:wrap;">'
              + '<button type="button" class="adm-btn adm-btn-dark adm-btn-sm" onclick="syncSingleNodeUI(\'' + escHtml(n.key) + '\')">Push →</button>'
              + '<button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="pullSingleNodeUI(\'' + escHtml(n.key) + '\')">← Pull</button>'
              + '<button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="openEditNodeModal(\'' + escHtml(n.key) + '\')">⚙️ Config</button>'
              + '</div>';

        return '<div style="background:#ffffff; border:1.5px solid ' + (n.online ? '#c9dec4' : '#f3c6c2') + '; border-radius:16px; padding:16px; display:flex; flex-direction:column; gap:8px;">'
            + '<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">'
            + '  <div><strong style="font-size:14px; color:#16231a;">' + escHtml(n.label) + '</strong><br><small style="color:#5c6d60; font-weight:600;">' + escHtml(n.owner) + '</small></div>'
            + '  <div style="text-align:right;">' + statusChip + outboxChip + '</div>'
            + '</div>'
            + '<div style="font-size:11.5px; color:#4f6153;"><code>' + escHtml(n.host) + ':' + n.port + '/' + escHtml(n.dbname) + '</code> · User: <strong>' + escHtml(n.user) + '</strong></div>'
            + '<div style="margin-top:2px;">' + tblChips + '</div>'
            + driftHtml
            + '<div style="margin-top:auto; padding-top:8px; border-top:1px solid #eef3ec;">' + actions + '</div>'
            + '</div>';
    }).join('');
}

function renderSyncTelemetry() {
    const obBody = document.getElementById('tbody-sync-outbox');
    const logBody = document.getElementById('tbody-sync-logs');
    const obBadge = document.getElementById('sync-outbox-badge');
    const pendingCnt = SYNC_OUTBOX_CACHE.filter(o => o.status === 'pending').length;
    if (obBadge) obBadge.textContent = pendingCnt;

    if (obBody) {
        if (!SYNC_OUTBOX_CACHE.length) {
            obBody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:16px; color:#6b776d;">No queued events — all nodes clean.</td></tr>';
        } else {
            obBody.innerHTML = SYNC_OUTBOX_CACHE.map(o => {
                const chip = o.status === 'synced'
                    ? '<span class="badge-chip chip-green">SYNCED</span>'
                    : '<span class="badge-chip chip-amber">PENDING</span>';
                return '<tr>'
                    + '<td><code>' + escHtml(o.node_key) + '</code><br><small style="color:#6c7b6f;">' + escHtml(o.created_fmt || '') + '</small></td>'
                    + '<td><strong>' + escHtml(o.event_type) + '</strong><br><small style="color:#58685c;">' + escHtml(o.payload_summary) + '</small></td>'
                    + '<td>' + chip + '</td>'
                    + '<td>' + o.attempts + 'x</td>'
                    + '</tr>';
            }).join('');
        }
    }

    if (logBody) {
        if (!SYNC_LOGS_CACHE.length) {
            logBody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:16px; color:#6b776d;">No replication events logged yet.</td></tr>';
        } else {
            logBody.innerHTML = SYNC_LOGS_CACHE.map(l => {
                const ok = l.status === 'success';
                const dirChip = l.direction === 'pull' ? '<span class="badge-chip chip-blue">PULL</span>' : '<span class="badge-chip chip-dark">PUSH</span>';
                const stChip = ok ? '<span class="badge-chip chip-green">OK · ' + l.latency_ms + 'ms</span>' : '<span class="badge-chip chip-red">FAILED</span>';
                return '<tr>'
                    + '<td><small>' + escHtml(l.created_fmt || '') + '</small></td>'
                    + '<td><code>' + escHtml(l.node_key) + '</code> ' + dirChip + '</td>'
                    + '<td>' + stChip + '</td>'
                    + '<td><small>' + escHtml(ok ? l.synced_summary : (l.error_message || l.synced_summary)) + '</small></td>'
                    + '</tr>';
            }).join('');
        }
    }
}

async function syncAllDistributedNodesUI() {
    const btn = document.getElementById('btn-sync-all-nodes');
    const banner = document.getElementById('sync-report-banner');
    if (btn) { btn.disabled = true; btn.textContent = 'Pushing...'; }
    try {
        const fd = new FormData();
        fd.append('action', 'sync_all');
        const res = await fetch('api_sync.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.nodes) SYNC_NODES_CACHE = data.nodes;
        if (data.logs) SYNC_LOGS_CACHE = data.logs;
        if (data.outbox) SYNC_OUTBOX_CACHE = data.outbox;
        renderDistributedNodesGrid();
        renderSyncTelemetry();
        const rep = data.report || {};
        const lines = Object.entries(rep).map(([k, v]) => v.success ? ('✅ PUSH ' + k + ': ' + v.synced) : ('⚠️ QUEUED ' + k + ': ' + (v.error || 'Offline')));
        if (banner) { banner.style.display = 'block'; banner.innerHTML = lines.join('<br>'); }
        notifyAdmin('Multi-DB push completed (offline nodes auto-queued in outbox)!');
    } catch (e) {
        notifyAdmin('Error pushing to nodes');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Push All →'; }
    }
}

async function pullAllDistributedNodesUI() {
    const btn = document.getElementById('btn-pull-all-nodes');
    const banner = document.getElementById('sync-report-banner');
    if (btn) { btn.disabled = true; btn.textContent = 'Pulling...'; }
    try {
        const fd = new FormData();
        fd.append('action', 'pull_all');
        const res = await fetch('api_sync.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.nodes) SYNC_NODES_CACHE = data.nodes;
        if (data.logs) SYNC_LOGS_CACHE = data.logs;
        if (data.outbox) SYNC_OUTBOX_CACHE = data.outbox;
        renderDistributedNodesGrid();
        renderSyncTelemetry();
        const rep = data.report || {};
        const lines = Object.entries(rep).map(([k, v]) => v.success ? ('✅ PULL ' + k + ': ' + v.synced) : ('⚠️ PULL ' + k + ': ' + (v.error || 'Offline')));
        if (banner) { banner.style.display = 'block'; banner.innerHTML = lines.join('<br>'); }
        notifyAdmin('Bi-directional pull completed!');
        loadAdminDashboard(false);
    } catch (e) {
        notifyAdmin('Error pulling from nodes');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = '← Pull All'; }
    }
}

async function flushOutboxUI() {
    const btn = document.getElementById('btn-flush-outbox');
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('action', 'flush_outbox');
        const res = await fetch('api_sync.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.nodes) SYNC_NODES_CACHE = data.nodes;
        if (data.logs) SYNC_LOGS_CACHE = data.logs;
        if (data.outbox) SYNC_OUTBOX_CACHE = data.outbox;
        renderDistributedNodesGrid();
        renderSyncTelemetry();
        const r = data.result || {};
        notifyAdmin(r.message || ('Outbox replay finished: ' + (r.flushed || 0) + '/' + (r.total_attempted || 0) + ' nodes synced.'));
    } catch (e) {
        notifyAdmin('Error flushing outbox');
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function syncSingleNodeUI(nodeKey) {
    notifyAdmin('Pushing to ' + nodeKey + '...');
    const fd = new FormData();
    fd.append('action', 'sync_node');
    fd.append('node_key', nodeKey);
    const res = await fetch('api_sync.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.nodes) SYNC_NODES_CACHE = data.nodes;
    if (data.logs) SYNC_LOGS_CACHE = data.logs;
    if (data.outbox) SYNC_OUTBOX_CACHE = data.outbox;
    renderDistributedNodesGrid();
    renderSyncTelemetry();
    notifyAdmin(data.success ? ('✅ Pushed: ' + (data.result && data.result.synced ? data.result.synced : 'OK')) : ('⚠️ Queued in outbox: ' + ((data.result && data.result.error) || 'Offline')));
}

async function pullSingleNodeUI(nodeKey) {
    notifyAdmin('Pulling from ' + nodeKey + '...');
    const fd = new FormData();
    fd.append('action', 'pull_node');
    fd.append('node_key', nodeKey);
    const res = await fetch('api_sync.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.nodes) SYNC_NODES_CACHE = data.nodes;
    if (data.logs) SYNC_LOGS_CACHE = data.logs;
    if (data.outbox) SYNC_OUTBOX_CACHE = data.outbox;
    renderDistributedNodesGrid();
    renderSyncTelemetry();
    notifyAdmin(data.success ? ('✅ Pulled: ' + (data.result && data.result.synced ? data.result.synced : 'OK')) : ('⚠️ Pull failed: ' + ((data.result && data.result.error) || 'Offline')));
}

function openEditNodeModal(nodeKey) {
    const n = SYNC_NODES_CACHE.find(x => x.key === nodeKey);
    if (!n) return;
    document.getElementById('en-title').textContent = '⚙️ Edit ' + n.label;
    document.getElementById('en-key').value = n.key;
    document.getElementById('en-host').value = n.host;
    document.getElementById('en-port').value = n.port;
    document.getElementById('en-dbname').value = n.dbname;
    document.getElementById('en-user').value = n.user;
    document.getElementById('en-pass').value = '';
    openModal('modal-edit-node');
}

async function submitEditNode(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'update_node');
    fd.append('node_key', document.getElementById('en-key').value);
    fd.append('host', document.getElementById('en-host').value.trim());
    fd.append('port', document.getElementById('en-port').value.trim());
    fd.append('dbname', document.getElementById('en-dbname').value.trim());
    fd.append('user', document.getElementById('en-user').value.trim());
    fd.append('pass', document.getElementById('en-pass').value);
    const res = await fetch('api_sync.php', { method: 'POST', body: fd });
    const data = await res.json();
    closeModal('modal-edit-node');
    if (data.nodes) {
        SYNC_NODES_CACHE = data.nodes;
        renderDistributedNodesGrid();
    }
    notifyAdmin(data.success ? '✓ ' + data.message : 'Error: ' + data.error);
}

async function clearVerificationsAdmin() {
    if (!confirm('Clear all email verification logs?')) return;
    const fd = new FormData();
    fd.append('action', 'clear_verifications');
    const res = await apiAdminPost(fd);
    notifyAdmin(res.success ? '✓ ' + res.message : 'Error: ' + res.error);
    loadAdminDashboard(false);
}

async function loadAdminStripeStatus() {
    const badge = document.getElementById('admin-stripe-status-badge');
    const msg = document.getElementById('admin-stripe-msg');
    if (!badge) return;
    try {
        const res = await fetch('api_stripe.php?action=status&_=' + Date.now());
        const data = await res.json();
        if (data && data.success) {
            if (data.mode === 'live') {
                badge.textContent = 'LIVE · Active (' + (data.masked_secret || '') + ')';
                badge.style.background = '#edf3ea';
                badge.style.color = '#1e462c';
                badge.style.borderColor = '#b9d6b3';
            } else if (data.mode === 'test') {
                badge.textContent = 'TEST MODE · Active (' + (data.masked_secret || '') + ')';
                badge.style.background = '#fdf6e7';
                badge.style.color = '#8c6a27';
                badge.style.borderColor = '#e6d3a7';
            } else {
                badge.textContent = 'Not Configured';
                badge.style.background = '#fef3f2';
                badge.style.color = '#b42318';
                badge.style.borderColor = '#f5c2c0';
            }
            if (msg && data.webhook_url) {
                msg.textContent = 'Webhook endpoint: ' + data.webhook_url + (data.has_webhook_sec ? ' · Webhook secret saved' : '');
            }
        }
    } catch (e) {}
}

async function saveAdminStripeKeys(e) {
    e.preventDefault();
    const skInp = document.getElementById('admin-stripe-sk');
    const whInp = document.getElementById('admin-stripe-wh');
    const btn = document.getElementById('admin-stripe-save-btn');
    const msg = document.getElementById('admin-stripe-msg');
    if (!skInp || !skInp.value.trim()) return;

    if (btn) { btn.disabled = true; btn.textContent = 'Verifying...'; }
    try {
        const fd = new FormData();
        fd.append('action', 'save_settings');
        fd.append('secret_key', skInp.value.trim());
        fd.append('webhook_secret', whInp ? whInp.value.trim() : '');
        const res = await fetch('api_stripe.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data && data.success) {
            skInp.value = '';
            if (whInp) whInp.value = '';
            if (msg) { msg.style.color = '#1e462c'; msg.textContent = data.message; }
            notifyAdmin(data.message);
            loadAdminStripeStatus();
        } else {
            const err = (data && data.error) ? data.error : 'Failed to save Stripe key.';
            if (msg) { msg.style.color = '#b42318'; msg.textContent = err; }
            notifyAdmin(err);
        }
    } catch (err) {
        if (msg) { msg.style.color = '#b42318'; msg.textContent = 'Network error saving Stripe settings.'; }
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Save & Verify'; }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadAdminDashboard(false);
    loadAdminStripeStatus();
});
</script>

<?php require_once 'footer.php'; ?>
