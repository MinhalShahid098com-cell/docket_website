<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'POST', 'auth' => false]);

if (setting('allow_registration', '1') !== '1') { json_fail('Registration is currently closed.', 403); }
if (currentUser()) { json_fail('You are already logged in.', 400); }

$name  = in_str('name', 120);
$email = mb_strtolower(in_str('email', 190));
$pass  = (string) in('password', '');
$pass2 = (string) in('password2', '');
$role  = in_str('role', 20);
$errors = [];

if (mb_strlen($name) < 2)          { $errors['name'] = 'Please enter your full name.'; }
if (!valid_email($email))           { $errors['email'] = 'Please enter a valid email address.'; }
if (!in_array($role, ['client', 'freelancer'], true)) { $errors['role'] = 'Choose whether you are hiring or freelancing.'; }
if ($p = password_problem($pass))   { $errors['password'] = $p; }
if ($pass !== $pass2)               { $errors['password2'] = 'Passwords do not match.'; }
if (!in_bool('terms'))              { $errors['terms'] = 'You must accept the Terms of Service and Privacy Policy.'; }
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

// throttle mass sign-ups from one IP
$recent = (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE email = 'register' AND ip = ? AND created_at >= ?", [client_ip(), gmdate('Y-m-d H:i:s', time() - 3600)]);
if ($recent >= 10) { json_fail('Too many sign-ups from this network. Please try again later.', 429); }

if (db_val('SELECT 1 FROM users WHERE email = ?', [$email])) {
    json_fail('That email is already registered.', 422, ['email' => 'That email is already registered.']);
}

try {
    db()->beginTransaction();
    $refCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', in_str('ref', 12)));
    $referrer = $refCode !== '' ? db_row("SELECT id, signup_ip FROM users WHERE referral_code = ? AND status = 'active'", [$refCode]) : null;
    $uid = db_insert('INSERT INTO users (name, email, password_hash, role, status, onboarded, referral_code, referred_by, signup_ip, created_at) VALUES (?,?,?,?,?,0,?,?,?,?)',
        [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, 'active', new_referral_code(), $referrer['id'] ?? null, client_ip(), now()]);
    if ($referrer) {
        // abuse guards: same network as the referrer, or too many sign-ups from one link in a day
        $reason = null;
        if (!empty($referrer['signup_ip']) && $referrer['signup_ip'] === client_ip()) { $reason = 'Same network as referrer'; }
        elseif ((int) db_val('SELECT COUNT(*) FROM referrals WHERE referrer_id = ? AND created_at >= ?', [$referrer['id'], gmdate('Y-m-d H:i:s', time() - 86400)]) >= 10) { $reason = 'Daily referral limit reached'; }
        db_insert('INSERT INTO referrals (referrer_id, referred_id, status, reason, created_at) VALUES (?,?,?,?,?)', [$referrer['id'], $uid, $reason ? 'rejected' : 'pending', $reason, now()]);
    }
    db_exec('INSERT INTO user_profiles (user_id, company, logo_initials) VALUES (?,?,?)', [$uid, $role === 'client' ? '' : null, initials($name)]);
    db()->commit();
} catch (PDOException $e) {
    if (db()->inTransaction()) { db()->rollBack(); }
    if ($e->getCode() === '23000') { json_fail('That email is already registered.', 422, ['email' => 'That email is already registered.']); }
    throw $e;
}
db_insert("INSERT INTO login_attempts (email, ip, success, created_at) VALUES ('register', ?, 1, ?)", [client_ip(), now()]);

$user = db_row('SELECT * FROM users WHERE id = ?', [$uid]);
create_email_verification($uid, $email);
login_user($user, false);
notify($uid, 'welcome', 'Welcome to Docket! Finish your profile to get started.', 'pages/onboarding.php');

json_ok('Account created. Let\'s set up your profile.', ['redirect' => url('pages/onboarding.php'), 'csrf' => csrf_token()]);
