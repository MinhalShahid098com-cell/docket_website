<?php
/** Access-controlled file download for job attachments & milestone deliverables. */
define('DOCKET', true);
require_once __DIR__ . '/includes/bootstrap.php';
$u = currentUser();
if (!$u) { http_response_code(401); exit('Please log in.'); }
$id = (int) ($_GET['id'] ?? 0);
$f = db_row('SELECT * FROM files WHERE id = ?', [$id]);
if (!$f) { http_response_code(404); exit('File not found.'); }

$allowed = ($u['role'] === 'admin') || ((int) $f['user_id'] === (int) $u['id']);
if (!$allowed && $f['related_type'] === 'job') {
    $job = db_row('SELECT client_id, status FROM jobs WHERE id = ?', [(int) $f['related_id']]);
    if ($job) {
        if ($job['status'] === 'open') { $allowed = true; }              // public job post: any logged-in user
        elseif ((int) $job['client_id'] === (int) $u['id']) { $allowed = true; }
        else {
            $allowed = (bool) db_val('SELECT 1 FROM job_applications WHERE job_id = ? AND freelancer_id = ? LIMIT 1', [(int) $f['related_id'], $u['id']])
                    || (bool) db_val('SELECT 1 FROM contracts WHERE job_id = ? AND freelancer_id = ? LIMIT 1', [(int) $f['related_id'], $u['id']]);
        }
    }
} elseif (!$allowed && $f['related_type'] === 'message') {
    $allowed = (bool) db_val('SELECT 1 FROM messages m JOIN conversation_members cm ON cm.conversation_id = m.conversation_id WHERE m.id = ? AND cm.user_id = ?', [(int) $f['related_id'], $u['id']]);
} elseif (!$allowed && $f['related_type'] === 'milestone') {
    $allowed = (bool) db_val('SELECT 1 FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id
        WHERE m.id = ? AND (c.client_id = ? OR ' . CONTRACT_FREELANCER_SQL . ')', [(int) $f['related_id'], $u['id'], $u['id'], $u['id']]);
} elseif (!$allowed && in_array($f['folder'], ['profiles', 'portfolios'], true)) {
    $allowed = true;
}
if (!$allowed) { http_response_code(403); exit('You do not have access to this file.'); }

$path = __DIR__ . '/uploads/' . $f['folder'] . '/' . $f['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('File missing.'); }
$inline = strpos($f['mime'], 'image/') === 0 || $f['mime'] === 'application/pdf';
header('Content-Type: ' . $f['mime']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($f['original_name']) . '"');
readfile($path);
