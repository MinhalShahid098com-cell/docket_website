<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$action = in_str('action', 10); $id = in_int('id');

if ($action === 'delete') {
    $c = db_row('SELECT * FROM categories WHERE id = ?', [$id]);
    if (!$c) { json_fail('Category not found.', 404); }
    $n = (int) db_val('SELECT COUNT(*) FROM jobs WHERE category_id = ?', [$id]);
    if ($n > 0) { json_fail("This category has $n job(s). Disable it instead of deleting.", 409); }
    db_exec('DELETE FROM categories WHERE id = ?', [$id]);
    log_admin('delete_category', 'category', $id, $c['name']);
    json_ok('Category deleted.');
}
if ($action === 'toggle') {
    $c = db_row('SELECT * FROM categories WHERE id = ?', [$id]);
    if (!$c) { json_fail('Category not found.', 404); }
    db_exec('UPDATE categories SET is_active = ? WHERE id = ?', [(int) $c['is_active'] ? 0 : 1, $id]);
    log_admin('toggle_category', 'category', $id, $c['name']);
    json_ok((int) $c['is_active'] ? 'Category disabled.' : 'Category enabled.');
}
if ($action !== 'save') { json_fail('Unknown action.', 422); }

$name = in_str('name', 100);
$accent = in_str('accent', 30, 'var(--teal)');
if (!in_array($accent, ['var(--teal)', 'var(--gold-dark)', 'var(--coral)', 'var(--blue)', 'var(--violet)', 'var(--teal-dark)'], true)) { $accent = 'var(--teal)'; }
if (mb_strlen($name) < 2) { json_fail('Enter a category name.', 422, ['name' => 'Name required.']); }
$slug = slugify($name);
$dupe = db_val('SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id <> ?', [$name, $slug, $id]);
if ($dupe) { json_fail('A category with that name already exists.', 422, ['name' => 'Already exists.']); }
if ($id) {
    if (!db_val('SELECT 1 FROM categories WHERE id = ?', [$id])) { json_fail('Category not found.', 404); }
    db_exec('UPDATE categories SET name = ?, slug = ?, accent = ?, sort_order = ? WHERE id = ?', [$name, $slug, $accent, in_int('sortOrder'), $id]);
    log_admin('edit_category', 'category', $id, $name);
    json_ok('Category updated.');
}
$id = db_insert('INSERT INTO categories (name, slug, accent, sort_order, is_active, created_at) VALUES (?,?,?,?,1,?)',
    [$name, $slug, $accent, (int) db_val('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories'), now()]);
log_admin('add_category', 'category', $id, $name);
json_ok('Category added.', ['id' => $id]);
