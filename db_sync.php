<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * UniFood Distributed Multi-DBMS Sync Engine
 * Replicates live data from Master PostgreSQL (`unifood`) to all 4 friends' nodes:
 *   - DELIVERYFOOD (MariaDB @ 10.242.97.73)      -> seller, rider
 *   - project_db (MySQL 8 @ 10.242.97.70)        -> promos, promo_items
 *   - food_delivery_system (MySQL 8 @ .71)       -> users, menu_items (or customer, food)
 *   - DB_orderfood (MS SQL Server @ .69)         -> orders, order_items (or ORDER, ORDER_FOOD)
 *
 * Every remote call uses a strict 2-second timeout and fails gracefully so local UniFood
 * operations are never blocked if a friend's machine is offline.
 */

function getDbNodesConfig(): array {
    $path = __DIR__ . '/db_nodes_config.php';
    return is_file($path) ? (include $path) : [];
}

function getMasterPgPdo(): ?PDO {
    $cfg = getDbNodesConfig()['unifood_pg'] ?? [];
    try {
        $host = getenv('DB_HOST') ?: ($cfg['host'] ?? '127.0.0.1');
        $port = getenv('DB_PORT') ?: ($cfg['port'] ?? '5432');
        $dbname = getenv('DB_DATABASE') ?: ($cfg['dbname'] ?? 'unifood');
        $user = getenv('DB_USERNAME') ?: ($cfg['user'] ?? 'postgres');
        $pass = getenv('DB_PASSWORD') !== false && getenv('DB_PASSWORD') !== '' ? getenv('DB_PASSWORD') : ($cfg['pass'] ?? '123');
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 3
        ]);
    } catch (Throwable $e) {
        return null;
    }
}

function connectMysqlNode(array $node): PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $node['host'],
        (int)($node['port'] ?? 3306),
        $node['dbname']
    );
    return new PDO($dsn, $node['user'], $node['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
}

function connectMssqlOdbc(array $node): ?PDO {
    if (!in_array('odbc', PDO::getAvailableDrivers(), true)) {
        return null;
    }
    $dsn = sprintf(
        'odbc:Driver={SQL Server};Server=%s,%d;Database=%s;',
        $node['host'],
        (int)($node['port'] ?? 1433),
        $node['dbname']
    );
    return new PDO($dsn, $node['user'], $node['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2
    ]);
}

/**
 * Fallback helper for MS SQL Server using Windows built-in .NET System.Data.SqlClient
 * when Apache PHP does not have pdo_odbc enabled in php.ini.
 */
function runMssqlDotNetScript(array $node, string $sqlBatch, bool $expectJson = false): array {
    $b64Sql = base64_encode($sqlBatch);
    $connStr = sprintf(
        'Server=%s,%d;Database=%s;User Id=%s;Password=%s;Connection Timeout=3;Encrypt=False;TrustServerCertificate=True;',
        $node['host'],
        (int)($node['port'] ?? 1433),
        $node['dbname'],
        $node['user'],
        $node['pass']
    );
    $b64Conn = base64_encode($connStr);

    if ($expectJson) {
        $ps = <<<'PS'
$ErrorActionPreference = 'Stop'
$connStr = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String($env:UF_MSSQL_CONN))
$sql = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String($env:UF_MSSQL_SQL))
try {
    $conn = New-Object System.Data.SqlClient.SqlConnection($connStr)
    $conn.Open()
    $cmd = $conn.CreateCommand()
    $cmd.CommandText = $sql
    $da = New-Object System.Data.SqlClient.SqlDataAdapter($cmd)
    $dt = New-Object System.Data.DataTable
    [void]$da.Fill($dt)
    $conn.Close()
    $rows = @()
    foreach ($r in $dt.Rows) {
        $obj = @{}
        foreach ($c in $dt.Columns) { $obj[$c.ColumnName] = $r[$c.ColumnName] }
        $rows += $obj
    }
    Write-Output (@{ ok = $true; rows = $rows } | ConvertTo-Json -Compress -Depth 4)
} catch {
    Write-Output (@{ ok = $false; error = $_.Exception.Message } | ConvertTo-Json -Compress)
}
PS;
    } else {
        $ps = <<<'PS'
$ErrorActionPreference = 'Stop'
$connStr = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String($env:UF_MSSQL_CONN))
$sql = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String($env:UF_MSSQL_SQL))
try {
    $conn = New-Object System.Data.SqlClient.SqlConnection($connStr)
    $conn.Open()
    $cmd = $conn.CreateCommand()
    $cmd.CommandText = $sql
    [void]$cmd.ExecuteNonQuery()
    $conn.Close()
    Write-Output (@{ ok = $true } | ConvertTo-Json -Compress)
} catch {
    Write-Output (@{ ok = $false; error = $_.Exception.Message } | ConvertTo-Json -Compress)
}
PS;
    }

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $env = array_merge($_ENV, [
        'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
        'PATH' => getenv('PATH') ?: 'C:\\Windows\\System32\\WindowsPowerShell\\v1.0',
        'UF_MSSQL_CONN' => $b64Conn,
        'UF_MSSQL_SQL' => $b64Sql,
    ]);
    $encPs = base64_encode(mb_convert_encoding($ps, 'UTF-16LE', 'UTF-8'));
    $proc = @proc_open('powershell.exe -NoProfile -NonInteractive -EncodedCommand ' . $encPs, $descriptors, $pipes, null, $env);
    if (!is_resource($proc)) {
        return ['ok' => false, 'error' => 'Could not invoke .NET SqlClient bridge'];
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $parsed = json_decode(trim((string)$stdout), true);
    if (!is_array($parsed)) {
        return ['ok' => false, 'error' => trim((string)$stdout) ?: 'Invalid response from SQL Server'];
    }
    return $parsed;
}

