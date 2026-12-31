<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$cid = in_int('conversationId');
if (!is_conversation_member($cid, (int) $u['id'])) { json_fail('Conversation not found.', 404); }
db_exec('UPDATE conversation_members SET typing_until = ? WHERE conversation_id = ? AND user_id = ?', [gmdate('Y-m-d H:i:s', time() + 6), $cid, $u['id']]);
json_ok('OK');
