# Docket — freelance marketplace (PHP 8.2+ / MySQL 8+)

Docket is a working freelance marketplace: clients post jobs, freelancers send proposals, clients hire,
work is tracked through contracts and milestones, and everything is stored in MySQL.
The original Docket design (colours, typography, cards, dashboards, animations) is preserved;
the original browser-only prototype's `localStorage` "database" was replaced with a PHP + MySQL backend.

* **Stack:** PHP 8.2+ (PDO, sessions), MySQL 8+ / MariaDB 10.5+, vanilla JavaScript (`fetch`), plain CSS.
* **No Node, npm, Composer or framework required.** Upload the folder and import two SQL files.
* **Runs on:** XAMPP, WAMP, Laragon, cPanel / shared hosting (Apache), or nginx + PHP-FPM.

---

## 1. Quick start (XAMPP / WAMP / Laragon)

1. **Install** XAMPP, WAMP or Laragon (any version shipping PHP 8.2+ and MySQL 8 / MariaDB 10.5+).
2. **Copy the project folder** into the web root and name it `docket`:
   * XAMPP: `C:\xampp\htdocs\docket`
   * WAMP: `C:\wamp64\www\docket`
   * Laragon: `C:\laragon\www\docket`
3. **Start Apache and MySQL** from the control panel.
4. **Create the database** — open phpMyAdmin (`http://localhost/phpmyadmin`) → *New* →
   name `docket`, collation `utf8mb4_unicode_ci` → *Create*.
5. **Import the schema** — select the `docket` database → *Import* → choose `database/schema.sql` → *Go*.
6. **Import the demo data** — *Import* again → choose `database/seed.sql` → *Go*.
   (Skip this step for a clean, empty marketplace — but then create your own admin, see §6.)
7. **Configure credentials** — open `config/config.php` and set `DB_USER` / `DB_PASS`
   (XAMPP default: user `root`, empty password — already the default in the file).
   Alternatively set the environment variables listed in §4.
8. **Open** `http://localhost/docket/` in your browser.
9. **Log in** with a demo account (§2).

The install folder is detected automatically, so `http://localhost/docket/` and a domain root both work.
If detection ever fails, set `BASE_URL` (e.g. `/docket`) in `config/config.php`.

> **Make sure `uploads/` is writable** by the web server (it is on XAMPP/Laragon/WAMP by default;
> on Linux hosts use `chmod -R 755 uploads` or `775` if your host requires it).

---

## 2. Demo accounts

| Role        | Email                    | Password   | Notes                                              |
|-------------|--------------------------|------------|----------------------------------------------------|
| **Admin**   | `admin@docket.app`       | `admin123` | Admin panel at `/admin/`. **Change before going live.** |
| Client      | `client@docket.app`      | `demo1234` | Priya — has an active contract with a submitted milestone to review |
| Client      | `marcus@brightloop.io`   | `demo1234` | Marcus — has a completed contract and reviews      |
| Freelancer  | `freelancer@docket.app`  | `demo1234` | Rehan — product designer, active contract          |
| Freelancer  | `tariq@example.com`      | `demo1234` | Full-stack developer                               |
| Freelancer  | `sasha@example.com`      | `demo1234` | Copywriter (has a 4.75★ review)                    |
| Freelancer  | `junior@example.com`     | `demo1234` | Video editor                                       |
| Freelancer  | `amara@example.com`      | `demo1234` | Growth marketer                                    |

Seed data also includes 6 categories, 30 skills, 11 jobs (one draft), 8 applications, 2 contracts,
4 milestones, an escrow ledger, 2 reviews, conversations, notifications, a report, a support request and portfolio items.
All passwords are stored as bcrypt hashes.

Phase 2 demo data: **Marcus ↔ Junior** have an **hourly contract** ($25/h, 20 h cap) with a submitted timesheet to approve; Rehan has passed the **Figma skill test**; Tariq owns the agency **Alavi Labs** (Junior is a 25 % member, Amara has a pending invitation); Marcus has earned a referral bonus.

Phase 1 demo data: Tariq and Amara each have a pending **invitation**; Rehan has two **saved searches**, a pending
**change request** to review as Priya, and Sasha's review has a **reply**. Public pages: `/browse-jobs.php`, `/talent.php` (no login needed).