// ============================================================================
// NODE 1: DELIVERYFOOD (MariaDB @ 10.242.97.73) -> `seller`, `rider`
// ============================================================================
function syncDeliveryFoodNode(?PDO $pg = null): array {
    $nodes = getDbNodesConfig();
    $node = $nodes['deliveryfood_mariadb'] ?? null;
    if (!$node || empty($node['enabled'])) {
        return ['success' => false, 'skipped' => true, 'error' => 'Node disabled'];
    }
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['success' => false, 'error' => 'Master PostgreSQL unavailable'];

    try {
        $db = connectMysqlNode($node);
        $dfTables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $dfMap = [];
        foreach ($dfTables as $t) $dfMap[strtolower($t)] = $t;
        $sellerTbl = $dfMap['sellers'] ?? ($dfMap['seller'] ?? 'seller');
        $riderTbl  = $dfMap['riders']  ?? ($dfMap['rider']  ?? 'rider');

        $sellers = $pg->query("SELECT id, stall_name, owner_name, email, password_hash, phone, campus_location, COALESCE(is_open, true) AS is_open, COALESCE(operating_hours, '7:30 AM - 6:30 PM') AS operating_hours, avatar_url FROM sellers ORDER BY id ASC")->fetchAll();
        $riders  = $pg->query("SELECT id, rider_name, email, phone, vehicle_type, vehicle_plate, COALESCE(is_online, true) AS is_online, COALESCE(current_zone, 'Main Campus') AS current_zone, COALESCE(total_delivered, 0) AS total_delivered, COALESCE(earnings_today, 0.00) AS earnings_today, COALESCE(rating, 5.00) AS rating, avatar_url FROM riders ORDER BY id ASC")->fetchAll();

        // Upsert sellers into DELIVERYFOOD
        $stS = $db->prepare("
            INSERT INTO `$sellerTbl` (`seller_id`, `stall_name`, `owner_name`, `email`, `password_hash`, `phone`, `campus_location`, `is_open`, `operating_hours`, `avatar_url`)
            VALUES (:sid, :sn, :on, :em, :pw, :ph, :loc, :open, :hrs, :av)
            ON DUPLICATE KEY UPDATE
                `stall_name` = VALUES(`stall_name`),
                `owner_name` = VALUES(`owner_name`),
                `email` = VALUES(`email`),
                `phone` = VALUES(`phone`),
                `campus_location` = VALUES(`campus_location`),
                `is_open` = VALUES(`is_open`),
                `operating_hours` = VALUES(`operating_hours`),
                `avatar_url` = VALUES(`avatar_url`)
        ");
        foreach ($sellers as $s) {
            $sid = 'S' . str_pad((string)$s['id'], 2, '0', STR_PAD_LEFT);
            $stS->execute([
                'sid' => $sid,
                'sn'  => $s['stall_name'],
                'on'  => $s['owner_name'],
                'em'  => $s['email'],
                'pw'  => $s['password_hash'] ?: '',
                'ph'  => $s['phone'],
                'loc' => $s['campus_location'] ?: 'Main Campus',
                'open'=> $s['is_open'] ? 1 : 0,
                'hrs' => $s['operating_hours'],
                'av'  => $s['avatar_url'],
            ]);
        }

        // Upsert riders into DELIVERYFOOD
        $stR = $db->prepare("
            INSERT INTO `$riderTbl` (`rider_id`, `rider_name`, `email`, `phone`, `vehicle_type`, `vehicle_plate`, `is_online`, `current_zone`, `total_delivered`, `earnings_today`, `rating`, `avatar_url`)
            VALUES (:rid, :rn, :em, :ph, :vt, :vp, :onl, :zn, :td, :et, :rt, :av)
            ON DUPLICATE KEY UPDATE
                `rider_name` = VALUES(`rider_name`),
                `email` = VALUES(`email`),
                `phone` = VALUES(`phone`),
                `vehicle_type` = VALUES(`vehicle_type`),
                `vehicle_plate` = VALUES(`vehicle_plate`),
                `is_online` = VALUES(`is_online`),
                `current_zone` = VALUES(`current_zone`),
                `total_delivered` = VALUES(`total_delivered`),
                `earnings_today` = VALUES(`earnings_today`),
                `rating` = VALUES(`rating`),
                `avatar_url` = VALUES(`avatar_url`)
        ");
        foreach ($riders as $r) {
            $rid = 'R' . str_pad((string)$r['id'], 2, '0', STR_PAD_LEFT);
            $stR->execute([
                'rid' => $rid,
                'rn'  => $r['rider_name'],
                'em'  => $r['email'],
                'ph'  => $r['phone'],
                'vt'  => $r['vehicle_type'] ?: 'Motorcycle',
                'vp'  => $r['vehicle_plate'] ?: '',
                'onl' => $r['is_online'] ? 1 : 0,
                'zn'  => $r['current_zone'] ?: 'Main Campus',
                'td'  => (int)$r['total_delivered'],
                'et'  => (float)$r['earnings_today'],
                'rt'  => (float)$r['rating'],
                'av'  => $r['avatar_url'],
            ]);
        }

        return [
            'success' => true,
            'synced' => count($sellers) . ' sellers, ' . count($riders) . ' riders'
        ];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================================================
// NODE 2: project_db (MySQL 8 @ 10.242.97.70) -> `promos`, `promo_items`
// ============================================================================
function syncProjectDbNode(?PDO $pg = null): array {
    $nodes = getDbNodesConfig();
    $node = $nodes['project_db_mysql'] ?? null;
    if (!$node || empty($node['enabled'])) {
        return ['success' => false, 'skipped' => true, 'error' => 'Node disabled'];
    }
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['success' => false, 'error' => 'Master PostgreSQL unavailable'];

    try {
        $db = connectMysqlNode($node);
        $promos = $pg->query("SELECT promo_id, seller_id, promo_name, discount_value, to_char(start_date, 'YYYY-MM-DD') AS start_date, to_char(end_date, 'YYYY-MM-DD') AS end_date, COALESCE(is_active, true) AS is_active FROM promos ORDER BY promo_id ASC")->fetchAll();
        $items  = $pg->query("SELECT promo_id, menu_item_id FROM promo_items ORDER BY promo_id, menu_item_id")->fetchAll();

        $db->beginTransaction();
        $db->exec("DELETE FROM `promo_items`");

        // Remove promos deleted from master
        $validIds = array_map(fn($p) => $p['promo_id'], $promos);
        if (empty($validIds)) {
            $db->exec("DELETE FROM `promos`");
        } else {
            $placeholders = implode(',', array_fill(0, count($validIds), '?'));
            $stDel = $db->prepare("DELETE FROM `promos` WHERE `promo_id` NOT IN ($placeholders)");
            $stDel->execute($validIds);
        }

        $stP = $db->prepare("
            INSERT INTO `promos` (`promo_id`, `seller_id`, `promo_name`, `discount_value`, `start_date`, `end_date`, `is_active`)
            VALUES (:pid, :sid, :nm, :val, :sd, :ed, :act)
            ON DUPLICATE KEY UPDATE
                `seller_id` = VALUES(`seller_id`),
                `promo_name` = VALUES(`promo_name`),
                `discount_value` = VALUES(`discount_value`),
                `start_date` = VALUES(`start_date`),
                `end_date` = VALUES(`end_date`),
                `is_active` = VALUES(`is_active`)
        ");
        foreach ($promos as $p) {
            $stP->execute([
                'pid' => $p['promo_id'],
                'sid' => (int)$p['seller_id'],
                'nm'  => $p['promo_name'],
                'val' => (float)$p['discount_value'],
                'sd'  => $p['start_date'],
                'ed'  => $p['end_date'],
                'act' => $p['is_active'] ? 1 : 0,
            ]);
        }

        $stI = $db->prepare("INSERT IGNORE INTO `promo_items` (`promo_id`, `menu_item_id`) VALUES (:pid, :mid)");
        foreach ($items as $it) {
            $stI->execute(['pid' => $it['promo_id'], 'mid' => (int)$it['menu_item_id']]);
        }
        $db->commit();

        return [
            'success' => true,
            'synced' => count($promos) . ' promos, ' . count($items) . ' promo_items'
        ];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================================================
// NODE 3: food_delivery_system (MySQL 8 @ 10.242.97.71) -> `users`, `menu_items`
// ============================================================================
function syncFoodDeliveryNode(?PDO $pg = null): array {
    $nodes = getDbNodesConfig();
    $node = $nodes['food_delivery_mysql'] ?? null;
    if (!$node || empty($node['enabled'])) {
        return ['success' => false, 'skipped' => true, 'error' => 'Node disabled'];
    }
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['success' => false, 'error' => 'Master PostgreSQL unavailable'];

    try {
        $db = connectMysqlNode($node);
        $tables = array_map('strtolower', $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN));
        $syncedParts = [];

        if (in_array('users', $tables, true)) {
            $users = $pg->query("SELECT id, username, email, password_hash, full_name, role, matric_number, phone, avatar_url FROM users WHERE lower(COALESCE(role, 'student')) IN ('student', 'customer', 'pelajar') ORDER BY id ASC")->fetchAll();
            // Remove non-customer rows from remote `users` so it stays customers-only too
            $db->exec("DELETE FROM `users` WHERE lower(COALESCE(`role`, 'student')) NOT IN ('student', 'customer', 'pelajar')");
            $stU = $db->prepare("
                INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`, `matric_number`, `phone`, `avatar_url`)
                VALUES (:id, :u, :e, :p, :fn, :r, :m, :ph, :av)
                ON DUPLICATE KEY UPDATE
                    `username` = VALUES(`username`),
                    `email` = VALUES(`email`),
                    `full_name` = VALUES(`full_name`),
                    `role` = VALUES(`role`),
                    `matric_number` = VALUES(`matric_number`),
                    `phone` = VALUES(`phone`),
                    `avatar_url` = VALUES(`avatar_url`)
            ");
            foreach ($users as $u) {
                $stU->execute([
                    'id' => (int)$u['id'], 'u' => $u['username'], 'e' => $u['email'],
                    'p'  => $u['password_hash'] ?: '', 'fn' => $u['full_name'],
                    'r'  => $u['role'] ?: 'Student', 'm' => $u['matric_number'],
                    'ph' => $u['phone'], 'av' => $u['avatar_url']
                ]);
            }
            $syncedParts[] = count($users) . ' users';
        }

        if (in_array('menu_items', $tables, true)) {
            $menus = $pg->query("SELECT id, seller_id, name, category, price, prep_mins, badge, description, COALESCE(is_available, true) AS is_available, COALESCE(stock_quantity, 50) AS stock_quantity, image_url FROM menu_items ORDER BY id ASC")->fetchAll();
            $stM = $db->prepare("
                INSERT INTO `menu_items` (`id`, `seller_id`, `name`, `category`, `price`, `prep_mins`, `badge`, `description`, `is_available`, `stock_quantity`, `image_url`)
                VALUES (:id, :sid, :nm, :cat, :pr, :pm, :bg, :ds, :av, :sq, :img)
                ON DUPLICATE KEY UPDATE
                    `seller_id` = VALUES(`seller_id`),
                    `name` = VALUES(`name`),
                    `category` = VALUES(`category`),
                    `price` = VALUES(`price`),
                    `prep_mins` = VALUES(`prep_mins`),
                    `badge` = VALUES(`badge`),
                    `description` = VALUES(`description`),
                    `is_available` = VALUES(`is_available`),
                    `stock_quantity` = VALUES(`stock_quantity`),
                    `image_url` = VALUES(`image_url`)
            ");
            foreach ($menus as $m) {
                $stM->execute([
                    'id' => (int)$m['id'], 'sid' => (int)$m['seller_id'], 'nm' => $m['name'],
                    'cat' => $m['category'] ?: 'local', 'pr' => (float)$m['price'],
                    'pm' => (int)$m['prep_mins'], 'bg' => $m['badge'], 'ds' => $m['description'],
                    'av' => $m['is_available'] ? 1 : 0, 'sq' => (int)$m['stock_quantity'], 'img' => $m['image_url']
                ]);
            }
            $syncedParts[] = count($menus) . ' menu_items';
        }

        return [
            'success' => true,
            'synced' => $syncedParts ? implode(', ', $syncedParts) : 'Connected (tables: ' . implode(', ', $tables) . ')'
        ];
    } catch (Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================================================
// NODE 4: DB_orderfood (MS SQL Server @ 10.242.97.69) -> `orders`, `order_items`
// ============================================================================
function syncOrderFoodNode(?PDO $pg = null): array {
    $nodes = getDbNodesConfig();
    $node = $nodes['orderfood_mssql'] ?? null;
    if (!$node || empty($node['enabled'])) {
        return ['success' => false, 'skipped' => true, 'error' => 'Node disabled'];
    }
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['success' => false, 'error' => 'Master PostgreSQL unavailable'];

    $orders = $pg->query("SELECT id, order_code, user_id, seller_id, order_type, delivery_spot, delivery_note, total_amount, status, payment_method, to_char(created_at, 'YYYY-MM-DD HH24:MI:SS') AS created_at, rider_id, COALESCE(delivery_fee, 2.00) AS delivery_fee, customer_name, items_summary, stall_label FROM orders ORDER BY id ASC")->fetchAll();
    $items  = $pg->query("SELECT id, order_id, menu_item_id, item_name, COALESCE(quantity, 1) AS quantity, unit_price, special_notes FROM order_items ORDER BY id ASC")->fetchAll();

    $q = fn($v) => ($v === null) ? 'NULL' : ("N'" . str_replace("'", "''", (string)$v) . "'");

    // Build idempotent T-SQL MERGE batch for `orders` & `order_items`
    $sql = "IF OBJECT_ID('dbo.orders','U') IS NOT NULL BEGIN\n";
    foreach ($orders as $o) {
        $id = (int)$o['id'];
        $uid = $o['user_id'] !== null ? (int)$o['user_id'] : 'NULL';
        $sid = $o['seller_id'] !== null ? (int)$o['seller_id'] : 'NULL';
        $rid = $o['rider_id'] !== null ? (int)$o['rider_id'] : 'NULL';
        $sql .= "IF EXISTS (SELECT 1 FROM [dbo].[orders] WHERE [id] = $id) "
              . "UPDATE [dbo].[orders] SET [status]=" . $q($o['status']) . ", [rider_id]=$rid, [total_amount]=" . (float)$o['total_amount'] . " WHERE [id]=$id; "
              . "ELSE BEGIN SET IDENTITY_INSERT [dbo].[orders] ON; "
              . "INSERT INTO [dbo].[orders] ([id],[order_code],[user_id],[seller_id],[order_type],[delivery_spot],[delivery_note],[total_amount],[status],[payment_method],[created_at],[rider_id],[delivery_fee],[customer_name],[items_summary],[stall_label]) "
              . "VALUES ($id," . $q($o['order_code']) . ",$uid,$sid," . $q($o['order_type']) . "," . $q($o['delivery_spot']) . "," . $q($o['delivery_note']) . "," . (float)$o['total_amount'] . "," . $q($o['status']) . "," . $q($o['payment_method']) . "," . $q($o['created_at']) . ",$rid," . (float)$o['delivery_fee'] . "," . $q($o['customer_name']) . "," . $q($o['items_summary']) . "," . $q($o['stall_label']) . "); "
              . "SET IDENTITY_INSERT [dbo].[orders] OFF; END\n";
    }
    $sql .= "END\n";

    $sql .= "IF OBJECT_ID('dbo.order_items','U') IS NOT NULL BEGIN\n";
    foreach ($items as $it) {
        $id = (int)$it['id'];
        $oid = $it['order_id'] !== null ? (int)$it['order_id'] : 'NULL';
        $mid = $it['menu_item_id'] !== null ? (int)$it['menu_item_id'] : 'NULL';
        $sql .= "IF NOT EXISTS (SELECT 1 FROM [dbo].[order_items] WHERE [id] = $id) BEGIN "
              . "SET IDENTITY_INSERT [dbo].[order_items] ON; "
              . "INSERT INTO [dbo].[order_items] ([id],[order_id],[menu_item_id],[item_name],[quantity],[unit_price],[special_notes]) "
              . "VALUES ($id,$oid,$mid," . $q($it['item_name']) . "," . (int)$it['quantity'] . "," . (float)$it['unit_price'] . "," . $q($it['special_notes']) . "); "
              . "SET IDENTITY_INSERT [dbo].[order_items] OFF; END\n";
    }
    $sql .= "END\n";

    try {
        $pdoOdbc = connectMssqlOdbc($node);
        if ($pdoOdbc) {
            $pdoOdbc->exec($sql);
            return ['success' => true, 'synced' => count($orders) . ' orders, ' . count($items) . ' order_items'];
        }
    } catch (Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }

    $res = runMssqlDotNetScript($node, $sql, false);
    if (!empty($res['ok'])) {
        return ['success' => true, 'synced' => count($orders) . ' orders, ' . count($items) . ' order_items'];
    }
    return ['success' => false, 'error' => $res['error'] ?? 'SQL Server sync failed'];
}

// ============================================================================
// CHECK LIVE HEALTH, TABLES & ROW COUNTS OF ALL 5 NODES
// ============================================================================
function inspectAllDistributedNodes(): array {
    $nodes = getDbNodesConfig();
    $results = [];

    foreach ($nodes as $key => $node) {
        $t0 = microtime(true);
        $entry = [
            'key'      => $key,
            'label'    => $node['label'],
            'owner'    => $node['owner'],
            'driver'   => $node['driver'],
            'host'     => $node['host'],
            'port'     => $node['port'],
            'dbname'   => $node['dbname'],
            'user'     => $node['user'],
            'online'   => false,
            'latency_ms' => 0,
            'tables'   => [],
            'error'    => null
        ];

        try {
            if ($node['driver'] === 'pgsql') {
                $pdo = getMasterPgPdo();
                if (!$pdo) throw new RuntimeException('Cannot connect to local PostgreSQL');
                $tbls = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tbls as $t) {
                    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM \"$t\"")->fetchColumn();
                    $entry['tables'][] = ['name' => $t, 'rows' => $cnt];
                }
                $entry['online'] = true;
            } elseif ($node['driver'] === 'mysql' || $node['driver'] === 'mariadb') {
                $pdo = connectMysqlNode($node);
                $tbls = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tbls as $t) {
                    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
                    $entry['tables'][] = ['name' => $t, 'rows' => $cnt];
                }
                $entry['online'] = true;
            } elseif ($node['driver'] === 'sqlsrv') {
                $pdo = connectMssqlOdbc($node);
                if ($pdo) {
                    $tbls = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($tbls as $t) {
                        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM [dbo].[$t]")->fetchColumn();
                        $entry['tables'][] = ['name' => $t, 'rows' => $cnt];
                    }
                    $entry['online'] = true;
                } else {
                    $sql = "SELECT t.name AS tbl, SUM(p.rows) AS row_cnt FROM sys.tables t JOIN sys.partitions p ON t.object_id = p.object_id WHERE p.index_id IN (0,1) GROUP BY t.name ORDER BY t.name";
                    $res = runMssqlDotNetScript($node, $sql, true);
                    if (!empty($res['ok'])) {
                        foreach ($res['rows'] ?? [] as $r) {
                            $entry['tables'][] = ['name' => $r['tbl'], 'rows' => (int)$r['row_cnt']];
                        }
                        $entry['online'] = true;
                    } else {
                        throw new RuntimeException($res['error'] ?? 'SQL Server login failed');
                    }
                }
            }
        } catch (Throwable $e) {
            $entry['error'] = $e->getMessage();
        }

        $entry['latency_ms'] = (int)round((microtime(true) - $t0) * 1000);
        $results[] = $entry;
    }

    // Attach Master-vs-Remote Drift Comparison & Pending Outbox counts
    $pg = getMasterPgPdo();
    $masterCounts = [];
    $outboxCounts = [];
    if ($pg) {
        ensureSyncTelemetryTables($pg);
        foreach ($results as $r) {
            if ($r['key'] === 'unifood_pg' && !empty($r['tables'])) {
                foreach ($r['tables'] as $t) {
                    $masterCounts[strtolower($t['name'])] = (int)$t['rows'];
                }
            }
        }
        try {
            $obRows = $pg->query("SELECT node_key, COUNT(*) AS cnt FROM sync_outbox WHERE status = 'pending' GROUP BY node_key")->fetchAll();
            foreach ($obRows as $obr) {
                $outboxCounts[$obr['node_key']] = (int)$obr['cnt'];
            }
        } catch (Throwable $e) {}
    }

    $nodeTableMap = [
        'deliveryfood_mariadb' => ['seller' => 'sellers', 'sellers' => 'sellers', 'rider' => 'riders', 'riders' => 'riders'],
        'project_db_mysql'     => ['promos' => 'promos', 'promo' => 'promos', 'promo_items' => 'promo_items', 'promo_item' => 'promo_items'],
        'food_delivery_mysql'  => ['users' => 'users', 'customer' => 'users', 'menu_items' => 'menu_items', 'food' => 'menu_items'],
        'orderfood_mssql'      => ['orders' => 'orders', 'order' => 'orders', 'order_items' => 'order_items', 'order_food' => 'order_items'],
    ];

    foreach ($results as &$entry) {
        $k = $entry['key'];
        $entry['pending_outbox'] = $outboxCounts[$k] ?? 0;
        $entry['drift'] = [];
        if ($k === 'unifood_pg') {
            $entry['sync_state'] = 'master';
            continue;
        }
        if (!$entry['online']) {
            $entry['sync_state'] = $entry['pending_outbox'] > 0 ? 'queued' : 'offline';
            continue;
        }
        $hasDrift = false;
        $map = $nodeTableMap[$k] ?? [];
        foreach ($entry['tables'] as $t) {
            $tLow = strtolower($t['name']);
            if (isset($map[$tLow])) {
                $mTbl = $map[$tLow];
                $mCnt = $masterCounts[$mTbl] ?? 0;
                $rCnt = (int)$t['rows'];
                $diff = $mCnt - $rCnt;
                if ($diff !== 0) $hasDrift = true;
                $entry['drift'][] = [
                    'remote_table' => $t['name'],
                    'master_table' => $mTbl,
                    'master_rows'  => $mCnt,
                    'remote_rows'  => $rCnt,
                    'diff'         => $diff
                ];
            }
        }
        $entry['sync_state'] = $hasDrift ? 'drift' : 'synced';
    }
    unset($entry);

    return $results;
}

// ============================================================================
// TELEMETRY, TRANSACTIONAL OUTBOX & BI-DIRECTIONAL PULL ENGINE
// ============================================================================
function ensureSyncTelemetryTables(PDO $pg): void {
    try {
        $pg->exec("
            CREATE TABLE IF NOT EXISTS sync_logs (
                id SERIAL PRIMARY KEY,
                node_key VARCHAR(60) NOT NULL,
                direction VARCHAR(16) NOT NULL DEFAULT 'push',
                status VARCHAR(20) NOT NULL,
                synced_summary TEXT,
                error_message TEXT,
                latency_ms INTEGER NOT NULL DEFAULT 0,
                triggered_by VARCHAR(60) NOT NULL DEFAULT 'system',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS sync_outbox (
                id SERIAL PRIMARY KEY,
                node_key VARCHAR(60) NOT NULL,
                event_type VARCHAR(60) NOT NULL,
                payload_summary TEXT,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                attempts INTEGER NOT NULL DEFAULT 1,
                last_error TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                synced_at TIMESTAMP
            );
        ");
    } catch (Throwable $e) {}
}

function logSyncEvent(PDO $pg, string $nodeKey, string $direction, bool $ok, string $summary, ?string $error, int $latencyMs, string $trigger = 'system'): void {
    ensureSyncTelemetryTables($pg);
    try {
        $pg->prepare("
            INSERT INTO sync_logs (node_key, direction, status, synced_summary, error_message, latency_ms, triggered_by)
            VALUES (:nk, :dir, :st, :sum, :err, :ms, :tr)
        ")->execute([
            'nk'  => $nodeKey,
            'dir' => $direction,
            'st'  => $ok ? 'success' : 'failed',
            'sum' => $summary,
            'err' => $error ? mb_substr($error, 0, 500) : null,
            'ms'  => $latencyMs,
            'tr'  => $trigger
        ]);
    } catch (Throwable $e) {}
}

function queueSyncOutbox(PDO $pg, string $nodeKey, string $eventType, string $summary, string $error): void {
    ensureSyncTelemetryTables($pg);
    try {
        // Coalesce duplicate pending events for the same node & event_type
        $stChk = $pg->prepare("SELECT id FROM sync_outbox WHERE node_key = :nk AND event_type = :ev AND status = 'pending' ORDER BY id DESC LIMIT 1");
        $stChk->execute(['nk' => $nodeKey, 'ev' => $eventType]);
        $existingId = $stChk->fetchColumn();
        if ($existingId) {
            $pg->prepare("UPDATE sync_outbox SET payload_summary = :sum, attempts = attempts + 1, last_error = :err, created_at = CURRENT_TIMESTAMP WHERE id = :id")
                ->execute(['sum' => $summary, 'err' => mb_substr($error, 0, 400), 'id' => (int)$existingId]);
        } else {
            $pg->prepare("INSERT INTO sync_outbox (node_key, event_type, payload_summary, status, attempts, last_error) VALUES (:nk, :ev, :sum, 'pending', 1, :err)")
                ->execute(['nk' => $nodeKey, 'ev' => $eventType, 'sum' => $summary, 'err' => mb_substr($error, 0, 400)]);
        }
    } catch (Throwable $e) {}
}

/**
 * Unified Push Wrapper: pushes to target node, writes audit log, and auto-queues into
 * transactional `sync_outbox` if remote friend PC is offline (or clears pending outbox on success).
 */
function dispatchNodeSync(string $nodeKey, string $trigger = 'system', string $eventSummary = '', ?PDO $pg = null): array {
    $pg = $pg ?: getMasterPgPdo();
    $t0 = microtime(true);
    $res = match ($nodeKey) {
        'deliveryfood_mariadb' => syncDeliveryFoodNode($pg),
        'project_db_mysql'     => syncProjectDbNode($pg),
        'food_delivery_mysql'  => syncFoodDeliveryNode($pg),
        'orderfood_mssql'      => syncOrderFoodNode($pg),
        default                => ['success' => false, 'error' => 'Unknown node key']
    };
    $ms = (int)round((microtime(true) - $t0) * 1000);

    if ($pg) {
        $ok = !empty($res['success']);
        $sum = $ok ? (string)($res['synced'] ?? 'Synced') : ($eventSummary !== '' ? $eventSummary : 'Push failed');
        logSyncEvent($pg, $nodeKey, 'push', $ok, $sum, $ok ? null : (string)($res['error'] ?? 'Offline'), $ms, $trigger);
        if ($ok) {
            try {
                $pg->prepare("UPDATE sync_outbox SET status = 'synced', synced_at = CURRENT_TIMESTAMP WHERE node_key = :nk AND status = 'pending'")
                    ->execute(['nk' => $nodeKey]);
            } catch (Throwable $e) {}
        } else {
            queueSyncOutbox($pg, $nodeKey, $trigger, $eventSummary !== '' ? $eventSummary : ('Pending sync for ' . $nodeKey), (string)($res['error'] ?? 'Node unreachable'));
        }
    }
    $res['latency_ms'] = $ms;
    return $res;
}

function flushSyncOutbox(?PDO $pg = null): array {
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['success' => false, 'error' => 'Master PostgreSQL unavailable'];
    ensureSyncTelemetryTables($pg);

    $pendingNodes = $pg->query("SELECT DISTINCT node_key FROM sync_outbox WHERE status = 'pending'")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($pendingNodes)) {
        return ['success' => true, 'flushed' => 0, 'message' => 'Outbox is already empty — all nodes caught up.', 'results' => []];
    }

    $results = [];
    $syncedNodes = 0;
    foreach ($pendingNodes as $nk) {
        $r = dispatchNodeSync((string)$nk, 'outbox_retry', 'Outbox replay', $pg);
        $results[$nk] = $r;
        if (!empty($r['success'])) $syncedNodes++;
    }
    return [
        'success' => true,
        'flushed' => $syncedNodes,
        'total_attempted' => count($pendingNodes),
        'results' => $results
    ];
}

// ============================================================================
// BI-DIRECTIONAL PULL: INGEST UPDATES FROM FRIENDS' NODES -> MASTER POSTGRESQL
// ============================================================================
function pullFromRemoteNode(string $nodeKey, ?PDO $pg = null): array {
    $pg = $pg ?: getMasterPgPdo();
    $node = getDbNodesConfig()[$nodeKey] ?? null;
    if (!$pg || !$node || empty($node['enabled'])) {
        return ['success' => false, 'error' => 'Node disabled or Master DB offline'];
    }
    $t0 = microtime(true);
    try {
        $pulledSummary = '';
        if ($nodeKey === 'deliveryfood_mariadb') {
            $my = connectMysqlNode($node);
            $tables = $my->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $sellerTbl = in_array('seller', $tables, true) ? 'seller' : (in_array('sellers', $tables, true) ? 'sellers' : null);
            $riderTbl  = in_array('rider', $tables, true) ? 'rider' : (in_array('riders', $tables, true) ? 'riders' : null);
            $sCnt = 0; $rCnt = 0;
            if ($sellerTbl) {
                $stUpd = $pg->prepare("UPDATE sellers SET is_open = :o, operating_hours = COALESCE(:oh, operating_hours) WHERE lower(email) = lower(:em)");
                foreach ($my->query("SELECT email, is_open, operating_hours FROM `$sellerTbl`")->fetchAll() as $sr) {
                    if (!empty($sr['email'])) {
                        $stUpd->execute(['o' => !empty($sr['is_open']) ? 'true' : 'false', 'oh' => $sr['operating_hours'] ?? null, 'em' => $sr['email']]);
                        $sCnt += $stUpd->rowCount();
                    }
                }
            }
            if ($riderTbl) {
                $stUpdR = $pg->prepare("UPDATE riders SET is_online = :on, current_zone = COALESCE(:z, current_zone) WHERE lower(email) = lower(:em)");
                foreach ($my->query("SELECT email, is_online, current_zone FROM `$riderTbl`")->fetchAll() as $rr) {
                    if (!empty($rr['email'])) {
                        $stUpdR->execute(['on' => !empty($rr['is_online']) ? 'true' : 'false', 'z' => $rr['current_zone'] ?? null, 'em' => $rr['email']]);
                        $rCnt += $stUpdR->rowCount();
                    }
                }
            }
            $pulledSummary = "Pulled $sCnt seller updates, $rCnt rider updates";
        } elseif ($nodeKey === 'project_db_mysql') {
            $my = connectMysqlNode($node);
            $tables = $my->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $pCnt = 0;
            if (in_array('promos', $tables, true)) {
                $stIns = $pg->prepare("
                    INSERT INTO promos (promo_id, seller_id, promo_name, discount_value, start_date, end_date, is_active)
                    VALUES (:pid, :sid, :pn, :dv, :sd, :ed, :act)
                    ON CONFLICT (promo_id) DO UPDATE SET
                        promo_name = EXCLUDED.promo_name,
                        discount_value = EXCLUDED.discount_value,
                        is_active = EXCLUDED.is_active
                ");
                foreach ($my->query("SELECT promo_id, seller_id, promo_name, discount_value, start_date, end_date, is_active FROM `promos`")->fetchAll() as $pr) {
                    if (empty($pr['promo_id'])) continue;
                    $stIns->execute([
                        'pid' => $pr['promo_id'],
                        'sid' => max(1, (int)($pr['seller_id'] ?? 1)),
                        'pn'  => $pr['promo_name'] ?: $pr['promo_id'],
                        'dv'  => (float)($pr['discount_value'] ?? 1.00),
                        'sd'  => $pr['start_date'] ?: date('Y-m-d'),
                        'ed'  => $pr['end_date'] ?: date('Y-m-d', strtotime('+30 days')),
                        'act' => !empty($pr['is_active']) ? 'true' : 'false'
                    ]);
                    $pCnt++;
                }
            }
            $pulledSummary = "Merged $pCnt promos from project_db";
        } elseif ($nodeKey === 'food_delivery_mysql') {
            $my = connectMysqlNode($node);
            $tables = $my->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $mCnt = 0;
            if (in_array('menu_items', $tables, true)) {
                $stUpd = $pg->prepare("UPDATE menu_items SET price = :p, stock_quantity = :q, is_available = :av WHERE id = :id");
                foreach ($my->query("SELECT id, price, stock_quantity, is_available FROM `menu_items`")->fetchAll() as $mr) {
                    $stUpd->execute([
                        'p'  => (float)$mr['price'],
                        'q'  => (int)$mr['stock_quantity'],
                        'av' => !empty($mr['is_available']) ? 'true' : 'false',
                        'id' => (int)$mr['id']
                    ]);
                    $mCnt += $stUpd->rowCount();
                }
            }
            $pulledSummary = "Synced $mCnt menu item updates from food_delivery_system";
        } elseif ($nodeKey === 'orderfood_mssql') {
            $sql = "IF OBJECT_ID('dbo.orders','U') IS NOT NULL SELECT order_code, status FROM [dbo].[orders]";
            $res = runMssqlDotNetScript($node, $sql, true);
            if (empty($res['ok'])) throw new RuntimeException($res['error'] ?? 'SQL Server pull failed');
            $oCnt = 0;
            $stUpd = $pg->prepare("UPDATE orders SET status = :st WHERE order_code = :oc AND status <> :st");
            foreach ($res['rows'] ?? [] as $or) {
                if (!empty($or['order_code']) && !empty($or['status'])) {
                    $stUpd->execute(['st' => $or['status'], 'oc' => $or['order_code']]);
                    $oCnt += $stUpd->rowCount();
                }
            }
            $pulledSummary = "Reconciled $oCnt order status updates from DB_orderfood";
        } else {
            return ['success' => false, 'error' => 'Unsupported node for pull'];
        }

        $ms = (int)round((microtime(true) - $t0) * 1000);
        logSyncEvent($pg, $nodeKey, 'pull', true, $pulledSummary, null, $ms, 'admin_pull');
        return ['success' => true, 'synced' => $pulledSummary, 'latency_ms' => $ms];
    } catch (Throwable $e) {
        $ms = (int)round((microtime(true) - $t0) * 1000);
        logSyncEvent($pg, $nodeKey, 'pull', false, 'Pull failed', $e->getMessage(), $ms, 'admin_pull');
        return ['success' => false, 'error' => $e->getMessage(), 'latency_ms' => $ms];
    }
}

function getSyncTelemetry(?PDO $pg = null): array {
    $pg = $pg ?: getMasterPgPdo();
    if (!$pg) return ['logs' => [], 'outbox' => []];
    ensureSyncTelemetryTables($pg);
    $logs = $pg->query("
        SELECT id, node_key, direction, status, COALESCE(synced_summary, '') AS synced_summary,
               COALESCE(error_message, '') AS error_message, latency_ms, triggered_by,
               to_char(created_at, 'DD Mon · HH12:MI:SS AM') AS created_fmt
        FROM sync_logs
        ORDER BY id DESC
        LIMIT 40
    ")->fetchAll();
    $outbox = $pg->query("
        SELECT id, node_key, event_type, COALESCE(payload_summary, '') AS payload_summary,
               status, attempts, COALESCE(last_error, '') AS last_error,
               to_char(created_at, 'DD Mon · HH12:MI AM') AS created_fmt,
               to_char(synced_at, 'DD Mon · HH12:MI AM') AS synced_fmt
        FROM sync_outbox
        ORDER BY CASE WHEN status = 'pending' THEN 0 ELSE 1 END, id DESC
        LIMIT 30
    ")->fetchAll();
    return ['logs' => $logs, 'outbox' => $outbox];
}

function syncAllDistributedNodes(?PDO $pg = null, string $trigger = 'admin_sync_all'): array {
    $pg = $pg ?: getMasterPgPdo();
    return [
        'deliveryfood_mariadb' => dispatchNodeSync('deliveryfood_mariadb', $trigger, 'Full sellers & riders push', $pg),
        'project_db_mysql'     => dispatchNodeSync('project_db_mysql', $trigger, 'Full promos & promo_items push', $pg),
        'food_delivery_mysql'  => dispatchNodeSync('food_delivery_mysql', $trigger, 'Full users & menu_items push', $pg),
        'orderfood_mssql'      => dispatchNodeSync('orderfood_mssql', $trigger, 'Full orders & order_items push', $pg),
    ];
}

function pullAllDistributedNodes(?PDO $pg = null): array {
    $pg = $pg ?: getMasterPgPdo();
    return [
        'deliveryfood_mariadb' => pullFromRemoteNode('deliveryfood_mariadb', $pg),
        'project_db_mysql'     => pullFromRemoteNode('project_db_mysql', $pg),
        'food_delivery_mysql'  => pullFromRemoteNode('food_delivery_mysql', $pg),
        'orderfood_mssql'      => pullFromRemoteNode('orderfood_mssql', $pg),
    ];
}
