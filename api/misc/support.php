<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'auth' => false]);
$msg = in_text('message', 3000);
if (mb_strlen($msg) < 10) { json_fail('Please describe your issue in at least 10 characters.', 422); }
$recent = (int) db_val('SELECT COUNT(*) FROM support_requests WHERE user_id <=> ? AND created_at >= ?', [$u['id'] ?? null, gmdate('Y-m-d H:i:s', time() - 600)]);
if ($recent >= 3) { json_fail('You have sent several requests already. We will be in touch soon.', 429); }
db_insert('INSERT INTO support_requests (user_id, message, created_at) VALUES (?,?,?)', [$u['id'] ?? null, $msg, now()]);
json_ok('Thanks! Your message was sent to our support team.');
