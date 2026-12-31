<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$uid = (int) $u['id'];

// open (or create) a conversation with a given user: ?with=ID
$with = in_int('with');
$activeId = 0;
if ($with > 0) {
    $other = db_row("SELECT id, role, status FROM users WHERE id = ?", [$with]);
    if (!$other || $other['status'] !== 'active' || $with === $uid) { json_fail('You cannot message that user.', 422); }
    if ($u['role'] !== 'admin' && $other['role'] === 'admin') { json_fail('You cannot message that user.', 422); }
    if ($u['role'] === $other['role'] && $u['role'] !== 'admin') { json_fail('Messages are between clients and freelancers.', 422); }
    $activeId = get_or_create_conversation($uid, $with);
}

$rows = db_all("SELECT c.id, c.last_message_at, c.created_at,
        (SELECT IF(m.body = '' AND m.file_id IS NOT NULL, '📎 Attachment', m.body) FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> ? AND m.read_at IS NULL) AS unread,
        (SELECT cm2.user_id FROM conversation_members cm2 WHERE cm2.conversation_id = c.id AND cm2.user_id <> ? LIMIT 1) AS other_id
    FROM conversations c JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC", [$uid, $uid, $uid]);
$list = [];
foreach ($rows as $r) {
    $o = user_mini((int) $r['other_id']);
    if (!$o) { continue; }
    if ($r['last_body'] === null && (int) $r['id'] !== $activeId) { continue; }   // hide empty conversations unless just opened
    $list[] = ['id' => (int) $r['id'], 'other' => $o, 'lastMessage' => $r['last_body'], 'lastAt' => iso($r['last_message_at'] ?: $r['created_at']), 'unread' => (int) $r['unread']];
}
json_ok('OK', ['conversations' => $list, 'activeId' => $activeId ?: null, 'unreadTotal' => unread_messages_total($uid)]);
