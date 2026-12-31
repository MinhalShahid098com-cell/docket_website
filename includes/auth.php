<?php
if (!defined('DOCKET')) { exit; }

/** Currently signed-in user row (fresh from DB, cached per request). Null when guest. */
function currentUser(bool $refresh = false): ?array {
    static $cached = false;
    if ($refresh) { $cached = false; }
    if ($cached !== false) { return $cached; }
    $id = (int) ($_SESSION['uid'] ?? 0);
    if ($id <= 0) { return $cached = null; }
    $u = db_row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$u || $u['status'] === 'suspended') {
        // account removed or suspended since login -> end the session
        unset($_SESSION['uid']);
        return $cached = null;
    }
    return $cached = $u;
}

function isLoggedIn(): bool { return currentUser() !== null; }

function dashboard_url(?array $u = null): string {
    $u = $u ?? currentUser();
    if ($u && $u['role'] === 'admin') { return 'admin/index.php'; }
    return 'pages/dashboard.php';
}

/** Redirects guests to login (pages). */
function requireLogin(): array {
    $u = currentUser();
    if (!$u) {
        $next = ltrim($_SERVER['REQUEST_URI'] ?? '', '/');
        redirect('login.php?next=' . urlencode($next));
    }
    // force onboarding for new non-admin accounts
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($u['role'] !== 'admin' && !(int) $u['onboarded'] && !in_array($script, ['onboarding.php', 'settings.php', 'logout.php'], true)) {
        redirect('pages/onboarding.php');
    }
    return $u;
}

/** Restricts a page to the given roles, otherwise redirects to the user's own dashboard. */
function requireRole(string ...$roles): array {
    $u = requireLogin();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        redirect(dashboard_url($u));
    }
    return $u;
}

function login_user(array $user, bool $remember): void {
    session_regenerate_id(true);               // prevent session fixation
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    if ($remember) {
        setcookie('docket_rm', '1', [
            'expires' => time() + SESSION_LIFETIME, 'path' => (base_url() === '' ? '/' : base_url() . '/'),
            'secure' => docket_is_https(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
        // re-issue the session cookie with a long lifetime
        setcookie(session_name(), session_id(), [
            'expires' => time() + SESSION_LIFETIME, 'path' => (base_url() === '' ? '/' : base_url() . '/'),
            'secure' => docket_is_https(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    db_exec('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $user['id']]);
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        setcookie('docket_rm', '', ['expires' => time() - 3600, 'path' => $p['path']]);
    }
    session_destroy();
}

/** Safe, client-facing view of a user row. */
function user_public(array $u): array {
    return [
        'id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'],
        'status' => $u['status'], 'onboarded' => (bool) $u['onboarded'],
        'email_verified' => !empty($u['email_verified_at']), 'phone_verified' => (bool) $u['phone_verified'],
        'id_verified' => (bool) $u['id_verified'], 'payment_verified' => (bool) $u['payment_verified'],
        'avatar' => $u['avatar_path'] ? url('uploads/profiles/' . $u['avatar_path']) : null,
    ];
}

function create_email_verification(int $userId, string $email): void {
    $token = bin2hex(random_bytes(24));
    db_exec('UPDATE users SET email_verify_token = ? WHERE id = ?', [hash('sha256', $token), $userId]);
    $link = (docket_is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('verify-email.php?token=' . $token);
    send_mail($email, 'Verify your Docket email', "Welcome to Docket!\n\nConfirm your email address:\n$link\n");
}
