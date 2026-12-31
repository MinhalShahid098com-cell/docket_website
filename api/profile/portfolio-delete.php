<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$id = in_int('id');
$row = db_row('SELECT * FROM portfolio_items WHERE id = ? AND user_id = ?', [$id, $u['id']]);
if (!$row) { json_fail('Portfolio item not found.', 404); }
db_exec('DELETE FROM portfolio_items WHERE id = ?', [$id]);
if ($row['file_id']) { delete_file_row((int) $row['file_id']); }
json_ok('Portfolio item deleted.', ['portfolio' => portfolio_for((int) $u['id'])]);
