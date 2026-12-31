<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$id = in_int('id'); $reply = in_text('reply', 1500);
$r = db_row('SELECT * FROM reviews WHERE id = ?', [$id]);
if (!$r || (int) $r['reviewee_id'] !== (int) $u['id']) { json_fail('Review not found.', 404); }
if ($r['reply'] !== null) { json_fail('You already replied to this review.', 409); }
if (mb_strlen($reply) < 2) { json_fail('Write a short reply.', 422, ['reply' => 'Reply required.']); }
db_exec('UPDATE reviews SET reply = ?, replied_at = ? WHERE id = ?', [$reply, now(), $id]);
notify((int) $r['reviewer_id'], 'review_reply', $u['name'] . ' replied to your review.', 'pages/freelancer-profile.php?id=' . $u['id']);
json_ok('Reply posted.', ['reply' => $reply]);
