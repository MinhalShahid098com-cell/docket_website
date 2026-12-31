<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-settings', 'Settings');
$tickets = db_all("SELECT s.*, u.name, u.email FROM support_requests s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.status = 'closed', s.id DESC LIMIT 30");
?>
<div class="page-head"><div><h1>Platform settings</h1><p class="sub">Site-wide options.</p></div></div>
<form class="card" id="settingsForm" style="max-width:640px;" novalidate>
  <div class="field"><label>Site name</label><input name="site_name" maxlength="80" value="<?= e(setting('site_name', 'Docket')) ?>"></div>
  <div class="field"><label>Support email</label><input name="support_email" type="email" maxlength="120" value="<?= e(setting('support_email', '')) ?>"><div class="err-msg"></div></div>
  <div class="field"><label>Site-wide notice (shown as a banner; leave blank for none)</label><input name="maintenance_notice" maxlength="300" value="<?= e(setting('maintenance_notice', '')) ?>"></div>
  <div class="field"><label>Referral bonus (USD paid to the referrer after the referred person's first payment)</label><input name="referral_bonus" type="number" min="0" max="500" step="1" value="<?= e(setting('referral_bonus', '10')) ?>"><div class="err-msg"></div></div>
  <div class="kv-row" style="align-items:center;"><span><b>Allow new registrations</b><div class="fine-print">Turn off to close sign-ups.</div></span><label class="switch"><input type="checkbox" name="allow_registration" <?= setting('allow_registration', '1') === '1' ? 'checked' : '' ?>><span class="slider"></span></label></div>
  <div class="kv-row" style="align-items:center;"><span><b>Require approval for new jobs</b><div class="fine-print">Jobs wait as "pending" until you approve them.</div></span><label class="switch"><input type="checkbox" name="require_job_approval" <?= setting('require_job_approval', '0') === '1' ? 'checked' : '' ?>><span class="slider"></span></label></div>
  <button class="btn btn-primary" style="margin-top:16px;" type="submit">Save settings</button>
</form>
<div class="card" style="margin-top:22px;"><h3 style="font-size:16px;margin-bottom:12px;">Support requests</h3>
<?php if (!$tickets): ?><p class="fine-print">No support requests.</p><?php endif; ?>
<?php foreach ($tickets as $t): ?><div class="kv-row" style="align-items:flex-start;gap:14px;"><span><b><?= e($t['name'] ?? 'Guest') ?></b> <span class="muted"><?= e($t['email'] ?? '') ?> · <?= e(time_ago($t['created_at'])) ?></span><div style="white-space:pre-wrap;font-size:13.5px;margin-top:4px;"><?= e($t['message']) ?></div></span>
<button class="btn btn-sm btn-ghost" data-admin="api/admin/support.php" data-id="<?= (int) $t['id'] ?>" data-do="x" data-extra='{"status":"<?= $t['status'] === 'open' ? 'closed' : 'open' ?>"}'><?= $t['status'] === 'open' ? 'Close' : 'Reopen' ?></button></div><?php endforeach; ?></div>
<?php admin_end(); ?>
