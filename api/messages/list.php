<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$uid = (int) $u['id'];
$cid = in_int('conversationId');
if (!is_conversation_member($cid, $uid)) { json_fail('Conversation not found.', 404); }
$after = in_int('after');          // polling: only messages with id > after

$rows = db_all('SELECT id, sender_id, body, file_id, read_at, created_at FROM messages WHERE conversation_id = ? AND id > ? ORDER BY id ASC LIMIT 300', [$cid, $after]);
// mark incoming as read
db_exec('UPDATE messages SET read_at = ? WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL', [now(), $cid, $uid]);
$otherId = (int) db_val('SELECT user_id FROM conversation_members WHERE conversation_id = ? AND user_id <> ? LIMIT 1', [$cid, $uid]);
$typing = (bool) db_val('SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ? AND typing_until > ?', [$cid, $otherId, now()]);
json_ok('OK', [
    'other' => user_mini($otherId), 'otherTyping' => $typing,
    'messages' => array_map(fn($m) => shape_message($m, $uid), $rows),
    'unreadTotal' => unread_messages_total($uid),
]);