Things to try first:
* **As Priya (client):** *Milestones* → approve & release "High-fidelity screens"; *Post a job*; review proposals on *My jobs*.
* **As Rehan (freelancer):** *Find work* → open a job → *Submit a proposal*; *Contracts* → submit milestone work; *Earnings* → withdraw.
* **As admin:** suspend a user, approve/remove jobs, resolve the open report, manage categories, read the activity log.

---

## 3. What is implemented

**Accounts & security** — registration (name, email, password + confirmation, role, terms), login, logout,
"remember me", forgot / reset password (single-use, 1-hour tokens), email-verification links,
change password, delete account, role-based access (client / freelancer / admin), suspended accounts are cut off immediately,
`password_hash()` / `password_verify()`, session-ID regeneration on login, CSRF tokens on every state-changing request,
login throttling, prepared PDO statements everywhere, output escaping, secure uploads.

**Client** — dashboard stats from MySQL; post / edit / save-as-draft / publish / close / reopen / delete jobs with attachments;
review proposals (shortlist, reject, hire); automatic contract + milestone creation; add / edit / remove / fund milestones;
approve work, request revisions, release payment; pause / resume / end contracts; open disputes; messaging; reviews;
saved freelancers; company profile; notifications.

**Freelancer** — dashboard (balance, escrow, earnings, recommended jobs); profile with bio, skills, rate, experience, location,
languages, education, certifications, photo; portfolio CRUD with image upload; browse, search and filter jobs
(category, skill, budget range, type, experience, sort, pagination); save jobs; proposals with optional milestone breakdown;
withdraw / re-apply; contracts; start & submit milestone work with a file; messaging; earnings & simulated withdrawals; reviews.

**Phase 1 additions**
* **Chat files & images** — attach a PDF/DOC/ZIP/image (5 MB) to any message; images show inline; files are only downloadable by the two people in the conversation.
* **Direct invites** — clients invite a specific freelancer to one of their open jobs (with a message); freelancers get an in-app + email notification, an *Invitations* page, can apply or decline; the invite flips to "applied" automatically.
* **Public SEO pages** — `browse-jobs.php`, `job.php?id=`, `talent.php`, `freelancer.php?id=` are visible without logging in, with titles, meta descriptions, canonical links, OpenGraph tags and `JobPosting` / `Person` JSON-LD. Public pages show only safe info (company names, "Rehan K." style names, no emails, no attachments). `sitemap.xml` and `robots.txt` are generated from the database.
* **Saved searches & job alerts** — freelancers save any filter combination; when a matching job goes live (new post, publish, reopen, admin approval) they get an in-app notification and an email, once per job.
* **Review replies** — the reviewed person can post one public reply.
* **Levels & badges** — *New → Rising Talent → Top Rated → Top Rated Plus*, plus *ID verified*, *$1k+/$10k+ earned*, *Always on time*, *Near-perfect rating*, *Member 1+ year*. Computed live from real contracts, reviews and ledger — nothing to maintain.
* **Contract change requests** — either party asks to move a milestone's due date or change its amount; the other accepts / declines (requester can cancel). Accepted budget changes update the contract total and adjust escrow (top-up or refund) in the ledger.
* **Invoices** — printable invoice (client) and earnings statement (freelancer) per released milestone or per contract: `pages/invoice.php?milestone=ID` / `?contract=ID` → *Print / Save as PDF*.

**Phase 2 additions**
* **Hourly time tracking & weekly billing** — hourly jobs create hourly contracts (rate + optional weekly hour limit). The freelancer side uses a start/stop **timer** (always measured by the server clock, one running timer per person, 12 h max per run) or adds manual time (max 16 h/day, not future, max 31 days back). Each ISO week (Mon–Sun) becomes a **timesheet**: submit → the client **approves & pays** (simulated) or **sends it back** with a reason → edit and resubmit. Approved weeks are billed with the same sliding service fee and get a printable invoice / earnings statement. Clients can **complete** an hourly contract (then both sides can review).
* **Skill tests** — admin-managed multiple-choice tests (default: Figma/UI, JavaScript, SQL, Copywriting/SEO). The server grades answers (correct answers never reach the browser), enforces the time limit, a retake cool-down after failing, and one pass per test. Passing shows a **verified-skill** badge on the profile, public profile and the Skill-tested level badge.
* **Referral program** — everyone gets a code/link (`register.php?ref=CODE`). The referrer earns a configurable bonus (default $10, Admin → Settings) when the person they invited receives their first payment. Anti-abuse: same-network sign-ups are rejected, max 10 sign-ups per link per day, one reward per referred person, 50 rewards per referrer, admin can reject pending referrals. Bonuses go to a withdrawable balance (clients too).
* **Agencies / teams** — a freelancer creates an agency, invites other freelancers (accept/decline), sets each member's **revenue share** (members ≤ 90 %, owner keeps the rest). The owner can apply to a job "as my agency"; if hired, the contract belongs to the agency: every active member can view it, start/submit milestones and log hours; every payment is **split automatically** in the ledger by share; the whole team is notified. Public agency pages (`agencies.php`, `agency.php?id=`) with team and JSON-LD; admins can suspend agencies.
* **Typing indicator & online status** — "typing…" in chat (3 s polling) and a green dot / "last seen" on conversations and profiles. Users can switch their visibility off in Settings (nothing leaks when off).

