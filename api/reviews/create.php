<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);

$cid = in_int('contractId');
$c = db_row('SELECT c.*, j.title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ?', [$cid]);
if (!$c || ((int) $c['client_id'] !== (int) $u['id'] && (int) $c['freelancer_id'] !== (int) $u['id'])) { json_fail('Contract not found.', 404); }
if ($c['status'] !== 'completed') { json_fail('Reviews open once the contract is completed.', 409); }
$reviewee = (int) ($u['id'] == $c['client_id'] ? $c['freelancer_id'] : $c['client_id']);

$cats = ['communication', 'quality', 'timeliness', 'professionalism'];
$r = []; $errors = [];
foreach ($cats as $k) {
    $v = (int) (in('ratings', [])[$k] ?? in('r_' . $k, 0));
    if ($v < 1 || $v > 5) { $errors[$k] = 'Choose 1–5 stars.'; }
    $r[$k] = $v;
}
if ($errors) { json_fail('Please rate every category.', 422, $errors); }
$comment = in_text('comment', 2000);
$avg = round(array_sum($r) / 4, 2);

try {
    db_insert('INSERT INTO reviews (contract_id, reviewer_id, reviewee_id, rating, rating_communication, rating_quality, rating_timeliness, rating_professionalism, comment, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$cid, $u['id'], $reviewee, $avg, $r['communication'], $r['quality'], $r['timeliness'], $r['professionalism'], $comment ?: null, now()]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { json_fail('You already reviewed this contract.', 409); }
    throw $e;
}
notify($reviewee, 'review', $u['name'] . ' left you a review.', 'pages/freelancer-profile.php?id=' . $reviewee);
json_ok('Thanks — your review was posted.', ['rating' => $avg]);
