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
        CREATE TABLE IF NOT EXISTS order_messages (
            id SERIAL PRIMARY KEY,
            order_code VARCHAR(50) NOT NULL,
            sender_role VARCHAR(30) NOT NULL,
            sender_name VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");
} catch (Throwable $e) {
    // Handled gracefully
}

$action = $_REQUEST['action'] ?? 'list';

// 1. LIST CHAT MESSAGES FOR AN ORDER
if ($action === 'list') {
    $orderCode = trim($_REQUEST['order_code'] ?? '');
    if ($orderCode === '' || !$pdo) {
        echo json_encode(['success' => true, 'order_code' => $orderCode, 'messages' => []]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, order_code, sender_role, sender_name, message,
                   to_char(created_at, 'HH12:MI AM') AS formatted_time
            FROM order_messages
            WHERE order_code = :code
            ORDER BY id ASC
        ");
        $stmt->execute(['code' => $orderCode]);
        $messages = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'order_code' => $orderCode,
            'messages' => $messages
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// 2. SEND A CHAT MESSAGE
if ($action === 'send') {
    $orderCode = trim($_POST['order_code'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $rawRole = strtolower(trim($_POST['sender_role'] ?? ($_SESSION['role'] ?? 'student')));
    if (strpos($rawRole, 'admin') !== false) {
        $senderRole = 'admin';
    } elseif (strpos($rawRole, 'rider') !== false || strpos($rawRole, 'runner') !== false) {
        $senderRole = 'rider';
    } else {
        $senderRole = 'student';
    }
    $senderName = trim($_POST['sender_name'] ?? ($_SESSION['full_name'] ?? ($senderRole === 'rider' ? 'Campus Runner' : 'Campus Customer')));

    if ($orderCode === '' || $message === '') {
        echo json_encode(['success' => false, 'error' => 'Please enter a message.']);
        exit;
    }

    if (!$pdo) {
        echo json_encode(['success' => false, 'error' => 'Database connection unavailable.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO order_messages (order_code, sender_role, sender_name, message)
            VALUES (:code, :role, :name, :msg)
            RETURNING id, order_code, sender_role, sender_name, message, to_char(created_at, 'HH12:MI AM') AS formatted_time
        ");
        $stmt->execute([
            'code' => $orderCode,
            'role' => $senderRole,
            'name' => $senderName,
            'msg' => $message
        ]);
        $newMsg = $stmt->fetch();

        echo json_encode([
            'success' => true,
            'message' => $newMsg
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}