**Marketplace** — database-driven job list, job details, talent directory and public profiles with computed ratings.

**Messaging** — conversations, members, unread counts, read receipts, timestamps; sent via `fetch` without page reload;
the open thread polls every 5 s and the unread badge every 30 s.

**Notifications** — new application, shortlisted / rejected / accepted, new message, contract created, milestone funded / started /
submitted / approved / released, revision requested, job closed / removed / approved, dispute updates, reviews.
Dropdown with unread count, mark one / mark all read, and a full page.

**Admin panel** (`/admin/`) — dashboard totals; user search / filter / suspend / activate / verify ID / change role / delete;
job approve / remove / restore / close / flag; applications overview; categories add / edit / enable / delete;
report resolve / reject (optionally removing the job or suspending the user); dispute handling; payments ledger;
platform settings (site name, notice banner, open registration, require job approval); support inbox; activity log.

---

### Upgrading an existing install (made before Phase 1)

Back up your database, then in phpMyAdmin run **`database/upgrade_phase1.sql`** (if you have not yet) and then **`database/upgrade_phase2.sql`**, once each, on the existing `docket` database
and overwrite the project files with the new ones (keep your edited `config/config.php`). Fresh installs do not need it.
(Optional demo data for the new features is at the end of `seed.sql`.)

---

## 4. Configuration

Edit `config/config.php` (a template is provided as `config/config.example.php`) **or** set environment variables:

| Constant / env var                    | Meaning                                                                 |
|---------------------------------------|-------------------------------------------------------------------------|
| `DB_HOST` / `DOCKET_DB_HOST`          | MySQL host (default `127.0.0.1`)                                        |
| `DB_NAME` / `DOCKET_DB_NAME`          | Database name (default `docket`)                                        |
| `DB_USER`, `DB_PASS`                  | Credentials (`DOCKET_DB_USER`, `DOCKET_DB_PASS`)                        |
| `BASE_URL` / `DOCKET_BASE_URL`        | Leave empty for auto-detect, or e.g. `https://example.com` / `/docket`   |
| `APP_ENV` / `DOCKET_ENV`              | `production` (default — errors hidden & logged) or `development`       |
| `MAIL_DRIVER` / `DOCKET_MAIL_DRIVER`  | `log` (writes emails to `uploads/mail.log`) or `mail` (PHP `mail()`)    |
| `MAIL_FROM`                           | From address for outgoing mail                                          |
| `MAX_UPLOAD_BYTES`                    | Per-file upload limit (default 5 MB)                                    |
| `LOGIN_MAX_ATTEMPTS`, `LOGIN_WINDOW_MINUTES` | Login throttling (default 5 failures / 15 min per email + IP)    |

Use `development` locally to see error details; **never** leave it on in production.
Also raise PHP's `upload_max_filesize` / `post_max_size` if you increase `MAX_UPLOAD_BYTES`.

**Email:** with the default `log` driver nothing is sent — password-reset and verification links are written to
`uploads/mail.log` (handy on localhost: open the file, copy the link). On cPanel set `MAIL_DRIVER` to `mail`
and `MAIL_FROM` to an address on your domain. For SMTP, replace `send_mail()` in `includes/functions.php`.

---

## 5. Deploying on cPanel / shared hosting

