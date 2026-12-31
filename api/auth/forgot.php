<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'POST', 'auth' => false]);

$email = mb_strtolower(in_str('email', 190));
if (!valid_email($email)) { json_fail('Please enter a valid email address.', 422, ['email' => 'Please enter a valid email address.']); }

$generic = 'If an account exists for that email, a reset link has been sent.';
$user = db_row("SELECT id, email, status FROM users WHERE email = ?", [$email]);
if ($user && $user['status'] !== 'suspended') {
    $recent = (int) db_val('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 3600)]);
    if ($recent < 3) {
        $token = bin2hex(random_bytes(32));
        db_insert('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (?,?,?,?)',
            [$user['id'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 3600), now()]);
        $link = (docket_is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('reset-password.php?token=' . $token);
        send_mail($user['email'], 'Reset your Docket password', "We received a request to reset your password.\n\nOpen this link within 1 hour:\n$link\n\nIf you did not ask for this, ignore this email.");
    }
}
json_ok($generic);
