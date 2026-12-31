<?php
/** Server-rendered pieces shared by the public (SEO) pages. */
if (!defined('DOCKET')) { exit; }

function pub_level_pill(array $lv): string {
    $cls = ['plus' => 'badge-violet', 'top' => 'badge-teal', 'rising' => 'badge-gold', 'new' => 'badge-grey'][$lv['key']] ?? 'badge-grey';
    return '<span class="badge ' . $cls . '">' . e($lv['label']) . '</span>';
}

function pub_job_card(array $j): string {
    $budget = fmt_money($j['budget_max']) . ($j['budget_type'] === 'hourly' ? '/hr' : ' fixed');
    $skills = '';
    foreach (array_slice($j['skills'], 0, 4) as $s) { $skills .= '<span class="skill-tag">' . e($s) . '</span>'; }
    return '<div class="job-card"><div class="job-card-top"><div style="min-width:0;"><a href="' . e(url('job.php?id=' . (int) $j['id'])) . '"><h3>' . e($j['title']) . '</h3></a>'
        . '<div class="badge-row"><span class="badge badge-gold">' . e($budget) . '</span><span class="badge badge-grey">' . e($j['experience_level']) . '</span>'
        . ($j['urgency'] === 'urgent' ? '<span class="badge badge-coral">Urgent</span>' : '') . '</div></div></div>'
        . '<p class="jc-desc">' . e(mb_strimwidth($j['description'], 0, 150, '…')) . '</p><div class="badge-row">' . $skills . '</div>'
        . '<div class="jc-meta"><span>' . e((string) $j['duration_estimate']) . '</span><span>' . (int) $j['proposals_count'] . ' proposals</span><span>' . e(time_ago($j['created_at'])) . '</span><span>' . e($j['company'] ?: $j['client_name']) . '</span></div></div>';
}

function pub_talent_card(array $f): string {
    $lv = freelancer_level((int) $f['id']);
    $av = $f['avatar_path'] ? '<img alt="" src="' . e(url('uploads/profiles/' . $f['avatar_path'])) . '">' : e(initials($f['name']));
    $skills = '';
    foreach (array_slice(user_skill_names((int) $f['id']), 0, 4) as $s) { $skills .= '<span class="skill-tag">' . e($s) . '</span>'; }
    return '<div class="talent-card"><div style="display:flex;gap:12px;align-items:center;"><a href="' . e(url('freelancer.php?id=' . (int) $f['id'])) . '"><span class="avatar" style="background:var(--teal);width:52px;height:52px;font-size:18px;">' . $av . '</span></a>'
        . '<div style="min-width:0;"><a href="' . e(url('freelancer.php?id=' . (int) $f['id'])) . '" style="font-weight:700;font-size:15px;">' . e(public_name($f['name'])) . '</a><div style="font-size:13px;color:var(--ink-soft);">' . e((string) $f['title']) . '</div></div></div>'
        . '<div class="badge-row" style="margin-top:10px;">' . pub_level_pill($lv) . ($f['id_verified'] ? '<span class="badge badge-teal">ID verified</span>' : '') . '</div>'
        . '<p style="font-size:13px;color:var(--ink-soft);margin:10px 0;min-height:36px;">' . e(mb_strimwidth((string) $f['bio'], 0, 120, '…')) . '</p><div class="badge-row">' . $skills . '</div>'
        . '<div class="jc-meta" style="margin-top:12px;padding-top:12px;"><span><b>' . ($f['hourly_rate'] ? fmt_money($f['hourly_rate']) . '/hr' : '—') . '</b></span><span>' . ((float) $f['avg_rating'] > 0 ? '★ ' . number_format((float) $f['avg_rating'], 1) : 'New') . '</span><span>' . e((string) $f['location']) . '</span></div></div>';
}

function pub_cta(string $text, string $next = ''): string {
    if (currentUser()) { return ''; }
    return '<div class="alert alert-info" style="margin-bottom:18px;justify-content:space-between;flex-wrap:wrap;gap:10px;"><span>' . e($text) . '</span><span><a class="btn btn-sm btn-primary" href="' . e(url('register.php')) . '">Join free</a> <a class="btn btn-sm btn-ghost" href="' . e(url('login.php' . ($next ? '?next=' . urlencode($next) : ''))) . '">Log in</a></span></div>';
}