1. In cPanel → **MySQL® Databases**: create a database (e.g. `youracct_docket`), a user, and add the user to the database with **All Privileges**.
2. In **phpMyAdmin** select that database and import `database/schema.sql`, then (optionally) `database/seed.sql`.
3. In **MultiPHP Manager** set the domain to **PHP 8.2 or newer** (make sure `pdo_mysql`, `mbstring`, `fileinfo` are enabled in *Select PHP Version → Extensions*).
4. Upload the project contents (File Manager or FTP) into `public_html/` (or a sub-folder such as `public_html/docket/`).
5. Edit `config/config.php`: set `DB_NAME`, `DB_USER`, `DB_PASS` to the cPanel values, `MAIL_DRIVER` to `mail`.
6. Ensure `uploads/` and its sub-folders are writable (`755`, or `775` if needed).
7. Enable HTTPS (AutoSSL) and uncomment the HTTPS redirect at the bottom of `.htaccess`.
8. Visit your domain, log in as admin, and **change the demo passwords** (or delete the demo users).

The bundled `.htaccess` files block direct web access to `config/`, `includes/`, `database/`, and to private upload folders,
and stop uploaded files from executing as code. These require Apache with `AllowOverride` enabled (the default on cPanel, XAMPP and Laragon).

### nginx

`.htaccess` is ignored by nginx — add equivalent rules:

```nginx
location ~ ^/(config|includes|database)/ { deny all; }
location ~ ^/uploads/(documents|jobs)/   { deny all; }
location ~* ^/uploads/.*\.(php|phtml|phar|log|html?|svg|js)$ { deny all; }
location ~ \.(sql|md)$                    { deny all; }
# crawler URLs (Apache does this through .htaccess)
rewrite ^/sitemap\.xml$ /sitemap.php last;
rewrite ^/robots\.txt$  /robots.php  last;
```

---

## 6. Starting with an empty marketplace (no demo data)

Import only `schema.sql`, then create an admin account in phpMyAdmin → SQL. Generate a hash first
(`php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"`) and insert it:

```sql
INSERT INTO users (name, email, password_hash, role, status, email_verified_at, onboarded, created_at)
VALUES ('Site Admin', 'you@yourdomain.com', '<paste hash>', 'admin', 'active', UTC_TIMESTAMP(), 1, UTC_TIMESTAMP());
INSERT INTO user_profiles (user_id) VALUES (LAST_INSERT_ID());
INSERT INTO settings (skey, svalue) VALUES ('site_name','Docket'),('allow_registration','1'),('require_job_approval','0'),('support_email','support@example.com'),('maintenance_notice','');
INSERT INTO categories (name, slug, accent, sort_order, is_active, created_at)
VALUES ('Web & App Development','web-app-development','var(--teal)',1,1,UTC_TIMESTAMP());
```

---

## 7. Important notes about payments

**Payments are simulated.** The escrow ledger (`transactions` table) tracks funding, releases, service fees,
refunds and withdrawals so that the whole contract/milestone workflow is real and consistent — but **no money moves**
and no payment processor is connected. Before charging real users, integrate a processor (e.g. Stripe Connect)
at the points marked by the `fund`, `release` and `withdraw` endpoints in `api/milestones/` and `api/payments/`.

Service fee (as advertised on the landing page) is a sliding scale on what a freelancer has billed one client:
15 % on the first $500, 10 % from $500.01 to $10,000, 5 % above. Tiers are defined in `config/config.php`.

---

## 8. Project structure

```
index.php  login.php  register.php  logout.php  forgot-password.php  reset-password.php  verify-email.php  download.php
browse-jobs.php  job.php  talent.php  freelancer.php  agencies.php  agency.php  sitemap.php  robots.php      (public / SEO pages)
config/      config.php · config.example.php · database.php
includes/    bootstrap.php · auth.php · csrf.php · functions.php · domain.php · api.php · upload.php · header.php · footer.php ...
api/         auth · users · profile · jobs · applications · contracts · milestones · payments · messages · invites · searches
             time · tests · referrals · agencies
             notifications · reviews · disputes · misc · admin      (JSON endpoints)
pages/       dashboard · jobs · job-details · post-job · my-jobs · job-applications · apply · applications · freelancers
             freelancer-profile · profile · settings · messages · notifications · contracts · contract-details
             milestones · payments · saved · saved-searches · invitations · invoice · timesheets · skill-tests · skill-test · referrals · agency · disputes · dispute-details · dispute-new · onboarding · help · legal
admin/       index · users · jobs · applications · reports · categories · payments · disputes · settings · logs
assets/      css/docket.css (original design) · css/extra.css · js/core.js · views-*.js · admin.js · landing.js · polish.js
database/    schema.sql · seed.sql
uploads/     profiles/ · portfolios/ (public images)   documents/ · jobs/ (private, served via download.php)
tests/       e2e.py (API test suite) · ui.js (jsdom front-end test) — optional developer tools
```

