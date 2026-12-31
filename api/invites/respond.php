<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$id = in_int('id'); $action = in_str('action', 10);
$i = db_row('SELECT i.*, j.title FROM job_invites i JOIN jobs j ON j.id = i.job_id WHERE i.id = ?', [$id]);
if (!$i) { json_fail('Invitation not found.', 404); }
if ($action === 'decline') {
    if ((int) $i['freelancer_id'] !== (int) $u['id']) { json_fail('Invitation not found.', 404); }
    if ($i['status'] !== 'pending') { json_fail('This invitation was already answered.', 409); }
    db_exec("UPDATE job_invites SET status = 'declined', responded_at = ? WHERE id = ?", [now(), $id]);
    notify((int) $i['client_id'], 'invite_declined', $u['name'] . ' declined your invitation to "' . $i['title'] . '".', 'pages/invitations.php');
    json_ok('Invitation declined.', ['status' => 'declined']);
}
if ($action === 'cancel') {
    if ((int) $i['client_id'] !== (int) $u['id']) { json_fail('Invitation not found.', 404); }
    if ($i['status'] !== 'pending') { json_fail('Only pending invitations can be cancelled.', 409); }
    db_exec("UPDATE job_invites SET status = 'cancelled', responded_at = ? WHERE id = ?", [now(), $id]);
    json_ok('Invitation cancelled.', ['status' => 'cancelled']);
}
json_fail('Unknown action.', 422);
