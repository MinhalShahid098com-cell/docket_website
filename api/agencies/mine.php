<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['freelancer']]);
$uid = (int) $u['id'];
$invites = db_all("SELECT a.id, a.name, a.tagline, am.share_percent, o.name AS owner FROM agency_members am JOIN agencies a ON a.id = am.agency_id JOIN users o ON o.id = a.owner_id WHERE am.user_id = ? AND am.status = 'invited' AND a.status = 'active'", [$uid]);
$ag = user_agency($uid);
$out = ['invites' => array_map(fn($i) => ['agencyId' => (int) $i['id'], 'name' => $i['name'], 'tagline' => $i['tagline'], 'share' => (float) $i['share_percent'], 'owner' => $i['owner']], $invites), 'agency' => null];
if ($ag) {
    $aid = (int) $ag['id']; $isOwner = $ag['my_role'] === 'owner';
    $members = db_all("SELECT am.*, us.name, us.avatar_path, up.title FROM agency_members am JOIN users us ON us.id = am.user_id LEFT JOIN user_profiles up ON up.user_id = us.id WHERE am.agency_id = ? ORDER BY am.role = 'owner' DESC, am.status, us.name", [$aid]);
    $totalShare = 0.0; foreach ($members as $m) { if ($m['role'] === 'member') { $totalShare += (float) $m['share_percent']; } }
    $out['agency'] = ['id' => $aid, 'name' => $ag['name'], 'tagline' => $ag['tagline'], 'description' => $ag['description'], 'myRole' => $ag['my_role'],
        'ownerShare' => round(100 - $totalShare, 2),
        'members' => array_map(fn($m) => ['userId' => (int) $m['user_id'], 'name' => $m['name'], 'title' => $m['title'], 'role' => $m['role'], 'status' => $m['status'],
            'share' => $m['role'] === 'owner' ? round(100 - $totalShare, 2) : (float) $m['share_percent'], 'avatar' => avatar_url($m['avatar_path']), 'initials' => initials($m['name']), 'isMe' => (int) $m['user_id'] === $uid], $members),
        'contracts' => array_map(fn($c) => ['id' => (int) $c['id'], 'jobTitle' => $c['title'], 'type' => $c['type'], 'status' => $c['status']],
            db_all("SELECT c.id, c.type, c.status, j.title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.agency_id = ? ORDER BY c.id DESC LIMIT 20", [$aid])),
        'billed' => (float) db_val("SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE c.agency_id = ? AND t.type = 'release'", [$aid]),
        'myEarnings' => (float) db_val("SELECT COALESCE(SUM(t.net),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE c.agency_id = ? AND t.type = 'release' AND t.user_id = ?", [$aid, $uid]),
    ];
}
json_ok('OK', $out);
