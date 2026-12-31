<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'client');
if ($m['status'] !== 'submitted') { db()->rollBack(); json_fail('Only submitted work can be approved.', 409); }
db_exec("UPDATE contract_milestones SET status = 'approved', approved_at = ? WHERE id = ?", [now(), $m['id']]);
db()->commit();
notify_freelancer_side($c, 'milestone_approved', 'Your milestone "' . $m['title'] . '" was approved.', 'pages/contract-details.php?id=' . $c['id']);
json_ok('Milestone approved. You can now release payment.', ['status' => 'approved']);
