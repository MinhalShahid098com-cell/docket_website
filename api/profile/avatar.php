<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$files = uploaded_files('avatar');
if (!$files) { json_fail('Choose an image to upload.', 422); }
$res = save_upload($files[0], 'image', 'profiles', (int) $u['id'], 'avatar');
if (!$res['ok']) { json_fail($res['error'], 422); }
if ($u['avatar_path']) {
    $old = db_row("SELECT id FROM files WHERE stored_name = ? AND user_id = ?", [$u['avatar_path'], $u['id']]);
    if ($old) { delete_file_row((int) $old['id']); }
}
db_exec('UPDATE users SET avatar_path = ?, updated_at = ? WHERE id = ?', [$res['stored'], now(), $u['id']]);
json_ok('Profile photo updated.', ['avatar' => url('uploads/profiles/' . $res['stored'])]);
