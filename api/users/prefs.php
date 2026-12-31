<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$map = ['email' => 'pref_email', 'jobs' => 'pref_jobs', 'messages' => 'pref_messages', 'presence' => 'pref_presence'];
$k = in_str('key', 20);
if (!isset($map[$k])) { json_fail('Unknown preference.', 422); }
db_exec("UPDATE users SET {$map[$k]} = ? WHERE id = ?", [in_bool('value') ? 1 : 0, $u['id']]);
json_ok('Preferences saved.');
