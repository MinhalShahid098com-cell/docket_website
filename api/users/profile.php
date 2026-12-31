<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$p = build_profile(in_int('id'), $u);
if (!$p || $p['role'] === 'admin') { json_fail('Profile not found.', 404); }
json_ok('OK', ['profile' => $p]);
