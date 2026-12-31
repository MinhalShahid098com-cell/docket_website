<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/bootstrap.php';
if ((currentUser()['role'] ?? '') === 'admin') { redirect('admin/index.php'); }
$page = 'dashboard'; $pageTitle = 'Dashboard';
$roles = ['client','freelancer'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
