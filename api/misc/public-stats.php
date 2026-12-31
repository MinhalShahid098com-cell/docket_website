<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'GET', 'auth' => false]);
json_ok('OK', public_stats());
