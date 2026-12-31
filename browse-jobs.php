<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
$q = clean_str($_GET['q'] ?? '', 100); $cat = (int) ($_GET['category'] ?? 0); $type = $_GET['type'] ?? ''; $exp = $_GET['experience'] ?? '';
$where = ["j.status = 'open'"]; $p = [];
if ($q !== '') { $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%'; $where[] = '(j.title LIKE ? OR j.description LIKE ?)'; array_push($p, $like, $like); }
if ($cat > 0) { $where[] = 'j.category_id = ?'; $p[] = $cat; }
if (in_array($type, ['fixed', 'hourly'], true)) { $where[] = 'j.budget_type = ?'; $p[] = $type; }
if (in_array($exp, ['Entry', 'Intermediate', 'Expert'], true)) { $where[] = 'j.experience_level = ?'; $p[] = $exp; }
[$pg, $per, $off] = paginate_params(10);
$sqlWhere = implode(' AND ', $where);
$total = (int) db_val("SELECT COUNT(*) FROM jobs j WHERE $sqlWhere", $p);
$rows = db_all(JOB_SELECT . " WHERE $sqlWhere ORDER BY j.featured DESC, j.created_at DESC, j.id DESC LIMIT $per OFFSET $off", $p);
$jobs = [];
foreach ($rows as $r) { $r['skills'] = job_skill_names((int) $r['id']); $r['client_name'] = $r['client_name']; $jobs[] = $r; }
$cats = db_all("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name");
$catName = $cat ? (string) db_val('SELECT name FROM categories WHERE id = ?', [$cat]) : '';

$page = 'browse-jobs'; $public = true; $scripts = ['core.js'];
$pageTitle = ($catName ? $catName . ' jobs' : 'Browse freelance jobs') . ($pg > 1 ? ' — page ' . $pg : '');
$canon = abs_url('browse-jobs.php' . (($cat || $q === '' && false) ? '?category=' . $cat : ''));
$seo = ['description' => ($catName ? "Open $catName jobs" : 'Open freelance jobs') . ' on Docket — ' . $total . ' projects with clear budgets, from design and development to writing and marketing. Send a proposal free.',
        'canonical' => $cat && !$q ? abs_url('browse-jobs.php?category=' . $cat) . ($pg > 1 ? '&page=' . $pg : '') : abs_url('browse-jobs.php') . ($pg > 1 ? '?page=' . $pg : '')];
if ($q !== '' || $type || $exp) { $seo['canonical'] = abs_url('browse-jobs.php'); }
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1><?= e($catName ? $catName . ' jobs' : 'Browse freelance jobs') ?></h1><p class="sub"><?= number_format($total) ?> open job<?= $total === 1 ? '' : 's' ?> right now.</p></div></div>
<?= pub_cta('Create a free account to send proposals and get job alerts.', 'pages/jobs.php') ?>
<form method="get" class="filter-bar" role="search">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search jobs…" style="flex:1;min-width:200px;border:1px solid var(--line);border-radius:999px;padding:9px 16px;font:inherit;background:var(--paper-card);">
  <select name="category" class="filter-chip"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <select name="type" class="filter-chip"><option value="">Any type</option><option value="fixed" <?= $type === 'fixed' ? 'selected' : '' ?>>Fixed price</option><option value="hourly" <?= $type === 'hourly' ? 'selected' : '' ?>>Hourly</option></select>
  <select name="experience" class="filter-chip"><option value="">Any level</option><?php foreach (['Entry', 'Intermediate', 'Expert'] as $x): ?><option <?= $exp === $x ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary btn-sm" type="submit">Search</button>
</form>
<?php if (!$jobs): ?><div class="empty-state"><div class="es-icon">⌕</div><h3>No jobs match</h3><p>Try a different search.</p></div>
<?php else: ?><div class="grid grid-2"><?php foreach ($jobs as $j) { echo pub_job_card($j); } ?></div><?php endif; ?>
<?= pager_html($total, $pg, $per) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
