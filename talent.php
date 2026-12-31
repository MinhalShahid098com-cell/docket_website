<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
$q = clean_str($_GET['q'] ?? '', 80); $skill = clean_str($_GET['skill'] ?? '', 60);
$where = ["u.role = 'freelancer'", "u.status = 'active'", 'u.onboarded = 1']; $p = [];
if ($q !== '') { $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%'; $where[] = '(up.title LIKE ? OR up.bio LIKE ? OR EXISTS (SELECT 1 FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = u.id AND s.name LIKE ?))'; array_push($p, $like, $like, $like); }
if ($skill !== '') { $where[] = 'EXISTS (SELECT 1 FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = u.id AND s.name = ?)'; $p[] = $skill; }
[$pg, $per, $off] = paginate_params(9);
$w = implode(' AND ', $where);
$total = (int) db_val("SELECT COUNT(*) FROM users u JOIN user_profiles up ON up.user_id = u.id WHERE $w", $p);
$rows = db_all("SELECT u.id, u.name, u.avatar_path, u.id_verified, up.title, up.bio, up.hourly_rate, up.location,
    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.reviewee_id = u.id),0) AS avg_rating
    FROM users u JOIN user_profiles up ON up.user_id = u.id WHERE $w ORDER BY avg_rating DESC, u.id ASC LIMIT $per OFFSET $off", $p);
$page = 'talent'; $public = true; $scripts = ['core.js']; $pageTitle = $skill ? "$skill freelancers" : 'Hire top freelancers';
$seo = ['description' => 'Browse ' . $total . ' freelancers on Docket — designers, developers, writers, marketers and more. See ratings, rates and portfolios before you hire.', 'canonical' => abs_url('talent.php') . ($skill && !$q ? '?skill=' . urlencode($skill) : '') . ($pg > 1 ? ($skill && !$q ? '&' : '?') . 'page=' . $pg : '')];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1><?= e($skill ? "$skill freelancers" : 'Hire top freelancers') ?></h1><p class="sub"><?= number_format($total) ?> freelancer<?= $total === 1 ? '' : 's' ?> available.</p></div></div>
<?= pub_cta('Create a free account to message freelancers and post a job.', 'pages/post-job.php') ?>
<form method="get" class="filter-bar" role="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by title, bio or skill…" style="flex:1;min-width:200px;border:1px solid var(--line);border-radius:999px;padding:9px 16px;font:inherit;background:var(--paper-card);"><?php if ($skill): ?><input type="hidden" name="skill" value="<?= e($skill) ?>"><?php endif; ?><button class="btn btn-primary btn-sm" type="submit">Search</button></form>
<?php if (!$rows): ?><div class="empty-state"><div class="es-icon">⌕</div><h3>No freelancers found</h3></div><?php else: ?><div class="grid grid-3"><?php foreach ($rows as $f) { echo pub_talent_card($f); } ?></div><?php endif; ?>
<?= pager_html($total, $pg, $per) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
