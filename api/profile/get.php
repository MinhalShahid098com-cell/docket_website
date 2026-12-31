<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
json_ok('OK', ['profile' => build_profile((int) $u['id'], $u), 'user' => user_public($u)]);
