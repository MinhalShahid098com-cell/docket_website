<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'GET']);
$cats = db_all("SELECT c.id, c.name, c.slug, c.accent,
    (SELECT COUNT(*) FROM jobs j WHERE j.category_id = c.id AND j.status = 'open') AS open_jobs
    FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name");
$skills = db_all("SELECT s.name, COUNT(js.job_id) AS n FROM skills s LEFT JOIN job_skills js ON js.skill_id = s.id GROUP BY s.id, s.name ORDER BY n DESC, s.name LIMIT 40");
json_ok('OK', [
    'categories' => array_map(fn($c) => ['id' => (int) $c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'accent' => $c['accent'], 'openJobs' => (int) $c['open_jobs']], $cats),
    'skills' => array_column($skills, 'name'),
]);
