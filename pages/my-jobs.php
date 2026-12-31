<?php
define('DOCKET', true);
$page = 'my-jobs'; $pageTitle = 'My jobs';
$roles = ['client'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-loading"><span class="spinner"></span> Loading…</div>
<?php require __DIR__ . '/../includes/footer.php';
