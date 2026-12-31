<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);

$where = ["u.role = 'freelancer'", "u.status = 'active'", 'u.onboarded = 1'];
$p = [];
if (($q = in_str('q', 80)) !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where[] = '(u.name LIKE ? OR up.title LIKE ? OR up.bio LIKE ? OR EXISTS (SELECT 1 FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = u.id AND s.name LIKE ?))';
    array_push($p, $like, $like, $like, $like);
}
if (($sk = in_str('skill', 60)) !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = u.id AND s.name = ?)'; $p[] = $sk;
}
if (in('minRate') !== null && in('minRate') !== '') { $where[] = 'up.hourly_rate >= ?'; $p[] = (float) in('minRate'); }
if (in('maxRate') !== null && in('maxRate') !== '') { $where[] = 'up.hourly_rate <= ?'; $p[] = (float) in('maxRate'); }
if (in_array(in_str('experience', 20), ['Entry', 'Intermediate', 'Expert'], true)) { $where[] = 'up.experience_level = ?'; $p[] = in_str('experience', 20); }

$sort = in_str('sort', 20, 'rating');
$order = ['rating' => 'avg_rating DESC, review_count DESC, u.id ASC', 'rate-low' => 'up.hourly_rate ASC', 'rate-high' => 'up.hourly_rate DESC', 'newest' => 'u.created_at DESC'][$sort] ?? 'avg_rating DESC, u.id ASC';

$perPage = min(30, max(1, in_int('perPage', 9)));
$page = max(1, in_int('page', 1));
$sqlWhere = implode(' AND ', $where);
$from = "FROM users u JOIN user_profiles up ON up.user_id = u.id";
$total = (int) db_val("SELECT COUNT(*) $from WHERE $sqlWhere", $p);
$rows = db_all("SELECT u.id, u.name, u.avatar_path, u.id_verified, up.title, up.bio, up.hourly_rate, up.location, up.experience_level,
        COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.reviewee_id = u.id),0) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.reviewee_id = u.id) AS review_count
    $from WHERE $sqlWhere ORDER BY $order LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $p);

$savedIds = array_column(db_all('SELECT freelancer_id FROM saved_freelancers WHERE user_id = ?', [$u['id']]), 'freelancer_id');
$list = array_map(function ($r) use ($savedIds) {
    return [
        'id' => (int) $r['id'], 'name' => $r['name'], 'initials' => initials($r['name']), 'avatar' => avatar_url($r['avatar_path']),
        'idVerified' => (bool) $r['id_verified'], 'title' => $r['title'], 'bio' => mb_substr((string) $r['bio'], 0, 140),
        'hourlyRate' => $r['hourly_rate'] !== null ? (float) $r['hourly_rate'] : null, 'location' => $r['location'],
        'experienceLevel' => $r['experience_level'], 'rating' => round((float) $r['avg_rating'], 2), 'reviewCount' => (int) $r['review_count'],
        'completedJobs' => completed_jobs_count((int) $r['id']), 'skills' => array_slice(user_skill_names((int) $r['id']), 0, 4),
        'level' => freelancer_level((int) $r['id'])['label'], 'levelKey' => freelancer_level((int) $r['id'])['key'],
        'saved' => in_array($r['id'], $savedIds),
    ];
}, $rows);
json_ok('OK', ['freelancers' => $list, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'pages' => max(1, (int) ceil($total / $perPage))]);
