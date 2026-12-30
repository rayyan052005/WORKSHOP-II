<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_api_auth(['admin', 'superadmin']);

require_once __DIR__ . '/db_sync.php';

$action = $_REQUEST['action'] ?? 'status';

if ($action === 'status') {
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => true,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'sync_all') {
    $report = syncAllDistributedNodes(null, 'admin_sync_all');
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => true,
        'report' => $report,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'pull_all') {
    $report = pullAllDistributedNodes();
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => true,
        'report' => $report,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'sync_node') {
    $key = trim($_POST['node_key'] ?? '');
    $res = dispatchNodeSync($key, 'admin_single_push', 'Manual single-node push');
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => !empty($res['success']),
        'result' => $res,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'pull_node') {
    $key = trim($_POST['node_key'] ?? '');
    $res = pullFromRemoteNode($key);
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => !empty($res['success']),
        'result' => $res,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'flush_outbox') {
    $res = flushSyncOutbox();
    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => !empty($res['success']),
        'result' => $res,
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

if ($action === 'update_node') {
    $key = trim($_POST['node_key'] ?? '');
    $nodes = getDbNodesConfig();
    if (!isset($nodes[$key]) || $key === 'unifood_pg') {
        echo json_encode(['success' => false, 'error' => 'Invalid remote node key.']);
        exit;
    }

    $nodes[$key]['host']   = trim($_POST['host'] ?? $nodes[$key]['host']);
    $nodes[$key]['port']   = (int)($_POST['port'] ?? $nodes[$key]['port']);
    $nodes[$key]['dbname'] = trim($_POST['dbname'] ?? $nodes[$key]['dbname']);
    $nodes[$key]['user']   = trim($_POST['user'] ?? $nodes[$key]['user']);
    if (isset($_POST['pass']) && $_POST['pass'] !== '__KEEP__') {
        $nodes[$key]['pass'] = $_POST['pass'];
    }

    $guardHeader = "<?php\nif (PHP_SAPI !== 'cli' && realpath(\$_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {\n    http_response_code(403);\n    exit('Forbidden');\n}\nreturn ";
    $export = $guardHeader . var_export($nodes, true) . ";\n";
    @file_put_contents(__DIR__ . '/db_nodes_config.local.php', $export);

    $telemetry = getSyncTelemetry();
    echo json_encode([
        'success' => true,
        'message' => 'Node credentials saved and connection re-tested!',
        'nodes' => inspectAllDistributedNodes(),
        'logs' => $telemetry['logs'],
        'outbox' => $telemetry['outbox']
    ]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
