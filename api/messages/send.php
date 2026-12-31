<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$uid = (int) $u['id'];
$cid = in_int('conversationId');
$body = in_text('body', 4000);
$files = uploaded_files('file');
if ($body === '' && !$files) { json_fail('Write a message or attach a file.', 422); }
if (!is_conversation_member($cid, $uid)) { json_fail('Conversation not found.', 404); }

// basic flood control: 30 messages / minute
$recent = (int) db_val('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at >= ?', [$uid, gmdate('Y-m-d H:i:s', time() - 60)]);
if ($recent >= 30) { json_fail('You are sending messages too quickly. Slow down a little.', 429); }

$otherId = (int) db_val('SELECT user_id FROM conversation_members WHERE conversation_id = ? AND user_id <> ? LIMIT 1', [$cid, $uid]);
$other = db_row("SELECT status, pref_messages FROM users WHERE id = ?", [$otherId]);
if (!$other || $other['status'] !== 'active') { json_fail('This user can no longer receive messages.', 409); }

$fileId = null;
if ($files) {
    $res = save_upload($files[0], 'document', 'documents', $uid, 'chat_attachment', 'message', null);
    if (!$res['ok']) { json_fail($res['error'], 422); }
    $fileId = $res['id'];
}
$now = now();
$id = db_insert('INSERT INTO messages (conversation_id, sender_id, body, file_id, created_at) VALUES (?,?,?,?,?)', [$cid, $uid, $body, $fileId, $now]);
if ($fileId) { db_exec('UPDATE files SET related_id = ? WHERE id = ?', [$id, $fileId]); }
db_exec('UPDATE conversations SET last_message_at = ? WHERE id = ?', [$now, $cid]);
db_exec('UPDATE conversation_members SET typing_until = NULL WHERE conversation_id = ? AND user_id = ?', [$cid, $uid]);
if ((int) $other['pref_messages'] === 1) {
    $dupe = db_val("SELECT id FROM notifications WHERE user_id = ? AND type = 'message' AND is_read = 0 AND link = ? LIMIT 1", [$otherId, 'pages/messages.php?c=' . $cid]);
    if (!$dupe) { notify($otherId, 'message', $u['name'] . ' sent you a message.', 'pages/messages.php?c=' . $cid); }
}
json_ok('Sent.', ['message' => shape_message(db_row('SELECT * FROM messages WHERE id = ?', [$id]), $uid)]);
