<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
if (!empty($u['email_verified_at'])) { json_fail('Your email is already verified.', 400); }
create_email_verification((int) $u['id'], $u['email']);
json_ok('Verification email sent.');
