<?php
/** Printable invoice / earnings statement for a released milestone (?milestone=ID) or a whole contract (?contract=ID). */
define('DOCKET', true);
require_once __DIR__ . '/../includes/bootstrap.php';
$u = requireLogin();
$mid = (int) ($_GET['milestone'] ?? 0); $cid = (int) ($_GET['contract'] ?? 0);
if ($mid) { $cid = (int) db_val('SELECT contract_id FROM contract_milestones WHERE id = ?', [$mid]); }
if (!$cid && (int) ($_GET['timesheet'] ?? 0)) { $cid = (int) db_val('SELECT contract_id FROM timesheets WHERE id = ?', [(int) $_GET['timesheet']]); }
$c = $cid ? contract_row_for($cid, $u) : null;
if (!$c) { http_response_code(404); exit('Invoice not found.'); }
$job = db_row('SELECT title FROM jobs WHERE id = ?', [$c['job_id']]);
$client = db_row('SELECT u.name, u.email, up.company, up.location FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id WHERE u.id = ?', [$c['client_id']]);
$free   = db_row('SELECT u.name, u.email, up.location FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id WHERE u.id = ?', [$c['freelancer_id']]);
$tsId = (int) ($_GET['timesheet'] ?? 0);
$asFreelancer = (int) $u['id'] !== (int) $c['client_id'] && $u['role'] !== 'admin';
if ((int) $u['id'] !== (int) $c['client_id'] && (int) $u['id'] !== (int) $c['freelancer_id'] && $u['role'] !== 'admin') { http_response_code(404); exit('Invoice not found.'); }  // team members see their statement via the payments page
$mine = $asFreelancer ? ' AND t.user_id = ' . (int) $u['id'] : '';
if ($c['type'] === 'hourly') {
    $rows = [];
    foreach (db_all("SELECT * FROM timesheets WHERE contract_id = ? AND status = 'approved'" . ($tsId ? ' AND id = ?' : '') . ' ORDER BY week_start', $tsId ? [$cid, $tsId] : [$cid]) as $ts) {
        $tx = db_row("SELECT COALESCE(SUM(t.gross),0) g, COALESCE(SUM(t.fee),0) f, COALESCE(SUM(t.net),0) n FROM transactions t WHERE t.timesheet_id = ? AND t.type = 'release'$mine", [$ts['id']]);
        $rows[] = ['id' => $ts['id'], 'title' => 'Week ' . gmdate('M j', strtotime($ts['week_start'] . ' UTC')) . ' – ' . gmdate('M j, Y', strtotime(week_end($ts['week_start']) . ' UTC')) . ' · ' . fmt_hours((int) $ts['minutes']) . ' h @ ' . m2($ts['rate']) . '/h',
            'released_at' => $ts['decided_at'], 'gross' => $asFreelancer ? $tx['g'] : $ts['amount'], 'fee' => $tx['f'], 'net' => $tx['n']];
    }
    $mid = 0;
} else {
    $rows = [];
    foreach (db_all("SELECT m.id, m.title, m.released_at FROM contract_milestones m WHERE m.contract_id = ? AND m.status = 'released'" . ($mid ? ' AND m.id = ?' : '') . ' ORDER BY m.sort_order, m.id', $mid ? [$cid, $mid] : [$cid]) as $m) {
        $tx = db_row("SELECT COALESCE(SUM(t.gross),0) g, COALESCE(SUM(t.fee),0) f, COALESCE(SUM(t.net),0) n FROM transactions t WHERE t.milestone_id = ? AND t.type = 'release'$mine", [$m['id']]);
        $rows[] = ['id' => $m['id'], 'title' => $m['title'], 'released_at' => $m['released_at'], 'gross' => $tx['g'], 'fee' => $tx['f'], 'net' => $tx['n']];
    }
}
$gross = array_sum(array_column($rows, 'gross')); $fee = array_sum(array_column($rows, 'fee')); $net = array_sum(array_column($rows, 'net'));
$number = $tsId ? 'DKT-T' . str_pad((string) $tsId, 5, '0', STR_PAD_LEFT) : ($mid ? 'DKT-' . str_pad((string) $cid, 5, '0', STR_PAD_LEFT) . '-' . str_pad((string) $mid, 5, '0', STR_PAD_LEFT) : 'DKT-C' . str_pad((string) $cid, 5, '0', STR_PAD_LEFT));
$date = $rows ? max(array_column($rows, 'released_at')) : now();
$site = setting('site_name', 'Docket');
function m2($n): string { return '$' . number_format((float) $n, 2); }
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= $asFreelancer ? 'Earnings statement' : 'Invoice' ?> <?= e($number) ?> — <?= e($site) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
 :root{--ink:#12203A;--soft:#5B6780;--line:#DCE0D2;--paper:#EDEFE6}
 *{box-sizing:border-box}body{margin:0;background:var(--paper);font-family:Inter,system-ui,sans-serif;color:var(--ink);font-size:14px}
 .sheet{max-width:820px;margin:28px auto;background:#fff;padding:44px;border-radius:14px;box-shadow:0 10px 30px -14px rgba(18,32,58,.3)}
 h1{font-family:'Space Grotesk',sans-serif;font-size:28px;margin:0}.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}
 .muted{color:var(--soft)}.grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:28px 0}
 table{width:100%;border-collapse:collapse;margin-top:8px}th,td{text-align:left;padding:12px 8px;border-bottom:1px solid var(--line)}th{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--soft)}
 td.n,th.n{text-align:right}.tot{margin-left:auto;width:min(340px,100%);margin-top:18px}.tot div{display:flex;justify-content:space-between;padding:6px 0}.tot .big{font-family:'Space Grotesk';font-size:20px;font-weight:700;border-top:2px solid var(--ink);margin-top:6px;padding-top:12px}
 .bar{max-width:820px;margin:18px auto 0;display:flex;gap:10px;justify-content:flex-end;padding:0 4px}.btn{background:var(--ink);color:#fff;border:0;border-radius:10px;padding:11px 20px;font:600 14px Inter;cursor:pointer;text-decoration:none}.btn.o{background:#fff;color:var(--ink);border:1px solid var(--line)}
 .paid{display:inline-block;border:2px solid #2F6B5E;color:#2F6B5E;border-radius:8px;padding:2px 12px;font-weight:700;letter-spacing:.1em;transform:rotate(-4deg);margin-top:10px}
 @media(max-width:640px){.sheet{padding:22px;margin:10px}.grid{grid-template-columns:1fr}}
 @media print{body{background:#fff}.bar{display:none}.sheet{box-shadow:none;margin:0;padding:0;max-width:none}}
</style></head><body>
<div class="bar"><a class="btn o" href="<?= e(url('pages/contract-details.php?id=' . $cid)) ?>">← Back to contract</a><button class="btn" onclick="window.print()">Print / Save as PDF</button></div>
<div class="sheet">
  <div class="top"><div><h1><?= $asFreelancer ? 'Earnings statement' : 'Invoice' ?></h1><div class="muted" style="margin-top:6px;"><?= e($number) ?></div><?php if ($rows): ?><span class="paid">PAID</span><?php endif; ?></div>
  <div style="text-align:right;"><b style="font-family:'Space Grotesk';font-size:20px;"><?= e($site) ?></b><div class="muted">Issued <?= e(gmdate('M j, Y', strtotime($date . ' UTC'))) ?></div></div></div>
  <div class="grid"><div><div class="muted">Billed to</div><b><?= e($client['company'] ?: $client['name']) ?></b><div><?= e($client['name']) ?></div><div class="muted"><?= e($client['email']) ?></div><div class="muted"><?= e((string) $client['location']) ?></div></div>
  <div><div class="muted">Freelancer</div><b><?= e($free['name']) ?></b><div class="muted"><?= e($free['email']) ?></div><div class="muted"><?= e((string) $free['location']) ?></div></div></div>
  <div class="muted">Project</div><div style="font-weight:600;margin-bottom:10px;"><?= e($job['title']) ?></div>
  <?php if (!$rows): ?><p class="muted" style="padding:30px 0;">No payments have been released on this contract yet. Invoices appear after the client releases a milestone.</p>
  <?php else: ?>
  <table><thead><tr><th><?= $c['type'] === 'hourly' ? 'Billing period' : 'Milestone' ?></th><th>Released</th><th class="n">Amount</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e(gmdate('M j, Y', strtotime($r['released_at'] . ' UTC'))) ?></td><td class="n"><?= e(m2($r['gross'])) ?></td></tr><?php endforeach; ?></tbody></table>
  <div class="tot"><div><span>Subtotal</span><span><?= e(m2($gross)) ?></span></div>
  <?php if ($asFreelancer): ?><div><span>Docket service fee</span><span>−<?= e(m2($fee)) ?></span></div><div class="big"><span>You received</span><span><?= e(m2($net)) ?></span></div>
  <?php else: ?><div class="big"><span>Total paid</span><span><?= e(m2($gross)) ?></span></div><?php endif; ?></div>
  <p class="muted" style="margin-top:28px;font-size:12px;">Payments on this installation are simulated by the escrow ledger; this document records the ledger entries for the contract.</p>
  <?php endif; ?>
</div></body></html>
