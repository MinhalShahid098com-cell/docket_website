<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client']]);
$rows = db_all("SELECT u.id, u.name, u.avatar_path, u.id_verified, up.title, up.hourly_rate, up.location,
        COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.reviewee_id = u.id),0) AS avg_rating
    FROM saved_freelancers sf JOIN users u ON u.id = sf.freelancer_id JOIN user_profiles up ON up.user_id = u.id
    WHERE sf.user_id = ? AND u.status = 'active' ORDER BY sf.created_at DESC", [$u['id']]);
json_ok('OK', ['freelancers' => array_map(fn($r) => [
    'id' => (int) $r['id'], 'name' => $r['name'], 'initials' => initials($r['name']), 'avatar' => avatar_url($r['avatar_path']), 'idVerified' => (bool) $r['id_verified'],
    'title' => $r['title'], 'hourlyRate' => $r['hourly_rate'] !== null ? (float) $r['hourly_rate'] : null, 'location' => $r['location'], 'rating' => round((float) $r['avg_rating'], 2), 'saved' => true,
], $rows)]);