### API conventions

Every endpoint returns JSON: `{ "success": true|false, "message": "...", "data": { ... } }`.
Validation failures return HTTP 422 with `data.errors = { field: "message" }`. Other codes: 401 not logged in,
403 forbidden, 404 not found, 405 wrong method, 409 conflict, 419 bad/expired CSRF token, 429 rate limited.
All `POST` endpoints require the `X-CSRF-Token` header (the front-end sends it automatically).

---

## 9. Security summary

* PDO prepared statements with emulation disabled; no user input is concatenated into SQL (only whitelisted column names / integers).
* CSRF token (per session, `hash_equals`) on all non-GET API calls and forms.
* Output escaped with `htmlspecialchars` (PHP) / `Docket.esc` (JS). User content is never inserted as HTML.
* `password_hash` / `password_verify` with automatic rehash; reset & verification tokens are stored hashed.
* Session cookies: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, ID regenerated on login.
* Login throttling per email + IP, with higher ceilings per email and per IP; sign-up throttling.
* Uploads: size cap, extension allow-list, real MIME sniffing (`finfo`), image re-validation (`getimagesize`),
  random server-generated filenames, SVG/HTML rejected, execution disabled in `uploads/`, private files served only after an access check.
* Authorisation checked server-side on every endpoint (owner / party / admin); redirects after login are restricted to internal pages.
* Production mode hides errors, SQL and paths from users (logged to `uploads/php-error.log`).

Hardening checklist before launch: change the demo admin password · delete demo users · use HTTPS ·
set `APP_ENV=production` · configure real email · integrate a payment processor · back up the database.

---

## 10. Testing

`tests/e2e.py` (Python 3, standard library only) runs ~510 checks against a running instance:
registration/login/CSRF/rate-limit, role protection, job CRUD & filters, applications, hire → contract → milestones → payment,
sliding fees, hourly timesheets, skill tests, referrals, agencies & payout splits, presence/typing, disputes, messaging + attachments, invites, job alerts, review replies, levels, change requests, invoices, public SEO pages, notifications, uploads (including malicious files), profile & portfolio, password reset, admin actions.
`tests/ui.js` (Node + `jsdom`, optional) loads every page's JavaScript against the live API and exercises key interactions (~125 checks).
They are developer tools only — the application itself needs neither Python nor Node.

```
php -S 127.0.0.1:8080 -t .          # with DOCKET_ENV=development and DB env vars set
python3 tests/e2e.py                # run on a freshly imported schema.sql + seed.sql
```

## 11. Known limits (by design, for now)

* Hourly weeks are approved manually by the client (no auto-approval after N days) and there is no screenshot/activity monitoring — only logged time.
* The weekly limit and 16 h/day cap protect clients, but time is self-reported (as on most marketplaces without a desktop tracker).
* Agency members work under the team lead's contract: messages/disputes/change requests are handled by the lead; reviews go to the lead.
* Presence and typing use short polling (no WebSockets) so it runs on any shared host; latency is ~3 s.
* Everything about payments is still simulated (see §7).

## 12. Troubleshooting

| Symptom | Fix |
|---|---|
| "Something went wrong" on every page | Wrong DB credentials or DB not imported — set `DOCKET_ENV=development` temporarily to see the message. |
| CSS/JS not loading, plain unstyled pages | Folder detection issue — set `BASE_URL` in `config/config.php`. |
| "Your session expired" toast right after loading | Cookies blocked, or the site is being accessed via two different hostnames — use one URL. |
| Uploads fail | `uploads/` not writable, or PHP `upload_max_filesize` smaller than the file. |
| `sitemap.xml` / `robots.txt` give 404 | Apache needs `mod_rewrite` + `AllowOverride All`; on nginx add the two `rewrite` lines from §5. `sitemap.php` and `robots.php` always work directly. |
| No emails arrive | Default driver is `log` — read `uploads/mail.log`, or set `MAIL_DRIVER` to `mail` / implement SMTP. |
| 403 on `config/…`, `includes/…` in the browser | Expected — those folders are intentionally blocked. |

Dates are stored in UTC and shown in each visitor's local time zone.
