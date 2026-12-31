<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$uid = (int) $u['id'];
$errors = [];

$name = in('name') !== null ? in_str('name', 120) : $u['name'];
if (mb_strlen($name) < 2) { $errors['name'] = 'Please enter your name.'; }

$website = in_str('website', 255);
if ($website !== '' && !preg_match('#^https?://#i', $website)) { $website = 'https://' . $website; }
if ($website !== '' && !valid_url($website)) { $errors['website'] = 'Enter a valid website address.'; }

if ($u['role'] === 'freelancer') {
    $rate = in('hourlyRate');
    $rate = ($rate === null || $rate === '') ? null : (float) $rate;
    if ($rate !== null && ($rate < 5 || $rate > 1000)) { $errors['hourlyRate'] = 'Hourly rate must be between $5 and $1,000.'; }
    $exp = in_str('experienceLevel', 20, 'Intermediate');
    if (!in_array($exp, ['Entry', 'Intermediate', 'Expert'], true)) { $exp = 'Intermediate'; }
    $bio = in_text('bio', 2000);
    if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

    $edu = [];
    $rawEdu = in('education', null);
    if (is_array($rawEdu)) {
        foreach (array_slice($rawEdu, 0, 5) as $e) {
            if (!is_array($e)) { continue; }
            $school = clean_str($e['school'] ?? '', 120);
            if ($school === '') { continue; }
            $edu[] = ['school' => $school, 'degree' => clean_str($e['degree'] ?? '', 120), 'year' => clean_str($e['year'] ?? '', 4)];
        }
    }
    db()->beginTransaction();
    db_exec('UPDATE users SET name = ?, updated_at = ? WHERE id = ?', [$name, now(), $uid]);
    $sets = ['title = ?', 'bio = ?', 'hourly_rate = ?', 'experience_level = ?', 'location = ?', 'availability = ?', 'languages = ?', 'certifications = ?'];
    $vals = [in_str('title', 120), $bio, $rate, $exp, in_str('location', 120), in_str('availability', 60), implode(', ', in_list('languages', 10)), implode(', ', in_list('certifications', 10))];
    if (in('education') !== null) { $sets[] = 'education = ?'; $vals[] = json_encode($edu); }
    $vals[] = $uid;
    db_exec('UPDATE user_profiles SET ' . implode(', ', $sets) . ' WHERE user_id = ?', $vals);
    if (in('skills') !== null) {
        $ids = skill_ids_from_names(in_list('skills', 20));
        db_exec('DELETE FROM user_skills WHERE user_id = ?', [$uid]);
        foreach ($ids as $sid) { db_exec('INSERT IGNORE INTO user_skills (user_id, skill_id) VALUES (?,?)', [$uid, $sid]); }
    }
    db()->commit();
} else {
    $company = in_str('company', 150);
    if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }
    db()->beginTransaction();
    db_exec('UPDATE users SET name = ?, updated_at = ? WHERE id = ?', [$name, now(), $uid]);
    db_exec('UPDATE user_profiles SET company = ?, logo_initials = ?, company_description = ?, industry = ?, location = ?, website = ?, hiring_preference = ? WHERE user_id = ?',
        [$company, initials($company !== '' ? $company : $name), in_text('description', 2000), in_str('industry', 120), in_str('location', 120), $website, in_str('hiringPreference', 120), $uid]);
    db()->commit();
}

if (in_bool('finish')) { db_exec('UPDATE users SET onboarded = 1 WHERE id = ?', [$uid]); }
$fresh = currentUser(true);
json_ok('Profile saved.', ['profile' => build_profile($uid, $fresh), 'user' => user_public($fresh)]);
