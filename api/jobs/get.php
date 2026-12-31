<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$job = fetch_job(in_int('id'), $u);
if (!$job || !can_view_job($job, $u)) { json_fail('This job could not be found. It may have been removed.', 404); }
json_ok('OK', ['job' => $job]);
