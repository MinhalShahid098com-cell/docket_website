<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
$id = (int) ($_GET['id'] ?? 0);
$row = db_row(JOB_SELECT . " WHERE j.id = ? AND j.status = 'open'", [$id]);
$me = currentUser();
if (!$row) {
    http_response_code(404);
    $page = 'job'; $public = true; $scripts = ['core.js']; $pageTitle = 'Job not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><div class="es-icon">⌕</div><h3>This job is no longer open</h3><p>It may have been filled or closed.</p><a class="btn btn-primary" style="margin-top:12px;" href="' . e(url('browse-jobs.php')) . '">Browse open jobs</a></div>';
    require __DIR__ . '/includes/footer.php'; exit;
}
$skills = job_skill_names($id);
$company = $row['company'] ?: $row['client_name'];
$budget = ($row['budget_min'] && $row['budget_min'] != $row['budget_max'] ? fmt_money($row['budget_min']) . ' – ' : '') . fmt_money($row['budget_max']) . ($row['budget_type'] === 'hourly' ? '/hr' : ' fixed');
$ld = ['@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => $row['title'], 'description' => nl2br(e($row['description'])),
    'datePosted' => gmdate('Y-m-d', strtotime($row['created_at'] . ' UTC')), 'employmentType' => 'CONTRACTOR',
    'hiringOrganization' => ['@type' => 'Organization', 'name' => $company], 'identifier' => ['@type' => 'PropertyValue', 'name' => 'Docket', 'value' => (string) $id]];
if ($row['deadline']) { $ld['validThrough'] = $row['deadline']; }
if ($row['location_type'] === 'remote') { $ld['jobLocationType'] = 'TELECOMMUTE'; $ld['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => 'Worldwide']; }
if ($row['budget_type'] === 'hourly') { $ld['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => 'USD', 'value' => ['@type' => 'QuantitativeValue', 'minValue' => (float) $row['budget_min'], 'maxValue' => (float) $row['budget_max'], 'unitText' => 'HOUR']]; }
$page = 'job'; $public = true; $scripts = ['core.js']; $pageTitle = $row['title'];
$seo = ['description' => mb_strimwidth(preg_replace('/\s+/', ' ', $row['description']), 0, 155, '…') . ' Budget ' . $budget . '.', 'canonical' => abs_url('job.php?id=' . $id), 'og_type' => 'article', 'jsonld' => $ld];
require __DIR__ . '/includes/header.php';
$cta = '';
if (!$me) { $cta = '<a class="btn btn-primary btn-block" href="' . e(url('login.php?next=' . urlencode('pages/apply.php?job=' . $id))) . '">Log in to apply</a><a class="btn btn-outline btn-block" style="margin-top:8px;" href="' . e(url('register.php?role=freelancer')) . '">Create a free account</a>'; }
elseif ($me['role'] === 'freelancer') { $cta = '<a class="btn btn-primary btn-block" href="' . e(url('pages/apply.php?job=' . $id)) . '">Submit a proposal</a>'; }
else { $cta = '<a class="btn btn-outline btn-block" href="' . e(url('pages/job-details.php?id=' . $id)) . '">Open in your dashboard</a>'; }
?>
<div class="breadcrumb"><a href="<?= e(url('browse-jobs.php')) ?>">Jobs</a> / <?= e($row['title']) ?></div>
<div class="two-col"><div><article class="card">
  <h1 style="font-size:24px;"><?= e($row['title']) ?></h1>
  <div class="badge-row" style="margin-top:10px;"><span class="badge badge-gold"><?= e($budget) ?></span><span class="badge badge-grey"><?= e($row['experience_level']) ?> level</span>
    <?php if ($row['duration_estimate']): ?><span class="badge badge-grey"><?= e($row['duration_estimate']) ?></span><?php endif; ?>
    <span class="badge badge-grey"><?= $row['location_type'] === 'remote' ? 'Remote' : e(ucfirst($row['location_type'])) ?></span>
    <?php if ($row['category_name']): ?><a class="badge badge-grey" href="<?= e(url('browse-jobs.php?category=' . (int) $row['category_id'])) ?>"><?= e($row['category_name']) ?></a><?php endif; ?>
    <?php if ($row['deadline']): ?><span class="badge badge-grey">Deadline <?= e(gmdate('M j, Y', strtotime($row['deadline']))) ?></span><?php endif; ?></div>
  <div class="divider"></div><p style="white-space:pre-wrap;line-height:1.65;font-size:15px;"><?= e($row['description']) ?></p>
  <div class="divider"></div><h2 style="font-size:14px;margin-bottom:8px;">Skills</h2><div class="badge-row"><?php foreach ($skills as $s): ?><span class="skill-tag"><?= e($s) ?></span><?php endforeach; ?></div>
</article></div><div>
  <div class="card"><?= $cta ?><p class="fine-print" style="margin-top:12px;text-align:center;"><?= (int) $row['proposals_count'] ?> proposal<?= $row['proposals_count'] == 1 ? '' : 's' ?> so far · posted <?= e(time_ago($row['created_at'])) ?></p></div>
  <div class="card" style="margin-top:16px;"><h2 style="font-size:14px;margin-bottom:10px;">About the client</h2><b><?= e($company) ?></b><div class="fine-print"><?= e((string) $row['client_location']) ?></div>
    <div class="kv-row"><span>Payment</span><span><?= $row['client_pay_verified'] ? 'Verified ✓' : 'Not verified' ?></span></div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
