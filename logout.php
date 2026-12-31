<?php
/** Non-JS logout fallback: requires the session CSRF token (?t=...). The app itself logs out via api/auth/logout.php. */
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
$t = (string) ($_GET['t'] ?? $_POST['_csrf'] ?? '');
if (isLoggedIn() && !hash_equals($_SESSION['_csrf'] ?? '', $t)) {
    http_response_code(419);
    $page = 'logout'; $pageTitle = 'Log out'; $public = true;
    include __DIR__ . '/includes/header.php'; ?>
    <div class="center-pane"><div class="auth-card" style="text-align:center;"><h1 style="font-size:20px;">Log out of Docket?</h1>
    <form method="post" style="margin-top:18px;"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Yes, log me out</button></form></div></div>
    <?php include __DIR__ . '/includes/footer.php'; exit;
}
logout_user();
redirect('index.php');
