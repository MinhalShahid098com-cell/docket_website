<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
[$pg, $per, $off] = paginate_params(9);
$total = (int) db_val("SELECT COUNT(*) FROM agencies WHERE status = 'active'");
$rows = db_all("SELECT a.*, o.name AS owner, (SELECT COUNT(*) FROM agency_members m WHERE m.agency_id = a.id AND m.status = 'active') AS members,
    (SELECT COUNT(*) FROM contracts c WHERE c.agency_id = a.id AND c.status = 'completed') AS done
    FROM agencies a JOIN users o ON o.id = a.owner_id WHERE a.status = 'active' ORDER BY a.id DESC LIMIT $per OFFSET $off");
$page = 'agencies'; $public = true; $scripts = ['core.js']; $pageTitle = 'Hire a freelance agency';
$seo = ['description' => 'Hire a team of vetted freelancers on Docket. ' . $total . ' agencies ready to take on your project.', 'canonical' => abs_url('agencies.php') . ($pg > 1 ? '?page=' . $pg : '')];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Hire a freelance agency</h1><p class="sub"><?= number_format($total) ?> team<?= $total === 1 ? '' : 's' ?> of freelancers who work together.</p></div></div>
<?= pub_cta('Create a free account to post a job and receive proposals from agencies.', 'pages/post-job.php') ?>
<?php if (!$rows): ?><div class="empty-state"><div class="es-icon">⚑</div><h3>No agencies yet</h3></div><?php else: ?><div class="grid grid-3"><?php foreach ($rows as $a): ?>
<a class="talent-card" href="<?= e(url('agency.php?id=' . (int) $a['id'])) ?>" style="display:block;color:inherit;"><h3 style="font-size:17px;"><?= e($a['name']) ?></h3><p style="font-size:13px;color:var(--ink-soft);margin:6px 0 10px;min-height:36px;"><?= e((string) $a['tagline']) ?></p>
<div class="badge-row"><span class="badge badge-grey"><?= (int) $a['members'] ?> member<?= $a['members'] == 1 ? '' : 's' ?></span><span class="badge badge-teal"><?= (int) $a['done'] ?> completed</span></div></a><?php endforeach; ?></div><?php endif; ?>
<?= pager_html($total, $pg, $per) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
