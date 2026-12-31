<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
if (in_bool('all')) {
    db_exec('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$u['id']]);
} else {
    db_exec('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [in_int('id'), $u['id']]);
}
json_ok('OK', ['unread' => unread_notifications_total((int) $u['id'])]);
