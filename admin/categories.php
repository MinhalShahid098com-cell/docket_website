<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-categories', 'Categories');
$rows = db_all('SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.category_id = c.id) AS jobs_n FROM categories c ORDER BY c.sort_order, c.name');
?>
<div class="page-head"><div><h1>Categories</h1><p class="sub">Job categories shown on the marketplace.</p></div><button class="btn btn-primary" data-cat-edit="0">Add category</button></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Name</th><th>Slug</th><th>Jobs</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= e($c['accent']) ?>;margin-right:8px;"></span><b><?= e($c['name']) ?></b></td><td class="muted"><?= e($c['slug']) ?></td><td><?= (int) $c['jobs_n'] ?></td><td><?= $c['is_active'] ? '<span class="badge badge-teal">Enabled</span>' : '<span class="badge badge-grey">Disabled</span>' ?></td>
<td><div class="table-actions"><button class="btn btn-outline" data-cat-edit="<?= (int) $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-accent="<?= e($c['accent']) ?>" data-sort="<?= (int) $c['sort_order'] ?>">Edit</button>
<button class="btn btn-ghost" data-admin="api/admin/category.php" data-id="<?= (int) $c['id'] ?>" data-do="toggle"><?= $c['is_active'] ? 'Disable' : 'Enable' ?></button>
<button class="btn btn-danger" data-admin="api/admin/category.php" data-id="<?= (int) $c['id'] ?>" data-do="delete" data-confirm="Delete category '<?= e($c['name']) ?>'?" data-danger="1">Delete</button></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_end(); ?>
