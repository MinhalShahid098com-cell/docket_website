<?php
if (!defined('DOCKET')) { exit; }

/** Sidebar structure per role: [group => [[file, label, icon, key], ...]] */
function nav_for_role(string $role): array {
    if ($role === 'admin') {
        return ['Admin' => [
            ['admin/index.php', 'Overview', '▤', 'admin-index'], ['admin/users.php', 'Users', '☺', 'admin-users'],
            ['admin/jobs.php', 'Jobs', '▥', 'admin-jobs'], ['admin/applications.php', 'Applications', '✎', 'admin-applications'],
            ['admin/categories.php', 'Categories', '▦', 'admin-categories'], ['admin/tests.php', 'Skill tests', '✓', 'admin-tests'], ['admin/agencies.php', 'Agencies', '⚑', 'admin-agencies'],
            ['admin/referrals.php', 'Referrals', '🎁', 'admin-referrals'], ['admin/payments.php', 'Payments', '$', 'admin-payments'],
            ['admin/disputes.php', 'Disputes', '!', 'admin-disputes'], ['admin/reports.php', 'Reports', '⚑', 'admin-reports'],
            ['admin/logs.php', 'Activity log', '≡', 'admin-logs'], ['admin/settings.php', 'Settings', '⚙', 'admin-settings'],
        ]];
    }
    if ($role === 'client') {
        return [
            'Workspace' => [
                ['pages/dashboard.php', 'Overview', '▤', 'dashboard'], ['pages/my-jobs.php', 'My jobs', '▥', 'my-jobs'],
                ['pages/applications.php', 'Proposals', '✎', 'applications'], ['pages/contracts.php', 'Contracts', '▦', 'contracts'],
                ['pages/milestones.php', 'Milestones', '◈', 'milestones'], ['pages/timesheets.php', 'Timesheets', '⏱', 'timesheets'], ['pages/freelancers.php', 'Find talent', '⌕', 'freelancers'],
                ['pages/saved.php', 'Saved freelancers', '☆', 'saved'], ['pages/invitations.php', 'Invitations', '✉', 'invitations'],
            ],
            'Account' => [
                ['pages/messages.php', 'Messages', '✉', 'messages'], ['pages/payments.php', 'Payments', '$', 'payments'],
                ['pages/disputes.php', 'Disputes', '!', 'disputes'], ['pages/referrals.php', 'Refer & earn', '🎁', 'referrals'], ['pages/profile.php', 'Company profile', '☺', 'profile'], ['pages/settings.php', 'Settings', '⚙', 'settings'],
            ],
        ];
    }
    return [
        'Workspace' => [
            ['pages/dashboard.php', 'Overview', '▤', 'dashboard'], ['pages/jobs.php', 'Find work', '⌕', 'jobs'],
            ['pages/saved.php', 'Saved jobs', '☆', 'saved'], ['pages/saved-searches.php', 'Job alerts', '🔔', 'saved-searches'],
            ['pages/invitations.php', 'Invitations', '✉', 'invitations'], ['pages/applications.php', 'My proposals', '✎', 'applications'],
            ['pages/contracts.php', 'Contracts', '▦', 'contracts'], ['pages/milestones.php', 'Milestones', '◈', 'milestones'], ['pages/timesheets.php', 'Timesheets', '⏱', 'timesheets'],
        ],
        'Account' => [
            ['pages/messages.php', 'Messages', '✉', 'messages'], ['pages/payments.php', 'Earnings', '$', 'payments'],
            ['pages/profile.php', 'My profile', '☺', 'profile'], ['pages/skill-tests.php', 'Skill tests', '✓', 'skill-tests'], ['pages/agency.php', 'My agency', '⚑', 'agency'], ['pages/referrals.php', 'Refer & earn', '🎁', 'referrals'], ['pages/disputes.php', 'Disputes', '!', 'disputes'], ['pages/settings.php', 'Settings', '⚙', 'settings'],
        ],
    ];
}
