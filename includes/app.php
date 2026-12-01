<?php
declare(strict_types=1);

function tbi_config(): array
{
    $path = dirname(__DIR__) . '/config.php';
    if (!is_readable($path)) {
        http_response_code(500);
        echo 'Application is not configured. Copy config.sample.php to config.php.';
        exit;
    }
    return require $path;
}

function tbi_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = tbi_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $c['host'],
        $c['name'],
        $c['charset'] ?? 'utf8mb4'
    );
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function tbi_start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $secure,
        ]);
    }
}

/** Prevent browsers from caching admin HTML, tokens, or credentials. */
function tbi_send_no_store_headers(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function tbi_admin_logout(): void
{
    tbi_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => (bool) $p['secure'],
            'httponly' => (bool) $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function tbi_csrf_token(): string
{
    tbi_start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function tbi_csrf_ok(?string $token): bool
{
    tbi_start_session();
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function tbi_str(?string $value, int $max = 2000): string
{
    $v = trim((string) $value);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}

function tbi_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Human-facing application number, e.g. tbi/2026/4 */
function tbi_application_no(int $id, ?string $createdAt = null): string
{
    if ($id < 1) {
        return '';
    }
    $year = date('Y');
    if ($createdAt !== null && $createdAt !== '') {
        $ts = strtotime($createdAt);
        if ($ts !== false) {
            $year = date('Y', $ts);
        }
    }
    return 'tbi/' . $year . '/' . $id;
}

function tbi_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function tbi_uploads_dir(): string
{
    $dir = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

function tbi_admin_logged_in(): bool
{
    tbi_start_session();
    return !empty($_SESSION['admin_ok']);
}

/** Drop admin auth only (keep form CSRF / applicant session). */
function tbi_clear_admin_login(): void
{
    tbi_start_session();
    unset($_SESSION['admin_ok']);
}

function tbi_require_admin(): void
{
    tbi_send_no_store_headers();
    if (!tbi_admin_logged_in()) {
        header('Location: login.php', true, 303);
        exit;
    }
}
