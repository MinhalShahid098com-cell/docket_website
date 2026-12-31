<?php
/**
 * API bootstrap. Usage at the top of each endpoint:
 *   require_once __DIR__ . '/../../includes/api.php';
 *   $u = api_boot(['method' => 'POST', 'auth' => true, 'roles' => ['client']]);
 */
define('DOCKET_API', true);
require_once __DIR__ . '/bootstrap.php';

function json_ok(string $message = 'OK', $data = null): void {
    if (!headers_sent()) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); }
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data ?? new stdClass()], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_fail(string $message, int $code = 400, array $errors = []): void {
    if (!headers_sent()) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); }
    echo json_encode(['success' => false, 'message' => $message, 'data' => ['errors' => (object) $errors]], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_boot(array $opt = []): ?array {
    $method = $opt['method'] ?? 'GET';
    $auth   = $opt['auth'] ?? true;
    $roles  = $opt['roles'] ?? [];
    $csrf   = $opt['csrf'] ?? ($method !== 'GET');

    header('Content-Type: application/json; charset=utf-8');
    $allowed = (array) $method;
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_fail('Method not allowed.', 405);
    }

    // Parse JSON body (multipart / urlencoded are already in $_POST)
    $input = [];
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw !== '' && $raw !== false) {
            $dec = json_decode($raw, true);
            if (!is_array($dec)) { json_fail('Invalid JSON body.', 400); }
            $input = $dec;
        }
    } else {
        $input = $_POST;
    }
    $GLOBALS['DOCKET_INPUT'] = array_merge($_GET, $input);

    if ($csrf) { verify_csrf(); }

    $u = currentUser();
    if ($auth && !$u) { json_fail('Please log in to continue.', 401); }
    if ($u && $roles && !in_array($u['role'], $roles, true)) { json_fail('You do not have permission to do that.', 403); }
    if ($u) { touch_last_seen($u); }
    return $u;
}

/** Read an input value (GET + body). */
function in(string $key, $default = null) {
    return $GLOBALS['DOCKET_INPUT'][$key] ?? $default;
}
function in_int(string $key, int $default = 0): int { return (int) (in($key, $default)); }
function in_str(string $key, int $max = 255, string $default = ''): string {
    $v = in($key, $default);
    return is_array($v) ? $default : clean_str($v, $max);
}
function in_text(string $key, int $max = 5000): string {
    $v = in($key, '');
    if (is_array($v)) { return ''; }
    $v = str_replace("\r\n", "\n", (string) $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}
function in_bool(string $key): bool {
    $v = in($key, false);
    return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on';
}
function in_list(string $key, int $maxItems = 20): array {
    $v = in($key, []);
    if (is_string($v)) { $v = preg_split('/\s*,\s*/', $v, -1, PREG_SPLIT_NO_EMPTY); }
    if (!is_array($v)) { return []; }
    $out = [];
    foreach ($v as $item) { if (is_scalar($item)) { $out[] = clean_str($item, 100); } if (count($out) >= $maxItems) { break; } }
    return array_values(array_filter($out, fn($s) => $s !== ''));
}
