<?php
define('DOCKET', true);
$guestOnly = true; $page = 'login'; $pageTitle = 'Log in';
require __DIR__ . '/includes/public_header.php';
$next = (string) ($_GET['next'] ?? '');
include __DIR__ . '/includes/auth_card_top.php';
?>
  <h1 style="text-align:center;font-size:22px;">Log in to Docket</h1>
  <p class="sub" style="text-align:center;color:var(--ink-soft);font-size:13.5px;margin-top:6px;">Good to see you again.</p>
  <?php if (isset($_GET['reset'])): ?><div class="alert alert-success" style="margin-top:14px;"><span>✓</span><span>Password updated. Log in with your new password.</span></div><?php endif; ?>
  <form data-ajax="api/auth/login.php" style="margin-top:18px;display:flex;flex-direction:column;gap:14px;" novalidate>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="li-email">Email</label><input id="li-email" name="email" type="email" placeholder="you@example.com" autocomplete="username" required><div class="err-msg"></div></div>
    <div class="field"><label for="li-pass">Password</label>
      <div class="pass-wrap"><input id="li-pass" name="password" type="password" placeholder="••••••••" autocomplete="current-password" required><button type="button" class="pass-toggle" data-action="toggle-pass" data-target="li-pass">SHOW</button></div>
      <div class="err-msg"></div></div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
      <label class="checkbox-row" style="align-items:center;"><input type="checkbox" name="remember" checked> Remember me</label>
      <a class="link-btn" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Log in</button>
  </form>
  <p style="text-align:center;margin-top:18px;font-size:13.5px;">New to Docket? <a class="link-btn" href="<?= e(url('register.php')) ?>">Create an account</a></p>
<?php include __DIR__ . '/includes/auth_card_bottom.php'; $scripts = ['core.js']; include __DIR__ . '/includes/public_footer.php'; ?>
