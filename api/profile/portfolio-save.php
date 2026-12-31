<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$uid = (int) $u['id'];
$id = in_int('id');
$title = in_str('title', 150);
$desc  = in_text('description', 2000);
$link  = in_str('projectUrl', 255);
$errors = [];
if (mb_strlen($title) < 2) { $errors['title'] = 'Give this project a title.'; }
if ($link !== '' && !preg_match('#^https?://#i', $link)) { $link = 'https://' . $link; }
if ($link !== '' && !valid_url($link)) { $errors['projectUrl'] = 'Enter a valid project URL.'; }
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

$existing = null;
if ($id) {
    $existing = db_row('SELECT * FROM portfolio_items WHERE id = ? AND user_id = ?', [$id, $uid]);
    if (!$existing) { json_fail('Portfolio item not found.', 404); }
}
$fileId = $existing['file_id'] ?? null;
$files = uploaded_files('image');
if ($files) {
    $res = save_upload($files[0], 'image', 'portfolios', $uid, 'portfolio');
    if (!$res['ok']) { json_fail($res['error'], 422); }
    if ($fileId) { delete_file_row((int) $fileId); }
    $fileId = $res['id'];
} elseif ($existing && in_bool('removeImage') && $fileId) {
    delete_file_row((int) $fileId); $fileId = null;
}
if ($existing) {
    db_exec('UPDATE portfolio_items SET title = ?, description = ?, project_url = ?, file_id = ?, updated_at = ? WHERE id = ?', [$title, $desc, $link ?: null, $fileId, now(), $id]);
} else {
    if ((int) db_val('SELECT COUNT(*) FROM portfolio_items WHERE user_id = ?', [$uid]) >= 30) { json_fail('You can add up to 30 portfolio items.', 422); }
    $id = db_insert('INSERT INTO portfolio_items (user_id, title, description, project_url, file_id, created_at) VALUES (?,?,?,?,?,?)', [$uid, $title, $desc, $link ?: null, $fileId, now()]);
    if ($fileId) { db_exec("UPDATE files SET related_type = 'portfolio', related_id = ? WHERE id = ?", [$id, $fileId]); }
}
json_ok($existing ? 'Portfolio item updated.' : 'Portfolio item added.', ['portfolio' => portfolio_for($uid)]);
