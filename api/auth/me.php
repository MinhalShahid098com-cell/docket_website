<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'auth' => false]);
json_ok('OK', ['user' => $u ? user_public($u) : null, 'csrf' => csrf_token()]);
