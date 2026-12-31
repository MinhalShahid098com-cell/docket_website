<?php
define('DOCKET', true);
$guestOnly = true; $page = 'forgot'; $pageTitle = 'Reset your password';
require __DIR__ . '/includes/public_header.php';
include __DIR__ . '/includes/auth_card_top.php';
?>
  <h1 style="text-align:center;font-size:22px;">Reset your password</h1>
  <p class="sub" style="text-align:center;color:var(--ink-soft);font-size:13.5px;margin-top:6px;">Enter your email and we will send a reset link.</p>
  <form data-ajax="api/auth/forgot.php" data-success="reset" style="margin-top:16px;display:flex;flex-direction:column;gap:14px;" novalidate>
    <div class="field"><label for="fp-email">Email</label><input id="fp-email" name="email" type="email" placeholder="you@example.com" required><div class="err-msg"></div></div>
    <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
  </form>
  <p style="text-align:center;margin-top:18px;font-size:13.5px;"><a class="link-btn" href="<?= e(url('login.php')) ?>">Back to log in</a></p>
<?php include __DIR__ . '/includes/auth_card_bottom.php'; $scripts = ['core.js']; include __DIR__ . '/includes/public_footer.php'; ?>
