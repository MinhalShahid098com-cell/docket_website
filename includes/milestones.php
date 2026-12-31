<?php
if (!defined('DOCKET')) { exit; }

/** Loads milestone + contract (locked) for the acting user. Fails with JSON when not allowed. */
function load_milestone_for(array $u, int $milestoneId, string $party): array {
    $m = db_row('SELECT * FROM contract_milestones WHERE id = ? FOR UPDATE', [$milestoneId]);
    $c = $m ? db_row('SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ? FOR UPDATE', [$m['contract_id']]) : null;
    if (!$m || !$c) { db()->rollBack(); json_fail('Milestone not found.', 404); }
    $isClient = (int) $c['client_id'] === (int) $u['id'];
    $isFree   = is_freelancer_side($c, (int) $u['id']);
    if (($party === 'client' && !$isClient) || ($party === 'freelancer' && !$isFree)) { db()->rollBack(); json_fail('Milestone not found.', 404); }
    if (!in_array($c['status'], ['active'], true)) {
        db()->rollBack();
        json_fail($c['status'] === 'paused' ? 'This contract is paused.' : ($c['status'] === 'disputed' ? 'This contract is under dispute.' : 'This contract is not active.'), 409);
    }
    return [$m, $c];
}

/** After a release: mark contract + job completed when everything is paid. */
function complete_contract_if_done(int $contractId): bool {
    $left = (int) db_val("SELECT COUNT(*) FROM contract_milestones WHERE contract_id = ? AND status NOT IN ('released','cancelled')", [$contractId]);
    $paid = (int) db_val("SELECT COUNT(*) FROM contract_milestones WHERE contract_id = ? AND status = 'released'", [$contractId]);
    if ($left === 0 && $paid > 0) {
        db_exec("UPDATE contracts SET status = 'completed', end_date = ?, updated_at = ? WHERE id = ? AND status = 'active'", [gmdate('Y-m-d'), now(), $contractId]);
        $jobId = (int) db_val('SELECT job_id FROM contracts WHERE id = ?', [$contractId]);
        $openContracts = (int) db_val("SELECT COUNT(*) FROM contracts WHERE job_id = ? AND status IN ('active','paused','disputed')", [$jobId]);
        if ($openContracts === 0) { db_exec("UPDATE jobs SET status = 'completed', updated_at = ? WHERE id = ? AND status = 'in_progress'", [now(), $jobId]); }
        return true;
    }
    return false;
}
