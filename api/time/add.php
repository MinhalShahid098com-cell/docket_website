<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$c = load_time_contract($u, in_int('contractId'), 'freelancer');
if ($c['status'] !== 'active') { json_fail('This contract is not active.', 409); }
$date = in_str('date', 10); $min = in_int('minutes'); $desc = in_str('description', 255);
$dt = DateTime::createFromFormat('Y-m-d', $date);
$errors = [];
if (!$dt || $dt->format('Y-m-d') !== $date) { $errors['date'] = 'Enter a valid date.'; }
elseif ($date > gmdate('Y-m-d')) { $errors['date'] = 'You cannot log time in the future.'; }
elseif ($date < gmdate('Y-m-d', time() - 31 * 86400) || $date < $c['start_date']) { $errors['date'] = 'That date is too far back (max 31 days, and not before the contract started).'; }
if ($min < 1 || $min > 960) { $errors['minutes'] = 'Enter between 1 minute and 16 hours.'; }
if ($desc === '') { $errors['description'] = 'Describe what you worked on.'; }
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }
$ws = week_start($date);
if (!sheet_editable(timesheet_for((int) $c['id'], $ws))) { json_fail('The timesheet for that week is already submitted.', 409); }
$dayTotal = (int) db_val('SELECT COALESCE(SUM(minutes),0) FROM time_entries WHERE user_id = ? AND work_date = ? AND ended_at IS NOT NULL', [$u['id'], $date]);
if ($dayTotal + $min > 960) { json_fail('You cannot log more than 16 hours in one day across all contracts.', 422, ['minutes' => 'That would exceed 16 h for the day.']); }
if ($c['weekly_limit']) {
    $left = (int) $c['weekly_limit'] * 60 - week_minutes((int) $c['id'], $ws);
    if ($min > $left) { json_fail('That exceeds the weekly limit of ' . (int) $c['weekly_limit'] . ' hours (' . fmt_hours(max(0, $left)) . ' h left this week).', 422, ['minutes' => 'Only ' . fmt_hours(max(0, $left)) . ' h left this week.']); }
}
$id = db_insert("INSERT INTO time_entries (contract_id, user_id, work_date, minutes, description, source, ended_at, created_at) VALUES (?,?,?,?,?,'manual',?,?)", [$c['id'], $u['id'], $date, $min, $desc, now(), now()]);
json_ok('Time added.', ['id' => $id]);
