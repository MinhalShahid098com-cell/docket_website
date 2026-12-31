<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$allowed = ['site_name' => 80, 'support_email' => 120, 'maintenance_notice' => 300];
foreach ($allowed as $k => $max) { if (in($k) !== null) { set_setting($k, in_str($k, $max)); } }
if (in('referral_bonus') !== null) { $b = (float) in('referral_bonus'); if ($b < 0 || $b > 500) { json_fail('Referral bonus must be between $0 and $500.', 422, ['referral_bonus' => 'Enter 0–500.']); } set_setting('referral_bonus', (string) round($b, 2)); }
foreach (['allow_registration', 'require_job_approval'] as $k) { if (in($k) !== null) { set_setting($k, in_bool($k) ? '1' : '0'); } }
if (in('support_email') !== null && in_str('support_email', 120) !== '' && !valid_email(in_str('support_email', 120))) { json_fail('Enter a valid support email.', 422, ['support_email' => 'Invalid email.']); }
log_admin('update_settings', 'settings', null, 'Platform settings changed');
json_ok('Settings saved.');
