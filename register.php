<?php
define('DOCKET', true);
$guestOnly = true; $page = 'register'; $pageTitle = 'Create your account';
require __DIR__ . '/includes/public_header.php';
$role = ($_GET['role'] ?? 'client') === 'freelancer' ? 'freelancer' : 'client';
if (!empty($_GET['ref'])) { $_SESSION['ref'] = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $_GET['ref'])); }
$refCode = (string) ($_SESSION['ref'] ?? '');
$referrerName = $refCode !== '' ? (string) db_val("SELECT name FROM users WHERE referral_code = ? AND status = 'active'", [$refCode]) : '';
if ($refCode !== '' && $referrerName === '') { $refCode = ''; }
include __DIR__ . '/includes/auth_card_top.php';
?>
  <h1 style="text-align:center;font-size:22px;">Create your account</h1>
  <p class="sub" style="text-align:center;color:var(--ink-soft);font-size:13.5px;margin-top:6px;">Free to join. Takes about a minute.</p>
  <?php if (setting('allow_registration', '1') !== '1'): ?>
    <div class="alert alert-warn" style="margin-top:16px;"><span>ⓘ</span><span>New sign-ups are temporarily closed.</span></div>
  <?php else: ?>
  <?php if ($referrerName !== ''): ?><div class="alert alert-success" style="margin-top:14px;"><span>🎁</span><span><b><?= e(explode(' ', $referrerName)[0]) ?></b> invited you to Docket.</span></div><?php endif; ?>
  <form data-ajax="api/auth/register.php" style="margin-top:18px;display:flex;flex-direction:column;gap:14px;" novalidate>
    <input type="hidden" name="ref" value="<?= e($refCode) ?>">
    <div class="field"><label>I want to</label><div class="role-pick">
      <label><input type="radio" name="role" value="client" <?= $role === 'client' ? 'checked' : '' ?>> I'm hiring</label>
      <label><input type="radio" name="role" value="freelancer" <?= $role === 'freelancer' ? 'checked' : '' ?>> I'm freelancing</label>
    </div><div class="err-msg"></div></div>
    <div class="field"><label for="su-name">Full name</label><input id="su-name" name="name" type="text" placeholder="Your name" autocomplete="name" required><div class="err-msg"></div></div>
    <div class="field"><label for="su-email">Email</label><input id="su-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required><div class="err-msg"></div></div>
    <div class="field"><label for="su-pass">Password</label>
      <div class="pass-wrap"><input id="su-pass" name="password" type="password" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required><button type="button" class="pass-toggle" data-action="toggle-pass" data-target="su-pass">SHOW</button></div><div class="err-msg"></div></div>
    <div class="field"><label for="su-pass2">Confirm password</label><input id="su-pass2" name="password2" type="password" placeholder="Re-enter password" autocomplete="new-password" required><div class="err-msg"></div></div>
    <div class="field"><label class="checkbox-row"><input type="checkbox" name="terms" required> I agree to the Terms of Service and Privacy Policy</label><div class="err-msg"></div></div>
    <button type="submit" class="btn btn-primary btn-block">Create account</button>
  </form>
  <?php endif; ?>
  <p style="text-align:center;margin-top:18px;font-size:13.5px;">Already have an account? <a class="link-btn" href="<?= e(url('login.php')) ?>">Log in</a></p>
<?php include __DIR__ . '/includes/auth_card_bottom.php'; $scripts = ['core.js']; include __DIR__ . '/includes/public_footer.php'; ?>
