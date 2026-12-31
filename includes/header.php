<?php
/**
 * App shell header.
 * Set before including:  $page (nav key + JS view), $pageTitle, optional $roles (array), optional $public (bool)
 */
if (!defined('DOCKET')) { define('DOCKET', true); }
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/nav.php';

$public = $public ?? false;
$roles  = $roles ?? [];
$me = $public ? currentUser() : ($roles ? requireRole(...$roles) : requireLogin());
$page = $page ?? '';
$pageTitle = $pageTitle ?? 'Docket';
$siteName = setting('site_name', 'Docket');
$cfg = [
    'base' => base_url(), 'csrf' => csrf_token(), 'page' => $page,
    'user' => $me ? user_public($me) : null,
    'params' => array_map(fn($v) => is_scalar($v) ? (string) $v : '', $_GET),
    'unread' => $me ? ['notifications' => unread_notifications_total((int) $me['id']), 'messages' => unread_messages_total((int) $me['id'])] : null,
    'maxUpload' => MAX_UPLOAD_BYTES,
];
$nav = $me ? nav_for_role($me['role']) : [];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — <?= e($siteName) ?></title>
<?php if (!empty($seo)): ?>
<meta name="robots" content="index,follow">
<meta name="description" content="<?= e($seo['description'] ?? '') ?>">
<link rel="canonical" href="<?= e($seo['canonical'] ?? '') ?>">
<meta property="og:type" content="<?= e($seo['og_type'] ?? 'website') ?>"><meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?> — <?= e($siteName) ?>"><meta property="og:description" content="<?= e($seo['description'] ?? '') ?>"><meta property="og:url" content="<?= e($seo['canonical'] ?? '') ?>">
<?php if (!empty($seo['image'])): ?><meta property="og:image" content="<?= e($seo['image']) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary">
<?php if (!empty($seo['jsonld'])): ?><script type="application/ld+json"><?= json_encode($seo['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
<?php else: ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/docket.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/extra.css')) ?>">
</head>
<body class="app-body">
<?php if (setting('maintenance_notice', '') !== ''): ?><div class="site-notice"><?= e(setting('maintenance_notice')) ?></div><?php endif; ?>
<div id="app">
  <div class="app-topbar"><div class="wrap app-topbar-row">
    <?php if ($me): ?><button class="mobile-nav-toggle" data-action="toggle-sidebar" aria-label="Menu">☰</button><?php endif; ?>
    <a class="logo" href="<?= e(url($me ? dashboard_url($me) : 'index.php')) ?>" style="display:flex;align-items:center;gap:8px;">
      <svg class="logo-mark" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="5" width="26" height="22" rx="4" fill="#12203A"/><path d="M9 13H23M9 19H17" stroke="#EDEFE6" stroke-width="2.4" stroke-linecap="round"/></svg>
      <span><?= e($siteName) ?></span></a>
    <?php if ($me && $me['role'] !== 'admin'): ?>
    <form class="app-search" action="<?= e(url($me['role'] === 'client' ? 'pages/freelancers.php' : 'pages/jobs.php')) ?>" method="get" role="search">
      <input type="search" name="q" placeholder="<?= $me['role'] === 'client' ? 'Search freelancers and skills…' : 'Search jobs, skills, keywords…' ?>" aria-label="Search">
    </form>
    <?php endif; ?>
    <div class="topbar-spacer"></div>
    <?php if ($me): ?>
      <div class="dropdown" id="notifDropdown">
        <button class="icon-btn" data-action="toggle-notif" aria-label="Notifications">🔔<span class="icon-dot" id="notifDot" <?= $cfg['unread']['notifications'] ? '' : 'hidden' ?>></span></button>
        <div class="dropdown-panel" id="notifPanel"><div class="page-loading"><span class="spinner"></span></div></div>
      </div>
      <div class="dropdown" id="userDropdown">
        <button class="user-menu-btn" data-action="toggle-usermenu" aria-label="Account menu">
          <span class="avatar" style="background:var(--teal);width:32px;height:32px;font-size:12px;"><?= $me['avatar_path'] ? '<img alt="" src="' . e(url('uploads/profiles/' . $me['avatar_path'])) . '">' : e(initials($me['name'])) ?></span>
          <span class="user-menu-name"><?= e(explode(' ', $me['name'])[0]) ?></span>
        </button>
        <div class="dropdown-panel" id="userPanel">
          <div class="dd-head"><b><?= e($me['name']) ?></b><span><?= e($me['email']) ?></span></div>
          <?php if ($me['role'] === 'freelancer'): ?><a href="<?= e(url('pages/freelancer-profile.php?id=' . (int) $me['id'])) ?>">Public profile</a><?php endif; ?>
          <a href="<?= e(url(dashboard_url($me))) ?>">Dashboard</a>
          <?php if ($me['role'] !== 'admin'): ?><a href="<?= e(url('pages/profile.php')) ?>">Edit profile</a><a href="<?= e(url('pages/settings.php')) ?>">Settings</a><?php endif; ?>
          <a href="<?= e(url('pages/help.php')) ?>">Help &amp; support</a>
          <div class="divider" style="margin:6px 0;"></div>
          <button data-action="logout">Log out</button>
        </div>
      </div>
    <?php else: ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Log in</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Join free</a>
    <?php endif; ?>
  </div></div>
  <div class="app-shell">
    <?php if ($me && $nav): ?>
    <nav class="app-sidebar" id="appSidebar" aria-label="Main">
      <?php foreach ($nav as $group => $links): ?>
        <div class="sb-group"><div class="sb-label"><?= e($group) ?></div>
        <?php foreach ($links as [$file, $label, $icon, $key]): ?>
          <a class="sb-link <?= $key === $page ? 'active' : '' ?>" href="<?= e(url($file)) ?>"><span><?= $icon ?>&nbsp;&nbsp;<?= e($label) ?></span>
            <?php if ($key === 'messages'): ?><span class="sb-count" id="sbMsgCount" <?= $cfg['unread']['messages'] ? '' : 'hidden' ?>><?= (int) $cfg['unread']['messages'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?></div>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <main class="app-main"><div class="app-container" id="viewRoot">
