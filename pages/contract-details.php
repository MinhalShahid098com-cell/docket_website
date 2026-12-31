<?php
define('DOCKET', true);
$page = 'contract-details'; $pageTitle = 'Contract';
$roles = ['client','freelancer'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
