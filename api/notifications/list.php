<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$limit = min(100, max(1, in_int('limit', 10)));
$page = max(1, in_int('page', 1));
$only = in_bool('unread') ? ' AND is_read = 0' : '';
$total = (int) db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ?$only", [$u['id']]);
$rows = db_all("SELECT * FROM notifications WHERE user_id = ?$only ORDER BY id DESC LIMIT $limit OFFSET " . (($page - 1) * $limit), [$u['id']]);
json_ok('OK', [
    'notifications' => array_map(fn($n) => ['id' => (int) $n['id'], 'type' => $n['type'], 'body' => $n['body'], 'link' => $n['link'] ? url($n['link']) : null, 'read' => (bool) $n['is_read'], 'createdAt' => iso($n['created_at'])], $rows),
    'unread' => unread_notifications_total((int) $u['id']), 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $limit)),
]);
