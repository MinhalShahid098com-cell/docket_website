<?php
if (!defined('DOCKET')) { define('DOCKET', true); }
require_once __DIR__ . '/bootstrap.php';

/** Opens an admin page (shell + sidebar). */
function admin_start(string $key, string $title): array {
    global $page, $pageTitle, $roles, $public, $me, $cfg, $nav, $siteName;
    $page = $key; $pageTitle = $title; $roles = ['admin']; $public = false;
    require __DIR__ . '/header.php';
    return $me;
}
function admin_end(): void {
    global $scripts, $cfg, $me, $siteName, $page;
    $scripts = ['core.js', 'admin.js', 'polish.js'];
    require __DIR__ . '/footer.php';
}
function admin_pager(int $total, int $page, int $per): string { return pager_html($total, $page, $per, 'admin-pager'); }
function admin_like(string $q): string { return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%'; }
function admin_status_badge(string $s): string {
    $m = ['active' => 'badge-teal', 'open' => 'badge-teal', 'suspended' => 'badge-coral', 'removed' => 'badge-coral', 'pending' => 'badge-gold', 'in_progress' => 'badge-gold', 'completed' => 'badge-blue', 'closed' => 'badge-grey', 'draft' => 'badge-grey', 'resolved' => 'badge-teal', 'rejected' => 'badge-coral', 'accepted' => 'badge-teal', 'shortlisted' => 'badge-gold', 'withdrawn' => 'badge-grey', 'disputed' => 'badge-coral', 'cancelled' => 'badge-grey', 'paused' => 'badge-gold', 'under_review' => 'badge-gold', 'waiting' => 'badge-blue'];
    return '<span class="badge ' . ($m[$s] ?? 'badge-grey') . '"><span class="badge-dot"></span>' . e(ucfirst(str_replace('_', ' ', $s))) . '</span>';
}
