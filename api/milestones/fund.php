<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'client');
if ($m['status'] !== 'pending') { db()->rollBack(); json_fail('Only pending milestones can be funded.', 409); }
db_exec("UPDATE contract_milestones SET status = 'funded', funded_at = ? WHERE id = ?", [now(), $m['id']]);
db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,?,?,?,?,?,?,?,?)",
    [$u['id'], $c['id'], $m['id'], 'escrow_fund', $m['amount'], 0, $m['amount'], 'Funded milestone: ' . $m['title'], now()]);
db()->commit();
notify_freelancer_side($c, 'milestone_funded', 'A milestone was funded: "' . $m['title'] . '" — ' . fmt_money($m['amount']) . '.', 'pages/contract-details.php?id=' . $c['id']);
json_ok('Milestone funded. Funds are held in escrow (simulated).', ['status' => 'funded']);
