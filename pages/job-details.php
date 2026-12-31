<?php
define('DOCKET', true);
$page = 'job-details'; $pageTitle = 'Job details';
$roles = ['client','freelancer','admin'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
