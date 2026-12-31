<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
$reason = in_text('reason', 1500);
db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'client');
if ($m['status'] !== 'submitted') { db()->rollBack(); json_fail('Revisions can only be requested on submitted work.', 409); }
db_exec("UPDATE contract_milestones SET status = 'revision_requested' WHERE id = ?", [$m['id']]);
db()->commit();
notify_freelancer_side($c, 'revision_requested', 'A revision was requested on "' . $m['title'] . '".' . ($reason ? ' Note: ' . mb_substr($reason, 0, 200) : ''), 'pages/contract-details.php?id=' . $c['id']);
if ($reason !== '') {
    $conv = get_or_create_conversation((int) $u['id'], (int) $c['freelancer_id'], (int) $c['job_id']);
    db_insert('INSERT INTO messages (conversation_id, sender_id, body, created_at) VALUES (?,?,?,?)', [$conv, $u['id'], 'Revision requested on "' . $m['title'] . '": ' . $reason, now()]);
    db_exec('UPDATE conversations SET last_message_at = ? WHERE id = ?', [now(), $conv]);
}
json_ok('Revision requested.', ['status' => 'revision_requested']);
