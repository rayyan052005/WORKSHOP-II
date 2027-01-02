<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * UniFood Stripe Malaysia Configuration (FPX Online Banking, Cards, GrabPay)
 *
 * Resolution priority:
 *   1. Environment variables (Render / Cloud: STRIPE_SECRET_KEY, STRIPE_PUBLISHABLE_KEY, STRIPE_WEBHOOK_SECRET)
 *   2. Local gitignored override (stripe_config.local.php)
 *   3. PostgreSQL `app_settings` table (configurable live by Super Admin in Admin Portal -> E-Wallets)
 */

$localStripeFile = __DIR__ . '/stripe_config.local.php';
$localStripeCfg = is_file($localStripeFile) ? (include $localStripeFile) : [];
if (!is_array($localStripeCfg)) {
    $localStripeCfg = [];
}

function unifood_load_stripe_db_settings(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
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
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(120) PRIMARY KEY,
                setting_value TEXT NOT NULL DEFAULT '',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $rows = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key LIKE 'stripe_%'")->fetchAll();
        foreach ($rows as $r) {
            $cache[(string)$r['setting_key']] = trim((string)$r['setting_value']);
        }
    } catch (Throwable $e) {
        // Ignore if DB temporarily unreachable
    }
    return $cache;
}

$envSk = trim((string)getenv('STRIPE_SECRET_KEY'));
$envPk = trim((string)getenv('STRIPE_PUBLISHABLE_KEY'));
$envWh = trim((string)getenv('STRIPE_WEBHOOK_SECRET'));
$locSk = trim((string)($localStripeCfg['secret_key'] ?? ''));
$locPk = trim((string)($localStripeCfg['publishable_key'] ?? ''));
$locWh = trim((string)($localStripeCfg['webhook_secret'] ?? ''));

$dbStripe = ($envSk === '' && $locSk === '') || ($envWh === '' && $locWh === '')
    ? unifood_load_stripe_db_settings()
    : [];

if (!defined('STRIPE_SECRET_KEY')) {
    define('STRIPE_SECRET_KEY', $envSk !== '' ? $envSk : ($locSk !== '' ? $locSk : ($dbStripe['stripe_secret_key'] ?? '')));
}
if (!defined('STRIPE_PUBLISHABLE_KEY')) {
    define('STRIPE_PUBLISHABLE_KEY', $envPk !== '' ? $envPk : ($locPk !== '' ? $locPk : ($dbStripe['stripe_publishable_key'] ?? '')));
}
if (!defined('STRIPE_WEBHOOK_SECRET')) {
    define('STRIPE_WEBHOOK_SECRET', $envWh !== '' ? $envWh : ($locWh !== '' ? $locWh : ($dbStripe['stripe_webhook_secret'] ?? '')));
}

function unifood_stripe_mode(): string {
    $sk = STRIPE_SECRET_KEY;
    if ($sk === '' || (strpos($sk, 'sk_') !== 0 && strpos($sk, 'rk_') !== 0)) {
        return 'unconfigured';
    }
    if (strpos($sk, 'sk_live_') === 0 || strpos($sk, 'rk_live_') === 0) {
        return 'live';
    }
    return 'test';
}

function unifood_stripe_is_configured(): bool {
    return unifood_stripe_mode() !== 'unconfigured';
}

function unifood_stripe_masked_key(string $k): string {
    if ($k === '') return '';
    if (strlen($k) <= 12) return '••••••••';
    return substr($k, 0, 8) . '••••••••' . substr($k, -4);
}

function unifood_base_url(): string {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $scheme . '://' . $host . $scriptDir;
}

/**
 * Native PHP cURL Stripe API caller (zero external dependencies)
 */
function unifood_stripe_request(string $method, string $endpoint, array $params = [], ?string $overrideSecretKey = null): array {
    $sk = $overrideSecretKey !== null ? trim($overrideSecretKey) : STRIPE_SECRET_KEY;
    if ($sk === '') {
        return ['ok' => false, 'http_code' => 0, 'error' => 'Stripe Secret Key is not configured yet.'];
    }

    $url = 'https://api.stripe.com/v1' . $endpoint;
    $ch = curl_init();
    $headers = [
        'Authorization: Bearer ' . $sk,
        'Stripe-Version: 2024-06-20',
    ];

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    } elseif (!empty($params)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
    }

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $errStr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno !== 0) {
        return ['ok' => false, 'http_code' => $httpCode, 'error' => 'Stripe network error: ' . $errStr];
    }

    $decoded = json_decode((string)$raw, true);
    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
        return ['ok' => true, 'http_code' => $httpCode, 'data' => $decoded];
    }

    $apiMsg = $decoded['error']['message'] ?? ('Stripe API error (HTTP ' . $httpCode . ')');
    $apiCode = $decoded['error']['code'] ?? '';
    return ['ok' => false, 'http_code' => $httpCode, 'error' => $apiMsg, 'code' => $apiCode, 'data' => $decoded];
}

/**
 * Verify Stripe webhook HMAC-SHA256 signature header
 */
function unifood_verify_stripe_signature(string $payload, string $sigHeader, string $secret, int $tolerance = 300): bool {
    if ($secret === '' || $sigHeader === '') return false;
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $sigHeader) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) continue;
        if ($kv[0] === 't') $timestamp = (int)$kv[1];
        if ($kv[0] === 'v1') $signatures[] = $kv[1];
    }
    if (!$timestamp || empty($signatures)) return false;
    if (abs(time() - $timestamp) > $tolerance) return false;

    $signedPayload = $timestamp . '.' . $payload;
    $expected = hash_hmac('sha256', $signedPayload, $secret);
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            return true;
        }
    }
    return false;
}
