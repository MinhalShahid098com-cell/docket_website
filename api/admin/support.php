<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
db_exec("UPDATE support_requests SET status = ? WHERE id = ?", [in_str('status', 6) === 'open' ? 'open' : 'closed', in_int('id')]);
json_ok('Updated.');
