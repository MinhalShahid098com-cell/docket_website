<?php
/** Job input validation shared by create/update. */
if (!defined('DOCKET')) { exit; }

function job_input_validate(): array {
    $errors = [];
    $d = [
        'title' => in_str('title', 150), 'description' => in_text('description', 5000),
        'categoryId' => in_int('categoryId'), 'subcategory' => in_str('subcategory', 100),
        'budgetType' => in_str('budgetType', 10, 'fixed'), 'budgetMin' => (float) in('budgetMin', 0), 'budgetMax' => (float) in('budgetMax', 0),
        'durationEstimate' => in_str('durationEstimate', 60), 'experienceLevel' => in_str('experienceLevel', 20, 'Intermediate'),
        'deadline' => in_str('deadline', 10), 'locationType' => in_str('locationType', 20, 'remote'),
        'numFreelancers' => max(1, min(20, in_int('numFreelancers', 1))), 'urgency' => in_str('urgency', 10, 'standard'),
        'nda' => in_bool('nda') ? 1 : 0, 'skills' => in_list('skills', 15),
    ];
    if (mb_strlen($d['title']) < 5)            { $errors['title'] = 'Title must be at least 5 characters.'; }
    if (mb_strlen($d['description']) < 20)     { $errors['description'] = 'Describe the work in at least 20 characters.'; }
    if (!in_array($d['budgetType'], ['fixed', 'hourly'], true)) { $errors['budgetType'] = 'Choose fixed price or hourly.'; }
    if (!$d['categoryId'] || !db_val('SELECT 1 FROM categories WHERE id = ? AND is_active = 1', [$d['categoryId']])) { $errors['categoryId'] = 'Select a category.'; }
    // a single budget value is allowed: treat it as both min and max
    if ($d['budgetMax'] <= 0 && $d['budgetMin'] > 0) { $d['budgetMax'] = $d['budgetMin']; }
    if ($d['budgetMin'] <= 0 && $d['budgetMax'] > 0) { $d['budgetMin'] = $d['budgetMax']; }
    if ($d['budgetMax'] <= 0)                  { $errors['budgetMax'] = 'Enter a budget greater than zero.'; }
    elseif ($d['budgetMin'] > $d['budgetMax']) { $errors['budgetMin'] = 'Minimum cannot be higher than maximum.'; }
    elseif ($d['budgetMax'] > 1000000)         { $errors['budgetMax'] = 'Budget is too large.'; }
    if (!in_array($d['experienceLevel'], ['Entry', 'Intermediate', 'Expert'], true)) { $d['experienceLevel'] = 'Intermediate'; }
    if (!in_array($d['locationType'], ['remote', 'onsite', 'hybrid'], true)) { $d['locationType'] = 'remote'; }
    if (!in_array($d['urgency'], ['standard', 'urgent'], true)) { $d['urgency'] = 'standard'; }
    if ($d['deadline'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $d['deadline']);
        if (!$dt || $dt->format('Y-m-d') !== $d['deadline']) { $errors['deadline'] = 'Enter a valid deadline date.'; }
        elseif ($d['deadline'] < gmdate('Y-m-d')) { $errors['deadline'] = 'Deadline cannot be in the past.'; }
    }
    return [$d, $errors];
}

function save_job_skills(int $jobId, array $names): void {
    db_exec('DELETE FROM job_skills WHERE job_id = ?', [$jobId]);
    foreach (skill_ids_from_names($names) as $sid) { db_exec('INSERT IGNORE INTO job_skills (job_id, skill_id) VALUES (?,?)', [$jobId, $sid]); }
}

/** Handles the optional `attachments[]` upload on create/update. Returns error string or ''. */
function save_job_attachments(int $jobId, int $userId): string {
    $files = uploaded_files('attachments');
    if (!$files) { return ''; }
    $existing = (int) db_val("SELECT COUNT(*) FROM files WHERE related_type = 'job' AND related_id = ?", [$jobId]);
    if ($existing + count($files) > 5) { return 'A job can have at most 5 attachments.'; }
    foreach ($files as $f) {
        $res = save_upload($f, 'document', 'jobs', $userId, 'job_attachment', 'job', $jobId);
        if (!$res['ok']) { return $res['error']; }
    }
    return '';
}
