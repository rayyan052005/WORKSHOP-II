<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Centralized Session Hardening & Authentication / RBAC Guard for UniFood.
 * Every protected page and API endpoint must include this file before any output or DB queries.
 */

if (!defined('UNIFOOD_SESSION_IDLE_TIMEOUT')) {
    define('UNIFOOD_SESSION_IDLE_TIMEOUT', 1800); // 30 minutes
}

function unifood_send_security_headers(bool $isJson = false): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
        }
    }
}

function unifood_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0, // Session cookie expires when browser closes
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function unifood_destroy_session(): void
{
    unifood_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    session_destroy();
}

function unifood_mark_authenticated(): void
{
    $_SESSION['authenticated'] = true;
    $_SESSION['login_time']    = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['ua_hash']       = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
}

function unifood_is_authenticated(): bool
{
    unifood_start_session();

    if (empty($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
        return false;
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] === '' || $_SESSION['user_id'] === 'guest') {
        return false;
    }

    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    if ($role === '' || $role === 'guest' || $role === 'tetamu') {
        return false;
    }

    // Idle timeout check
    $lastActivity = (int)($_SESSION['last_activity'] ?? 0);
    if ($lastActivity <= 0 || (time() - $lastActivity) > UNIFOOD_SESSION_IDLE_TIMEOUT) {
        return false;
    }

    // Basic user-agent binding check to mitigate session hijacking
    $expectedUa = $_SESSION['ua_hash'] ?? '';
    $currentUa  = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($expectedUa !== '' && !hash_equals($expectedUa, $currentUa)) {
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

function unifood_default_portal_for_role(string $role): string
{
    $r = strtolower(trim($role));
    if (in_array($r, ['admin', 'superadmin'], true)) {
        return 'admin.php';
    }
    if (in_array($r, ['seller', 'vendor'], true)) {
        return 'vendor.php';
    }
    if (in_array($r, ['rider', 'runner'], true)) {
        return 'rider.php';
    }
    return 'index.php';
}

/**
 * Enforce authentication (and optional role whitelist) on HTML pages.
 */
function unifood_require_login(?array $allowedRoles = null): void
{
    unifood_send_security_headers(false);
    if (!unifood_is_authenticated()) {
        unifood_destroy_session();
        header('Location: login.php?auth=required');
        exit;
    }

    if ($allowedRoles !== null) {
        $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
        if (!in_array($role, $allowedRoles, true)) {
            $dest = unifood_default_portal_for_role($role);
            header('Location: ' . $dest);
            exit;
        }
    }
}

/**
 * Enforce authentication (and optional role whitelist) on JSON API endpoints.
 */
function unifood_require_api_auth(?array $allowedRoles = null): void
{
    unifood_send_security_headers(true);
    if (!unifood_is_authenticated()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error'   => 'Authentication required. Please sign in first.',
        ]);
        exit;
    }

    if ($allowedRoles !== null) {
        $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
        if (!in_array($role, $allowedRoles, true)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error'   => 'Forbidden: you do not have permission for this action.',
            ]);
            exit;
        }
    }
}
