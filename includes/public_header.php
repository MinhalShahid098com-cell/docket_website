<?php
/** Header for guest pages (login, register...). Redirects logged-in users away when $guestOnly is true. */
if (!defined('DOCKET')) { define('DOCKET', true); }
$public = true;
$guestOnly = $guestOnly ?? false;
require_once __DIR__ . '/bootstrap.php';
if ($guestOnly && currentUser()) { redirect(dashboard_url()); }
include __DIR__ . '/header.php';
