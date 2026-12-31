<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$c = fetch_contract(in_int('id'), $u);
if (!$c) { json_fail('Contract not found.', 404); }
json_ok('OK', ['contract' => $c]);
