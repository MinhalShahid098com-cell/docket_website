<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'POST', 'auth' => false]);

$email = mb_strtolower(in_str('email', 190));
$pass  = (string) in('password', '');
if ($email === '' || $pass === '') { json_fail('Enter your email and password.', 422); }

if (too_many_login_attempts($email)) {
    json_fail('Too many failed attempts. Please wait ' . LOGIN_WINDOW_MINUTES . ' minutes and try again.', 429);
}

$user = db_row('SELECT * FROM users WHERE email = ?', [$email]);
// constant-ish time: always run a verify even if the user does not exist
$hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt.0000000000000000000000000000';
$ok = password_verify($pass, $hash) && $user;

if (!$ok) {
    record_login_attempt($email, false);
    json_fail('Incorrect email or password.', 401, ['password' => 'Incorrect email or password.']);
}
if ($user['status'] === 'suspended') { json_fail('This account has been suspended. Contact support if you think this is a mistake.', 403); }

if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
}
record_login_attempt($email, true);
login_user($user, in_bool('remember'));

$dest = $user['role'] === 'admin' ? 'admin/index.php' : safe_next(in('next'), 'pages/dashboard.php');
json_ok('Welcome back, ' . explode(' ', $user['name'])[0] . '.', ['redirect' => url($dest), 'csrf' => csrf_token(), 'user' => user_public($user)]);
