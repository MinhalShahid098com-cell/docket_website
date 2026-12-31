<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/public_ui.php';
$id = (int) ($_GET['id'] ?? 0);
$u = db_row("SELECT * FROM users WHERE id = ? AND role = 'freelancer' AND status = 'active' AND onboarded = 1", [$id]);
$me = currentUser();
if (!$u) {
    http_response_code(404); $page = 'freelancer'; $public = true; $scripts = ['core.js']; $pageTitle = 'Profile not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><div class="es-icon">☺</div><h3>Profile not found</h3><a class="btn btn-primary" style="margin-top:12px;" href="' . e(url('talent.php')) . '">Browse freelancers</a></div>';
    require __DIR__ . '/includes/footer.php'; exit;
}
$p = db_row('SELECT * FROM user_profiles WHERE user_id = ?', [$id]) ?: [];
$lv = freelancer_level($id, $u); $rt = rating_for($id); $skills = user_skill_names($id);
$portfolio = portfolio_for($id); $reviews = reviews_for($id); $tests = passed_tests($id); $ag = user_agency($id);
$name = public_name($u['name']);
$ld = ['@context' => 'https://schema.org', '@type' => 'Person', 'name' => $name, 'jobTitle' => (string) ($p['title'] ?? ''), 'description' => mb_strimwidth((string) ($p['bio'] ?? ''), 0, 300, '…'), 'url' => abs_url('freelancer.php?id=' . $id)];
if ($u['avatar_path']) { $ld['image'] = abs_url('uploads/profiles/' . $u['avatar_path']); }
if ($skills) { $ld['knowsAbout'] = $skills; }
if ($rt['count'] > 0) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rt['rating'], 'reviewCount' => $rt['count'], 'bestRating' => 5]; }
$page = 'freelancer'; $public = true; $scripts = ['core.js']; $pageTitle = $name . ($p['title'] ? ' — ' . $p['title'] : '');
$seo = ['description' => $name . ', ' . ($p['title'] ?: 'freelancer') . ' on Docket' . ($p['hourly_rate'] ? ' from ' . fmt_money($p['hourly_rate']) . '/hr' : '') . '. ' . mb_strimwidth((string) ($p['bio'] ?? ''), 0, 110, '…'),
        'canonical' => abs_url('freelancer.php?id=' . $id), 'og_type' => 'profile', 'jsonld' => $ld, 'image' => $u['avatar_path'] ? abs_url('uploads/profiles/' . $u['avatar_path']) : null];
require __DIR__ . '/includes/header.php';
$cta = !$me ? '<a class="btn btn-coral" href="' . e(url('login.php?next=' . urlencode('pages/freelancer-profile.php?id=' . $id))) . '">Log in to contact</a>'
     : ($me['role'] === 'client' ? '<a class="btn btn-coral" href="' . e(url('pages/freelancer-profile.php?id=' . $id)) . '">Invite or message</a>' : '<a class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.4);" href="' . e(url('pages/freelancer-profile.php?id=' . $id)) . '">Open in dashboard</a>');
?>
<div class="profile-banner"><div class="profile-head">
  <span class="avatar xl" style="background:var(--teal);"><?= $u['avatar_path'] ? '<img alt="" src="' . e(url('uploads/profiles/' . $u['avatar_path'])) . '">' : e(initials($u['name'])) ?></span>
  <div style="flex:1;min-width:220px;"><h1 style="font-size:26px;"><?= e($name) ?></h1><div style="opacity:.85;margin-top:2px;"><?= e((string) ($p['title'] ?? 'Freelancer')) ?><?= !empty($p['location']) ? ' · ' . e($p['location']) : '' ?></div>
    <div style="margin-top:8px;font-size:13px;opacity:.9;"><?= $rt['count'] ? '★ ' . number_format($rt['rating'], 1) . ' (' . $rt['count'] . ' review' . ($rt['count'] === 1 ? '' : 's') . ')' : 'No reviews yet' ?> · <?= (int) $lv['stats']['completed'] ?> job<?= $lv['stats']['completed'] === 1 ? '' : 's' ?> completed</div>
    <div class="badge-row" style="margin-top:10px;"><?= pub_level_pill($lv) ?><?php foreach ($lv['badges'] as $b): ?><span class="badge badge-grey" title="<?= e($b['desc']) ?>"><?= e($b['label']) ?></span><?php endforeach; ?></div></div>
  <div><?= $cta ?></div></div></div>
