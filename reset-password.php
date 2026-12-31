<?php
define('DOCKET', true);
$guestOnly = true; $page = 'reset'; $pageTitle = 'Set a new password';
require __DIR__ . '/includes/public_header.php';
$token = (string) ($_GET['token'] ?? '');
$valid = (bool) preg_match('/^[a-f0-9]{64}$/', $token) && db_val('SELECT 1 FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now()]);
include __DIR__ . '/includes/auth_card_top.php';
?>
  <h1 style="text-align:center;font-size:22px;">Set a new password</h1>
  <?php if (!$valid): ?>
    <div class="alert alert-warn" style="margin-top:16px;"><span>ⓘ</span><span>This reset link is invalid or has expired.</span></div>
    <a class="btn btn-primary btn-block" style="margin-top:16px;" href="<?= e(url('forgot-password.php')) ?>">Request a new link</a>
  <?php else: ?>
  <p class="sub" style="text-align:center;color:var(--ink-soft);font-size:13.5px;margin-top:6px;">Choose a new password for your account.</p>
  <form data-ajax="api/auth/reset.php" style="margin-top:16px;display:flex;flex-direction:column;gap:14px;" novalidate>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field"><label for="rp-pass">New password</label><input id="rp-pass" name="password" type="password" minlength="8" autocomplete="new-password" required><div class="err-msg"></div></div>
    <div class="field"><label for="rp-pass2">Confirm new password</label><input id="rp-pass2" name="password2" type="password" minlength="8" autocomplete="new-password" required><div class="err-msg"></div></div>
    <button type="submit" class="btn btn-primary btn-block">Update password</button>
  </form>
  <?php endif; ?>
<?php include __DIR__ . '/includes/auth_card_bottom.php'; $scripts = ['core.js']; include __DIR__ . '/includes/public_footer.php'; ?>
