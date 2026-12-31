<?php
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$b = base_url();
echo "User-agent: *\nAllow: /\n";
foreach (['pages/', 'admin/', 'api/', 'uploads/', 'download.php', 'login.php', 'register.php', 'forgot-password.php', 'reset-password.php', 'logout.php'] as $d) { echo 'Disallow: ' . $b . '/' . $d . "\n"; }
echo "\nSitemap: " . abs_url('sitemap.xml') . "\n";
