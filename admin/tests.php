<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-tests', 'Skill tests');
$rows = db_all("SELECT t.*, (SELECT COUNT(*) FROM skill_test_questions q WHERE q.test_id = t.id) AS qn,
    (SELECT COUNT(*) FROM skill_test_attempts a WHERE a.test_id = t.id AND a.status <> 'in_progress') AS tries,
    (SELECT COUNT(DISTINCT a.user_id) FROM skill_test_attempts a WHERE a.test_id = t.id AND a.passed = 1) AS passers FROM skill_tests t ORDER BY t.title");
?>
<div class="page-head"><div><h1>Skill tests</h1><p class="sub">Multiple-choice tests freelancers can pass to earn a verified-skill badge.</p></div><button class="btn btn-primary" data-test-edit="0">Add test</button></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Test</th><th>Questions</th><th>Pass mark</th><th>Time</th><th>Attempts</th><th>Passed by</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $t): $id = (int) $t['id']; ?>
<tr><td><b><?= e($t['title']) ?></b><div class="muted"><?= e((string) $t['skill_name']) ?></div></td><td><?= (int) $t['qn'] ?></td><td><?= (int) $t['pass_percent'] ?>%</td><td><?= (int) $t['time_limit_minutes'] ?> min</td><td><?= (int) $t['tries'] ?></td><td><?= (int) $t['passers'] ?></td>
<td><?= $t['is_active'] ? '<span class="badge badge-teal">Live</span>' : '<span class="badge badge-grey">Hidden</span>' ?></td>
<td><div class="table-actions"><button class="btn btn-outline" data-test-edit="<?= $id ?>">Edit</button><button class="btn btn-ghost" data-admin="api/admin/test.php" data-id="<?= $id ?>" data-do="toggle"><?= $t['is_active'] ? 'Hide' : 'Publish' ?></button>
<button class="btn btn-danger" data-admin="api/admin/test.php" data-id="<?= $id ?>" data-do="delete" data-confirm="Delete '<?= e($t['title']) ?>' and all attempts? Earned badges from it disappear." data-danger="1">Delete</button></div></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted" style="text-align:center;padding:30px;">No tests yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php admin_end(); ?>
