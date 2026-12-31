<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
$id = (int) ($_GET['id'] ?? 0);
$a = db_row("SELECT a.*, o.name AS owner FROM agencies a JOIN users o ON o.id = a.owner_id WHERE a.id = ? AND a.status = 'active'", [$id]);
$me = currentUser();
if (!$a) { http_response_code(404); $page = 'agency'; $public = true; $scripts = ['core.js']; $pageTitle = 'Agency not found'; require __DIR__ . '/includes/header.php'; echo '<div class="empty-state"><div class="es-icon">⚑</div><h3>Agency not found</h3><a class="btn btn-primary" style="margin-top:12px;" href="' . e(url('agencies.php')) . '">Browse agencies</a></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$members = db_all("SELECT us.id, us.name, us.avatar_path, am.role, up.title FROM agency_members am JOIN users us ON us.id = am.user_id LEFT JOIN user_profiles up ON up.user_id = us.id WHERE am.agency_id = ? AND am.status = 'active' AND us.status = 'active' AND us.onboarded = 1 ORDER BY am.role = 'owner' DESC, us.name", [$id]);
$rev = db_row("SELECT ROUND(AVG(r.rating),2) AS avg, COUNT(*) AS n FROM reviews r JOIN contracts c ON c.id = r.contract_id WHERE c.agency_id = ? AND r.reviewee_id = c.freelancer_id", [$id]);
$done = (int) db_val("SELECT COUNT(*) FROM contracts WHERE agency_id = ? AND status = 'completed'", [$id]);
$skills = db_all("SELECT s.name, COUNT(*) n FROM agency_members am JOIN user_skills us ON us.user_id = am.user_id JOIN skills s ON s.id = us.skill_id WHERE am.agency_id = ? AND am.status = 'active' GROUP BY s.id, s.name ORDER BY n DESC, s.name LIMIT 12", [$id]);
$ld = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $a['name'], 'description' => mb_strimwidth((string) ($a['description'] ?: $a['tagline']), 0, 300, '…'), 'url' => abs_url('agency.php?id=' . $id), 'numberOfEmployees' => ['@type' => 'QuantitativeValue', 'value' => count($members)]];
if ((int) $rev['n'] > 0) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (float) $rev['avg'], 'reviewCount' => (int) $rev['n'], 'bestRating' => 5]; }
$page = 'agency'; $public = true; $scripts = ['core.js']; $pageTitle = $a['name'] . ' — freelance agency';
$seo = ['description' => $a['name'] . ': ' . mb_strimwidth((string) ($a['tagline'] ?: $a['description']), 0, 140, '…') . ' Team of ' . count($members) . ' on Docket.', 'canonical' => abs_url('agency.php?id=' . $id), 'jsonld' => $ld];
require __DIR__ . '/includes/header.php';
?>
<div class="profile-banner"><div class="profile-head"><span class="avatar xl" style="background:var(--violet);"><?= e(initials($a['name'])) ?></span>
 <div style="flex:1;min-width:220px;"><h1 style="font-size:26px;"><?= e($a['name']) ?></h1><div style="opacity:.85;margin-top:2px;"><?= e((string) $a['tagline']) ?></div>
 <div style="margin-top:8px;font-size:13px;opacity:.9;"><?= (int) $rev['n'] ? '★ ' . number_format((float) $rev['avg'], 1) . ' (' . (int) $rev['n'] . ' reviews) · ' : '' ?><?= $done ?> project<?= $done === 1 ? '' : 's' ?> completed · <?= count($members) ?> team member<?= count($members) === 1 ? '' : 's' ?></div></div>
 <div><?= $me ? '<a class="btn btn-coral" href="' . e(url('pages/messages.php?with=' . (int) $a['owner_id'])) . '">Message the team lead</a>' : '<a class="btn btn-coral" href="' . e(url('login.php?next=' . urlencode('pages/messages.php?with=' . (int) $a['owner_id']))) . '">Log in to contact</a>' ?></div></div></div>
<div class="two-col" style="margin-top:20px;"><div>
 <div class="card"><h2 style="font-size:16px;margin-bottom:10px;">About</h2><p style="white-space:pre-wrap;font-size:14.5px;line-height:1.6;color:var(--ink-soft);"><?= e((string) $a['description']) ?></p>
  <div class="divider"></div><h3 style="font-size:14px;margin-bottom:8px;">Team skills</h3><div class="badge-row"><?php foreach ($skills as $s): ?><span class="skill-tag"><?= e($s['name']) ?></span><?php endforeach; ?></div></div>
 <div class="card" style="margin-top:18px;"><h2 style="font-size:16px;margin-bottom:12px;">Team</h2><div class="grid grid-2"><?php foreach ($members as $m): ?>
  <a class="talent-card" href="<?= e(url('freelancer.php?id=' . (int) $m['id'])) ?>" style="display:flex;gap:12px;align-items:center;color:inherit;"><span class="avatar" style="background:var(--teal);width:44px;height:44px;"><?= $m['avatar_path'] ? '<img alt="" src="' . e(url('uploads/profiles/' . $m['avatar_path'])) . '">' : e(initials($m['name'])) ?></span>
  <div><b><?= e(public_name($m['name'])) ?></b> <?= $m['role'] === 'owner' ? '<span class="badge badge-violet" style="font-size:10px;">Lead</span>' : '' ?><div style="font-size:12.5px;color:var(--ink-soft);"><?= e((string) $m['title']) ?></div></div></a><?php endforeach; ?></div></div>
</div><div><div class="card"><h3 style="font-size:14px;margin-bottom:8px;">Why hire a team?</h3><p style="font-size:13.5px;color:var(--ink-soft);">Agencies bring several specialists under one contract, one lead to talk to, and one invoice. Payment is split fairly among the team behind the scenes.</p>
 <a class="btn btn-outline btn-block" style="margin-top:12px;" href="<?= e(url('agencies.php')) ?>">All agencies</a></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
