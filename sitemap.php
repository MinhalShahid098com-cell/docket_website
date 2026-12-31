<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = [[abs_url(''), null, 'daily', '1.0'], [abs_url('browse-jobs.php'), null, 'hourly', '0.9'], [abs_url('talent.php'), null, 'daily', '0.8'], [abs_url('agencies.php'), null, 'daily', '0.7']];
foreach (db_all("SELECT id, COALESCE(updated_at, created_at) AS m FROM agencies WHERE status = 'active' LIMIT 5000") as $g) { $urls[] = [abs_url('agency.php?id=' . $g['id']), $g['m'], 'weekly', '0.6']; }
foreach (db_all('SELECT id FROM categories WHERE is_active = 1') as $c) { $urls[] = [abs_url('browse-jobs.php?category=' . $c['id']), null, 'daily', '0.7']; }
foreach (db_all("SELECT id, COALESCE(updated_at, created_at) AS m FROM jobs WHERE status = 'open' ORDER BY id DESC LIMIT 20000") as $j) { $urls[] = [abs_url('job.php?id=' . $j['id']), $j['m'], 'daily', '0.8']; }
foreach (db_all("SELECT id, COALESCE(updated_at, created_at) AS m FROM users WHERE role = 'freelancer' AND status = 'active' AND onboarded = 1 ORDER BY id DESC LIMIT 20000") as $f) { $urls[] = [abs_url('freelancer.php?id=' . $f['id']), $f['m'], 'weekly', '0.6']; }
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $mod, $freq, $prio]) {
    echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>' . ($mod ? '<lastmod>' . gmdate('Y-m-d', strtotime($mod . ' UTC')) . '</lastmod>' : '') . '<changefreq>' . $freq . '</changefreq><priority>' . $prio . "</priority></url>\n";
}
echo '</urlset>';
