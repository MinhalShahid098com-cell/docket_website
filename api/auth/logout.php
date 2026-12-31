<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'POST', 'auth' => false]);
logout_user();
json_ok('You have been logged out.', ['redirect' => url('index.php')]);
