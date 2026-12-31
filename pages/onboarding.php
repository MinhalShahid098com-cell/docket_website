<?php
define('DOCKET', true);
$page = 'onboarding'; $pageTitle = 'Set up your profile';
$roles = ['client','freelancer'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
