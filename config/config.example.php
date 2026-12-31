<?php
/**
 * Docket configuration.
 * Edit the values below (or set the matching environment variables on your host).
 * Never commit real credentials to a public repository.
 */

if (!defined('DOCKET')) { define('DOCKET', true); }

function docket_env(string $key, $default = '') {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

/* ---- Environment: 'production' hides errors, 'development' shows them ---- */
define('APP_ENV',  docket_env('DOCKET_ENV', 'production'));   // production | development
define('APP_NAME', 'Docket');

/* ---- Database ---- */
define('DB_HOST',    docket_env('DOCKET_DB_HOST', '127.0.0.1'));
define('DB_PORT',    docket_env('DOCKET_DB_PORT', '3306'));
define('DB_NAME',    docket_env('DOCKET_DB_NAME', 'docket'));
define('DB_USER',    docket_env('DOCKET_DB_USER', 'your_db_user'));
define('DB_PASS',    docket_env('DOCKET_DB_PASS', 'your_db_password'));
define('DB_CHARSET', 'utf8mb4');

/* ---- URLs ----
 * Leave BASE_URL empty to auto-detect the folder Docket is installed in
 * (works for http://localhost/docket and for a domain root).
 * Otherwise set it WITHOUT a trailing slash, e.g. 'https://example.com' or '/docket'.
 */
define('BASE_URL', docket_env('DOCKET_BASE_URL', ''));

/* ---- Mail ----
 * MAIL_DRIVER 'log'  : write emails to /uploads/mail.log (good for local testing; reset links are visible there)
 * MAIL_DRIVER 'mail' : use PHP's mail() (works on most cPanel hosts)
 */
define('MAIL_DRIVER', docket_env('DOCKET_MAIL_DRIVER', 'log'));
define('MAIL_FROM',   docket_env('DOCKET_MAIL_FROM', 'no-reply@docket.local'));

/* ---- Security / limits ---- */
define('SESSION_NAME',        'docket_sid');
define('SESSION_LIFETIME',    60 * 60 * 24 * 7);   // remember-me session length (7 days)
define('LOGIN_MAX_ATTEMPTS',  5);                   // failed attempts per email+IP ...
define('LOGIN_WINDOW_MINUTES', 15);                 // ... within this window
define('MAX_UPLOAD_BYTES',    5 * 1024 * 1024);     // 5 MB
define('PER_PAGE',            10);                  // default pagination size

/* ---- Platform fees (service fee tiers on released milestones) ---- */
define('FEE_TIER_1_MAX', 500);    define('FEE_TIER_1', 0.15);
define('FEE_TIER_2_MAX', 10000);  define('FEE_TIER_2', 0.10);
define('FEE_TIER_3', 0.05);
