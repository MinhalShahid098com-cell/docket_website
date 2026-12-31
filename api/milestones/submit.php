<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$note = in_text('note', 3000);
if (mb_strlen($note) < 5) { json_fail('Add a short note describing what you delivered.', 422, ['note' => 'Describe your delivery (5+ characters).']); }

db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'freelancer');
if (!in_array($m['status'], ['funded', 'in_progress', 'revision_requested'], true)) {
    db()->rollBack();
    json_fail($m['status'] === 'pending' ? 'The client has not funded this milestone yet.' : 'This milestone cannot be submitted right now.', 409);
}
$fileId = $m['submission_file_id'];
$files = uploaded_files('file');
if ($files) {
    $res = save_upload($files[0], 'document', 'documents', (int) $u['id'], 'milestone_submission', 'milestone', (int) $m['id']);
    if (!$res['ok']) { db()->rollBack(); json_fail($res['error'], 422); }
    $fileId = $res['id'];
}
db_exec("UPDATE contract_milestones SET status = 'submitted', submission_note = ?, submission_file_id = ?, submitted_at = ? WHERE id = ?", [$note, $fileId, now(), $m['id']]);
db()->commit();
notify((int) $c['client_id'], 'milestone_submitted', $u['name'] . ' submitted work for "' . $m['title'] . '".', 'pages/contract-details.php?id=' . $c['id']);
json_ok('Work submitted for review.', ['status' => 'submitted']);