<div class="two-col" style="margin-top:20px;"><div>
  <div class="card"><h2 style="font-size:16px;margin-bottom:10px;">About</h2><p style="white-space:pre-wrap;font-size:14.5px;line-height:1.6;color:var(--ink-soft);"><?= e((string) ($p['bio'] ?? '')) ?></p>
    <?php if ($tests): ?><div class="divider"></div><h3 style="font-size:14px;margin-bottom:8px;">Verified skills</h3><div class="badge-row"><?php foreach ($tests as $t): ?><span class="badge badge-teal" title="Passed with <?= (int) $t['score'] ?>%">✓ <?= e($t['title']) ?></span><?php endforeach; ?></div><?php endif; ?>
    <?php if ($ag): ?><div class="divider"></div><h3 style="font-size:14px;margin-bottom:8px;">Agency</h3><a class="badge badge-violet" href="<?= e(url('agency.php?id=' . (int) $ag['id'])) ?>"><?= e($ag['name']) ?></a><?php endif; ?>
    <div class="divider"></div><h3 style="font-size:14px;margin-bottom:8px;">Skills</h3><div class="badge-row"><?php foreach ($skills as $s): ?><a class="skill-tag" href="<?= e(url('talent.php?skill=' . urlencode($s))) ?>"><?= e($s) ?></a><?php endforeach; ?></div></div>
  <?php if ($portfolio): ?><div class="card" style="margin-top:18px;"><h2 style="font-size:16px;margin-bottom:12px;">Portfolio</h2><div class="grid grid-2"><?php foreach ($portfolio as $it): ?>
    <div class="portfolio-item"><?= $it['image'] ? '<img class="thumb-img" style="border-radius:0;margin:0;height:150px;" alt="' . e($it['title']) . '" src="' . e($it['image']) . '">' : '<div class="portfolio-thumb" style="height:150px;background:linear-gradient(135deg,var(--teal),var(--blue));"></div>' ?>
    <div style="padding:12px 14px;"><b style="font-size:14px;"><?= e($it['title']) ?></b><p style="font-size:12.5px;color:var(--ink-soft);margin-top:4px;"><?= e(mb_strimwidth((string) $it['description'], 0, 120, '…')) ?></p></div></div><?php endforeach; ?></div></div><?php endif; ?>
  <div class="card" style="margin-top:18px;"><h2 style="font-size:16px;margin-bottom:6px;">Reviews</h2>
    <?php if (!$reviews): ?><p class="fine-print">No reviews yet.</p><?php endif; ?>
    <?php foreach ($reviews as $r): ?><div class="review-card"><div style="display:flex;justify-content:space-between;gap:10px;"><b style="font-size:14px;"><?= e(public_name($r['reviewer'])) ?></b><span class="stars"><?php for ($i = 1; $i <= 5; $i++) { echo '<span class="' . ($i <= round($r['rating']) ? '' : 'off') . '">★</span>'; } ?></span></div>
      <p style="font-size:13.5px;color:var(--ink-soft);margin-top:6px;"><?= e((string) $r['comment']) ?></p>
      <?php if ($r['reply']): ?><div style="margin:10px 0 0 16px;padding:10px 12px;background:var(--paper);border-radius:10px;font-size:13px;"><b><?= e($name) ?> replied:</b> <?= e($r['reply']) ?></div><?php endif; ?></div><?php endforeach; ?></div>
</div><div><div class="card"><h3 style="font-size:14px;margin-bottom:8px;">Details</h3>
  <div class="kv-row"><span>Hourly rate</span><span><?= !empty($p['hourly_rate']) ? e(fmt_money($p['hourly_rate'])) . '/hr' : '—' ?></span></div>
  <div class="kv-row"><span>Experience</span><span><?= e((string) ($p['experience_level'] ?? '')) ?></span></div>
  <div class="kv-row"><span>Availability</span><span><?= e((string) (($p['availability'] ?? '') ?: '—')) ?></span></div>
  <div class="kv-row"><span>Member since</span><span><?= e(gmdate('M Y', strtotime($u['created_at'] . ' UTC'))) ?></span></div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
