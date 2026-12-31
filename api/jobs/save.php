<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$id = in_int('id');
if (!db_val("SELECT 1 FROM jobs WHERE id = ? AND status NOT IN ('draft','removed','pending')", [$id])) { json_fail('Job not found.', 404); }
if (db_val('SELECT 1 FROM saved_jobs WHERE user_id = ? AND job_id = ?', [$u['id'], $id])) {
    db_exec('DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?', [$u['id'], $id]);
    json_ok('Removed from saved jobs.', ['saved' => false]);
}
db_exec('INSERT IGNORE INTO saved_jobs (user_id, job_id, created_at) VALUES (?,?,?)', [$u['id'], $id, now()]);
json_ok('Job saved.', ['saved' => true]);
