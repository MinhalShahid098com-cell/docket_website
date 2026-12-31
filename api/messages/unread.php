<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
json_ok('OK', ['messages' => unread_messages_total((int) $u['id']), 'notifications' => unread_notifications_total((int) $u['id'])]);
