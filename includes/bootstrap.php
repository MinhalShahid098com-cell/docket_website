<?php
/**
 * Docket bootstrap: config, error handling, secure session, helpers.
 * Included by every page and API endpoint.
 */
if (!defined('DOCKET')) { define('DOCKET', true); }
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/database.php';

/* ---------- Error handling ---------- */
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    @ini_set('error_log', ROOT_PATH . '/uploads/php-error.log');
}

function docket_handle_exception(Throwable $e): void {
    error_log('[Docket] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); }
    $dev = (APP_ENV === 'development');
    if (defined('DOCKET_API')) {
        if (!headers_sent()) { header('Content-Type: application/json; charset=utf-8'); }
        echo json_encode([
            'success' => false,
            'message' => $dev ? $e->getMessage() : 'Something went wrong on our side. Please try again.',
            'data'    => $dev ? ['file' => basename($e->getFile()), 'line' => $e->getLine()] : new stdClass(),
        ]);
    } else {
        $msg = $dev ? htmlspecialchars($e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', ENT_QUOTES, 'UTF-8')
                    : 'Something went wrong on our side. Please try again in a moment.';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Error — Docket</title>'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<style>body{font-family:system-ui,sans-serif;background:#EDEFE6;color:#12203A;display:grid;place-items:center;min-height:100vh;margin:0}'
           . '.b{background:#fff;border-radius:16px;padding:36px;max-width:460px;box-shadow:0 10px 30px -14px rgba(18,32,58,.3);text-align:center}'
           . 'a{display:inline-block;margin-top:18px;background:#12203A;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:600}</style></head>'
           . '<body><div class="b"><h1 style="margin:0 0 8px">Something went wrong</h1><p>' . $msg . '</p><a href="' . htmlspecialchars(base_url(), ENT_QUOTES) . '/">Back to Docket</a></div></body></html>';
    }
    exit;
}
set_exception_handler('docket_handle_exception');

/* ---------- Base URL ---------- */
function base_url(): string {
    static $base = null;
    if ($base !== null) { return $base; }
    if (BASE_URL !== '') { return $base = rtrim(BASE_URL, '/'); }
    // Derive the install folder from the URL of the running script (works for subfolders, aliases and symlinks).
    $sn = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if ($sn !== '') {
        $dir = rtrim(dirname($sn), '/\\');
        $dir = preg_replace('#/(pages|admin|api(/[a-z]+)?)$#', '', $dir) ?? $dir;
        return $base = ($dir === '.' ? '' : $dir);
    }
    $root = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);
    $doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    if ($doc !== '' && strpos($root, $doc) === 0) { return $base = rtrim(substr($root, strlen($doc)), '/'); }
    return $base = '';
}

/* ---------- Session ---------- */
function docket_is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

if (session_status() === PHP_SESSION_NONE) {
    $remember = !empty($_COOKIE['docket_rm']);
    $lifetime = $remember ? SESSION_LIFETIME : 0;
    session_name(SESSION_NAME);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    if ($remember) { ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME); }
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => (base_url() === '' ? '/' : base_url() . '/'),
        'secure'   => docket_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------- Security headers ---------- */
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/features.php';
require_once __DIR__ . '/phase2.php';
