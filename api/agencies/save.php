<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$uid = (int) $u['id'];
$name = in_str('name', 100); $tag = in_str('tagline', 160); $desc = in_text('description', 2000);
if (mb_strlen($name) < 3) { json_fail('Give your agency a name (3+ characters).', 422, ['name' => 'Agency name required.']); }
$own = db_row('SELECT * FROM agencies WHERE owner_id = ?', [$uid]);
if (db_val('SELECT 1 FROM agencies WHERE name = ? AND owner_id <> ?', [$name, $uid])) { json_fail('That agency name is taken.', 422, ['name' => 'Name already in use.']); }
if ($own) {
    db_exec('UPDATE agencies SET name = ?, tagline = ?, description = ?, updated_at = ? WHERE id = ?', [$name, $tag ?: null, $desc ?: null, now(), $own['id']]);
    json_ok('Agency updated.', ['id' => (int) $own['id']]);
}
if (db_val("SELECT 1 FROM agency_members WHERE user_id = ? AND status = 'active' AND role = 'member'", [$uid])) { json_fail('Leave the agency you are a member of before creating your own.', 409); }
db()->beginTransaction();
$id = db_insert("INSERT INTO agencies (owner_id, name, tagline, description, status, created_at) VALUES (?,?,?,?, 'active', ?)", [$uid, $name, $tag ?: null, $desc ?: null, now()]);
db_exec("INSERT INTO agency_members (agency_id, user_id, role, status, share_percent, created_at, joined_at) VALUES (?,?,'owner','active',0,?,?)", [$id, $uid, now(), now()]);
db()->commit();
json_ok('Agency created. Invite your team from the Agency page.', ['id' => $id]);
