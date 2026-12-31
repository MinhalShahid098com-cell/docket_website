<?php
if (!defined('DOCKET')) { exit; }

/** Per-session CSRF token. */
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Reads the token from X-CSRF-Token header, form field, or JSON body. */
function request_csrf_token(): string {
    $h = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($h !== '') { return (string) $h; }
    if (isset($_POST['_csrf'])) { return (string) $_POST['_csrf']; }
    if (!empty($GLOBALS['DOCKET_INPUT']['_csrf'])) { return (string) $GLOBALS['DOCKET_INPUT']['_csrf']; }
    return '';
}

/** Returns true when the request carries a valid token. */
function csrf_valid(): bool {
    $sent = request_csrf_token();
    $real = $_SESSION['_csrf'] ?? '';
    return $sent !== '' && $real !== '' && hash_equals($real, $sent);
}

/** Aborts the request (JSON for APIs, 419 page otherwise) when the token is bad. */
function verify_csrf(): void {
    if (csrf_valid()) { return; }
    if (defined('DOCKET_API')) {
        json_fail('Your session expired. Please refresh the page and try again.', 419);
    }
    http_response_code(419);
    exit('Invalid or expired form token. Please go back, refresh and try again.');
}
