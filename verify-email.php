<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
$token = (string) ($_GET['token'] ?? '');
$ok = false;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $ok = db_exec('UPDATE users SET email_verified_at = ?, email_verify_token = NULL WHERE email_verify_token = ? AND email_verified_at IS NULL', [now(), hash('sha256', $token)]) > 0;
}
$public = true; $page = 'verify'; $pageTitle = 'Verify email'; $scripts = ['core.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="center-pane"><div class="auth-card" style="text-align:center;">
  <h1 style="font-size:22px;"><?= $ok ? 'Email verified' : 'Link not valid' ?></h1>
  <p class="sub" style="color:var(--ink-soft);margin-top:10px;"><?= $ok ? 'Thanks — your email address is confirmed.' : 'This verification link is invalid or has already been used.' ?></p>
  <a class="btn btn-primary" style="margin-top:20px;" href="<?= e(url(isLoggedIn() ? dashboard_url() : 'login.php')) ?>">Continue</a>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
