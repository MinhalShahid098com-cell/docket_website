<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
$fid = in_int('id');
if (!db_val("SELECT 1 FROM users WHERE id = ? AND role = 'freelancer'", [$fid])) { json_fail('Freelancer not found.', 404); }
if (db_val('SELECT 1 FROM saved_freelancers WHERE user_id = ? AND freelancer_id = ?', [$u['id'], $fid])) {
    db_exec('DELETE FROM saved_freelancers WHERE user_id = ? AND freelancer_id = ?', [$u['id'], $fid]);
    json_ok('Removed from saved freelancers.', ['saved' => false]);
}
db_exec('INSERT IGNORE INTO saved_freelancers (user_id, freelancer_id, created_at) VALUES (?,?,?)', [$u['id'], $fid, now()]);
json_ok('Freelancer saved.', ['saved' => true]);
