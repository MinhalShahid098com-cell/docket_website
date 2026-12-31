<?php
define('DOCKET', true);
$page = 'messages'; $pageTitle = 'Messages';
$roles = ['client','freelancer'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
