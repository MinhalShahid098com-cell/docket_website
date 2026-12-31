<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'freelancer');
if ($m['status'] !== 'funded') { db()->rollBack(); json_fail('Only funded milestones can be started.', 409); }
db_exec("UPDATE contract_milestones SET status = 'in_progress' WHERE id = ?", [$m['id']]);
db()->commit();
notify((int) $c['client_id'], 'milestone_started', $u['name'] . ' started work on "' . $m['title'] . '".', 'pages/contract-details.php?id=' . $c['id']);
json_ok('Marked as in progress.', ['status' => 'in_progress']);
