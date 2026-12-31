<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer', 'client']]);
db()->beginTransaction();
db_row('SELECT id FROM users WHERE id = ? FOR UPDATE', [$u['id']]);   // serialise concurrent withdrawals
$w = freelancer_wallet((int) $u['id']);
$amount = in('amount') !== null && in('amount') !== '' ? round((float) in('amount'), 2) : $w['available'];
if ($amount <= 0) { db()->rollBack(); json_fail('You have no available balance to withdraw.', 409); }
if ($amount > $w['available'] + 0.001) { db()->rollBack(); json_fail('That is more than your available balance.', 422); }
db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,NULL,NULL,'withdrawal',?,0,?,?,?)",
    [$u['id'], $amount, $amount, 'Withdrawal to bank (simulated)', now()]);
db()->commit();
json_ok('Withdrawal of ' . fmt_money($amount) . ' recorded (simulated — no real bank transfer).', ['available' => round($w['available'] - $amount, 2)]);
