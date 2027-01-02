<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/commission_helper.php';
unifood_require_api_auth(['seller', 'vendor', 'admin', 'superadmin']);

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

$roleLower = strtolower(trim((string)($_SESSION['role'] ?? '')));
$isAdmin = in_array($roleLower, ['admin', 'superadmin'], true);

$sellerId = !empty($_SESSION['seller_id']) ? (int)$_SESSION['seller_id'] : 1;
if ($isAdmin && isset($_GET['seller_id']) && is_numeric($_GET['seller_id']) && (int)$_GET['seller_id'] > 0) {
    $sellerId = (int)$_GET['seller_id'];
}

$period = strtolower(trim((string)($_GET['period'] ?? 'daily')));
if (!in_array($period, ['daily', 'weekly', 'monthly'], true)) {
    $period = 'daily';
}
$filterMenuId = isset($_GET['menu_item_id']) && is_numeric($_GET['menu_item_id']) ? (int)$_GET['menu_item_id'] : 0;

try {
    // 1. Fetch seller info
    $stSeller = $pdo->prepare('SELECT id, stall_name, campus_location, COALESCE(is_open, true) AS is_open FROM sellers WHERE id = :id LIMIT 1');
    $stSeller->execute(['id' => $sellerId]);
    $seller = $stSeller->fetch();
    if (!$seller) {
        echo json_encode(['success' => false, 'error' => 'Vendor stall not found.']);
        exit;
    }

    // 2. Fetch ALL menu items belonging to this vendor
    $stMenu = $pdo->prepare("
        SELECT id, name, category, price, COALESCE(stock_quantity, 50) AS stock_quantity,
               COALESCE(is_available, true) AS is_available, COALESCE(image_url, '') AS image_url,
               COALESCE(badge, '') AS badge
        FROM menu_items
        WHERE seller_id = :sid
        ORDER BY id DESC
    ");
    $stMenu->execute(['sid' => $sellerId]);
    $menuRows = $stMenu->fetchAll();

    $menuMap = [];
    $menuByLowerName = [];
    foreach ($menuRows as $m) {
        $mid = (int)$m['id'];
        $menuMap[$mid] = [
            'id' => $mid,
            'name' => $m['name'],
            'category' => $m['category'] ?: 'local',
            'price' => (float)$m['price'],
            'stock_quantity' => (int)$m['stock_quantity'],
            'is_available' => (bool)$m['is_available'],
            'image_url' => $m['image_url'],
            'badge' => $m['badge'],
            'daily_qty' => 0,
            'daily_revenue' => 0.0,
            'weekly_qty' => 0,
            'weekly_revenue' => 0.0,
            'monthly_qty' => 0,
            'monthly_revenue' => 0.0,
            'all_qty' => 0,
            'all_revenue' => 0.0,
        ];
        $menuByLowerName[strtolower(trim((string)$m['name']))] = $mid;
    }

    // 3. Build date boundaries using PostgreSQL's current date (matches created_at timestamps)
    $nowRow = $pdo->query("SELECT CURRENT_DATE::text AS today_str")->fetch();
    $todayStr = $nowRow['today_str'] ?: date('Y-m-d');
    $todayTs = strtotime($todayStr . ' 00:00:00');

    // Daily window: last 7 days (including today); Today exact = $todayStr
    $dailyBuckets = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime("-{$i} days", $todayTs);
        $key = date('Y-m-d', $ts);
        $dailyBuckets[$key] = [
            'key' => $key,
            'label' => ($i === 0) ? 'Today' : date('d M', $ts),
            'gross' => 0.0,
            'units' => 0,
            'order_ids' => []
        ];
    }

    // Weekly window: last 8 ISO weeks (Monday start)
    $mondayThisWeek = strtotime('monday this week', $todayTs);
    if (date('N', $todayTs) == 1) {
        $mondayThisWeek = $todayTs;
    }
    $weeklyBuckets = [];
    for ($i = 7; $i >= 0; $i--) {
        $ts = strtotime("-{$i} weeks", $mondayThisWeek);
        $key = date('Y-m-d', $ts);
        $weeklyBuckets[$key] = [
            'key' => $key,
            'label' => ($i === 0) ? 'This Wk' : ('Wk ' . date('d M', $ts)),
            'gross' => 0.0,
            'units' => 0,
            'order_ids' => []
        ];
    }

    // Monthly window: last 6 calendar months
    $firstOfThisMonth = strtotime(date('Y-m-01', $todayTs));
    $monthlyBuckets = [];
    for ($i = 5; $i >= 0; $i--) {
        $ts = strtotime("-{$i} months", $firstOfThisMonth);
        $key = date('Y-m', $ts);
        $monthlyBuckets[$key] = [
            'key' => $key,
            'label' => date('M Y', $ts),
            'gross' => 0.0,
            'units' => 0,
            'order_ids' => []
        ];
    }

    $sevenDaysAgoStr = date('Y-m-d', strtotime('-6 days', $todayTs));
    $thirtyDaysAgoStr = date('Y-m-d', strtotime('-29 days', $todayTs));
    $sixMonthsAgoStr = date('Y-m-01', strtotime('-5 months', $firstOfThisMonth));

    // 4. Fetch normalized order line items belonging to this vendor (handles multi-vendor orders accurately!)
    $stLines = $pdo->prepare("
        SELECT o.id AS order_id, o.order_code, o.order_type, LOWER(COALESCE(o.status, 'preparing')) AS status,
               o.created_at::date::text AS order_date,
               EXTRACT(HOUR FROM o.created_at)::int AS order_hour,
               oi.menu_item_id, oi.item_name, oi.quantity, oi.unit_price,
               COALESCE(m.seller_id, o.seller_id) AS line_seller_id
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.id
        LEFT JOIN menu_items m ON oi.menu_item_id = m.id
        WHERE COALESCE(m.seller_id, o.seller_id) = :sid
          AND LOWER(COALESCE(o.status, '')) <> 'cancelled'
        ORDER BY o.created_at ASC
    ");
    $stLines->execute(['sid' => $sellerId]);
    $lineRows = $stLines->fetchAll();

    $ordersWithLineItems = [];
    $allNormalizedLines = [];
    foreach ($lineRows as $lr) {
        $ordersWithLineItems[(int)$lr['order_id']] = true;
        $mid = $lr['menu_item_id'] ? (int)$lr['menu_item_id'] : 0;
        if ($mid <= 0 || !isset($menuMap[$mid])) {
            $nmLow = strtolower(trim((string)$lr['item_name']));
            if (isset($menuByLowerName[$nmLow])) {
                $mid = $menuByLowerName[$nmLow];
            }
        }
        $qty = max(1, (int)$lr['quantity']);
        $unitPrice = (float)$lr['unit_price'];
        $allNormalizedLines[] = [
            'order_id' => (int)$lr['order_id'],
            'order_type' => strtolower((string)($lr['order_type'] ?? 'pickup')),
            'order_date' => $lr['order_date'],
            'order_hour' => (int)($lr['order_hour'] ?? 12),
            'menu_item_id' => $mid,
            'item_name' => $lr['item_name'],
            'quantity' => $qty,
            'line_total' => round($qty * $unitPrice, 2),
        ];
    }

    // 5. Graceful fallback for legacy orders of this vendor that have NO order_items rows
    $stLegacy = $pdo->prepare("
        SELECT id, order_type, COALESCE(total_amount, 0.00) AS total_amount,
               COALESCE(delivery_fee, 0.00) AS delivery_fee,
               COALESCE(items_summary, '') AS items_summary,
               created_at::date::text AS order_date,
               EXTRACT(HOUR FROM created_at)::int AS order_hour
        FROM orders
        WHERE seller_id = :sid
          AND LOWER(COALESCE(status, '')) <> 'cancelled'
        ORDER BY created_at ASC
    ");
    $stLegacy->execute(['sid' => $sellerId]);
    foreach ($stLegacy->fetchAll() as $lo) {
        $oid = (int)$lo['id'];
        if (isset($ordersWithLineItems[$oid])) continue;

        $isDeliv = strtolower((string)$lo['order_type']) === 'delivery';
        $foodAmt = max(0.0, (float)$lo['total_amount'] - ($isDeliv ? (float)$lo['delivery_fee'] : 0.0));
        $summary = trim((string)$lo['items_summary']);
        $parsedAny = false;

        if ($summary !== '') {
            $parts = array_map('trim', explode(',', $summary));
            foreach ($parts as $pt) {
                if (preg_match('/^(\d+)\s*x\s*(.+)$/i', $pt, $mm)) {
                    $q = max(1, (int)$mm[1]);
                    $nm = trim($mm[2]);
                    $mid = $menuByLowerName[strtolower($nm)] ?? 0;
                    $unitP = ($mid > 0 && isset($menuMap[$mid])) ? $menuMap[$mid]['price'] : ($foodAmt / max(1, count($parts)) / $q);
                    $allNormalizedLines[] = [
                        'order_id' => $oid,
                        'order_type' => $isDeliv ? 'delivery' : 'pickup',
                        'order_date' => $lo['order_date'],
                        'order_hour' => (int)($lo['order_hour'] ?? 12),
                        'menu_item_id' => $mid,
                        'item_name' => $nm,
                        'quantity' => $q,
                        'line_total' => round($q * $unitP, 2),
                    ];
                    $parsedAny = true;
                }
            }
        }
        if (!$parsedAny && $foodAmt > 0) {
            $allNormalizedLines[] = [
                'order_id' => $oid,
                'order_type' => $isDeliv ? 'delivery' : 'pickup',
                'order_date' => $lo['order_date'],
                'order_hour' => (int)($lo['order_hour'] ?? 12),
                'menu_item_id' => 0,
                'item_name' => $summary !== '' ? $summary : 'Other Stall Order',
                'quantity' => 1,
                'line_total' => round($foodAmt, 2),
            ];
        }
    }

    // Build Peak Hours buckets (0..23)
    $hourlyBuckets = [];
    for ($h = 0; $h < 24; $h++) {
        $ampm = $h === 0 ? '12 AM' : ($h < 12 ? ($h . ' AM') : ($h === 12 ? '12 PM' : (($h - 12) . ' PM')));
        $hourlyBuckets[$h] = ['hour' => $h, 'label' => $ampm, 'orders' => [], 'units' => 0, 'revenue' => 0.0];
    }

    // 6. Aggregate into Daily / Weekly / Monthly summaries, Per-Menu metrics, and Time-Series charts
    $summaryToday = ['revenue' => 0.0, 'units' => 0, 'orders' => []];
    $summaryWeek  = ['revenue' => 0.0, 'units' => 0, 'orders' => []];
    $summaryMonth = ['revenue' => 0.0, 'units' => 0, 'orders' => []];
    $selectedOrders = [];
    $selectedPickupOrders = [];
    $selectedDeliveryOrders = [];
    $selectedRevenue = 0.0;
    $selectedUnits = 0;
    $categoryTotals = [];

    foreach ($allNormalizedLines as $ln) {
        $mid = (int)$ln['menu_item_id'];
        $dStr = (string)$ln['order_date'];
        $dTs = strtotime($dStr . ' 00:00:00');
        $qty = (int)$ln['quantity'];
        $rev = (float)$ln['line_total'];
        $oid = (int)$ln['order_id'];
        $isDeliv = ($ln['order_type'] === 'delivery');

        // Always update per-menu table across all 3 windows (Daily=Today, Weekly=Last 7d, Monthly=Last 30d)
        if ($mid > 0 && isset($menuMap[$mid])) {
            $menuMap[$mid]['all_qty'] += $qty;
            $menuMap[$mid]['all_revenue'] += $rev;
            if ($dStr === $todayStr) {
                $menuMap[$mid]['daily_qty'] += $qty;
                $menuMap[$mid]['daily_revenue'] += $rev;
            }
            if ($dStr >= $sevenDaysAgoStr) {
                $menuMap[$mid]['weekly_qty'] += $qty;
                $menuMap[$mid]['weekly_revenue'] += $rev;
            }
            if ($dStr >= $thirtyDaysAgoStr) {
                $menuMap[$mid]['monthly_qty'] += $qty;
                $menuMap[$mid]['monthly_revenue'] += $rev;
            }
        }

        // Respect optional single-dish drill-down filter for KPIs & charts
        if ($filterMenuId > 0 && $mid !== $filterMenuId) {
            continue;
        }

        if ($dStr === $todayStr) {
            $summaryToday['revenue'] += $rev;
            $summaryToday['units'] += $qty;
            $summaryToday['orders'][$oid] = true;
        }
        if ($dStr >= $sevenDaysAgoStr) {
            $summaryWeek['revenue'] += $rev;
            $summaryWeek['units'] += $qty;
            $summaryWeek['orders'][$oid] = true;
        }
        if ($dStr >= $thirtyDaysAgoStr) {
            $summaryMonth['revenue'] += $rev;
            $summaryMonth['units'] += $qty;
            $summaryMonth['orders'][$oid] = true;
        }

        // Populate chart buckets
        if (isset($dailyBuckets[$dStr])) {
            $dailyBuckets[$dStr]['gross'] += $rev;
            $dailyBuckets[$dStr]['units'] += $qty;
            $dailyBuckets[$dStr]['order_ids'][$oid] = true;
        }
        $weekMonKey = date('Y-m-d', (date('N', $dTs) == 1) ? $dTs : strtotime('monday this week', $dTs));
        if (isset($weeklyBuckets[$weekMonKey])) {
            $weeklyBuckets[$weekMonKey]['gross'] += $rev;
            $weeklyBuckets[$weekMonKey]['units'] += $qty;
            $weeklyBuckets[$weekMonKey]['order_ids'][$oid] = true;
        }
        $monthKey = date('Y-m', $dTs);
        if (isset($monthlyBuckets[$monthKey])) {
            $monthlyBuckets[$monthKey]['gross'] += $rev;
            $monthlyBuckets[$monthKey]['units'] += $qty;
            $monthlyBuckets[$monthKey]['order_ids'][$oid] = true;
        }

        // Check if line falls in active selected period window
        $inSelectedWindow = false;
        if ($period === 'daily' && $dStr >= $sevenDaysAgoStr) $inSelectedWindow = true;
        elseif ($period === 'weekly' && isset($weeklyBuckets[$weekMonKey])) $inSelectedWindow = true;
        elseif ($period === 'monthly' && $dStr >= $sixMonthsAgoStr) $inSelectedWindow = true;

        if ($inSelectedWindow) {
            $selectedRevenue += $rev;
            $selectedUnits += $qty;
            $selectedOrders[$oid] = true;
            if ($isDeliv) $selectedDeliveryOrders[$oid] = true;
            else $selectedPickupOrders[$oid] = true;

            $cat = ($mid > 0 && isset($menuMap[$mid])) ? $menuMap[$mid]['category'] : 'other';
            if (!isset($categoryTotals[$cat])) {
                $categoryTotals[$cat] = ['category' => $cat, 'revenue' => 0.0, 'units' => 0];
            }
            $categoryTotals[$cat]['revenue'] += $rev;
            $categoryTotals[$cat]['units'] += $qty;

            $hr = max(0, min(23, (int)($ln['order_hour'] ?? 12)));
            $hourlyBuckets[$hr]['orders'][$oid] = true;
            $hourlyBuckets[$hr]['units'] += $qty;
            $hourlyBuckets[$hr]['revenue'] += $rev;
        }
    }

    // 7. Finalize per-menu analytics rows sorted by active chart window revenue descending
    $totalMenuPeriodRev = 0.0;
    foreach ($menuMap as &$m) {
        if ($period === 'daily') {
            // Daily view covers the 7-day daily trend window (while daily_qty/daily_revenue holds Today exact)
            $m['period_qty'] = $m['weekly_qty'];
            $m['period_revenue'] = round($m['weekly_revenue'], 2);
        } elseif ($period === 'weekly') {
            $m['period_qty'] = $m['monthly_qty'];
            $m['period_revenue'] = round($m['monthly_revenue'], 2);
        } else {
            $m['period_qty'] = $m['all_qty'];
            $m['period_revenue'] = round($m['all_revenue'], 2);
        }
        $totalMenuPeriodRev += $m['period_revenue'];
    }
    unset($m);

    $menuAnalytics = array_values($menuMap);
    foreach ($menuAnalytics as &$m) {
        $m['daily_revenue'] = round($m['daily_revenue'], 2);
        $m['weekly_revenue'] = round($m['weekly_revenue'], 2);
        $m['monthly_revenue'] = round($m['monthly_revenue'], 2);
        $m['all_revenue'] = round($m['all_revenue'], 2);
        $m['commission_10pct'] = round($m['period_revenue'] * UNIFOOD_COMMISSION_RATE, 2);
        $m['net_revenue'] = round($m['period_revenue'] - $m['commission_10pct'], 2);
        $m['share_pct'] = $totalMenuPeriodRev > 0 ? round(($m['period_revenue'] / $totalMenuPeriodRev) * 100, 1) : 0.0;
    }
    unset($m);

    usort($menuAnalytics, function ($a, $b) {
        if ($b['period_revenue'] != $a['period_revenue']) {
            return $b['period_revenue'] <=> $a['period_revenue'];
        }
        return $b['monthly_revenue'] <=> $a['monthly_revenue'];
    });

    $topDish = (!empty($menuAnalytics) && $menuAnalytics[0]['period_revenue'] > 0)
        ? ['name' => $menuAnalytics[0]['name'], 'revenue' => $menuAnalytics[0]['period_revenue'], 'qty' => $menuAnalytics[0]['period_qty']]
        : null;

    // Slowest dish = lowest period revenue among available items
    $slowDish = null;
    if (count($menuAnalytics) > 1) {
        $last = $menuAnalytics[count($menuAnalytics) - 1];
        $slowDish = ['name' => $last['name'], 'revenue' => $last['period_revenue'], 'qty' => $last['period_qty']];
    }

    // Format active chart series
    $rawSeries = ($period === 'daily') ? $dailyBuckets : (($period === 'weekly') ? $weeklyBuckets : $monthlyBuckets);
    $series = [];
    foreach ($rawSeries as $b) {
        $g = round($b['gross'], 2);
        $c = round($g * UNIFOOD_COMMISSION_RATE, 2);
        $series[] = [
            'key' => $b['key'],
            'label' => $b['label'],
            'gross' => $g,
            'commission' => $c,
            'net' => round($g - $c, 2),
            'units' => (int)$b['units'],
            'orders' => count($b['order_ids'])
        ];
    }

    $selOrdersCount = count($selectedOrders);
    $selComm = round($selectedRevenue * UNIFOOD_COMMISSION_RATE, 2);

    $formatSummary = function (array $s): array {
        $rev = round($s['revenue'], 2);
        $comm = round($rev * UNIFOOD_COMMISSION_RATE, 2);
        return [
            'revenue' => $rev,
            'commission' => $comm,
            'net' => round($rev - $comm, 2),
            'units' => (int)$s['units'],
            'orders' => count($s['orders'])
        ];
    };

    echo json_encode([
        'success' => true,
        'seller' => [
            'id' => (int)$seller['id'],
            'stall_name' => $seller['stall_name'],
            'campus_location' => $seller['campus_location'],
            'is_open' => (bool)$seller['is_open']
        ],
        'period' => $period,
        'menu_item_id' => $filterMenuId,
        'today_date' => $todayStr,
        'summaries' => [
            'daily' => $formatSummary($summaryToday),
            'weekly' => $formatSummary($summaryWeek),
            'monthly' => $formatSummary($summaryMonth),
            'window' => [
                'revenue' => round($selectedRevenue, 2),
                'commission' => $selComm,
                'net' => round($selectedRevenue - $selComm, 2),
                'units' => $selectedUnits,
                'orders' => $selOrdersCount,
                'avg_order_value' => $selOrdersCount > 0 ? round($selectedRevenue / $selOrdersCount, 2) : 0.00,
                'pickup_orders' => count($selectedPickupOrders),
                'delivery_orders' => count($selectedDeliveryOrders),
                'top_dish' => $topDish,
                'slowest_dish' => $slowDish
            ]
        ],
        'series' => $series,
        'peak_hours' => array_values(array_map(function ($hb) {
            return [
                'hour' => $hb['hour'],
                'label' => $hb['label'],
                'orders' => count($hb['orders']),
                'units' => (int)$hb['units'],
                'revenue' => round($hb['revenue'], 2)
            ];
        }, $hourlyBuckets)),
        'categories' => array_values(array_map(function ($c) {
            $c['revenue'] = round($c['revenue'], 2);
            return $c;
        }, $categoryTotals)),
        'menu_items' => $menuAnalytics
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
