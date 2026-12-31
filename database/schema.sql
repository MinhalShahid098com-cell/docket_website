-- =====================================================================
-- Docket — database schema (MySQL 8+ / MariaDB 10.5+)
-- Import with phpMyAdmin (select the `docket` database first) or:
--   mysql -u root -p docket < database/schema.sql
-- Local convenience (uncomment if your user may create databases):
-- CREATE DATABASE IF NOT EXISTS `docket` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `docket`;
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS agency_members, agencies, skill_test_attempts, skill_test_questions, skill_tests, referrals, timesheets, time_entries, saved_search_alerts, saved_searches, contract_change_requests, job_invites, support_requests, login_attempts, settings, password_resets, admin_logs, reports, disputes,
  reviews, transactions, notifications, messages, conversation_members, conversations,
  contract_milestones, contracts, application_milestones, saved_freelancers, saved_jobs, job_applications,
  job_skills, jobs, portfolio_items, files, user_skills, skills, categories, user_profiles, users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- users
CREATE TABLE users (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                VARCHAR(120) NOT NULL,
  email               VARCHAR(190) NOT NULL,
  password_hash       VARCHAR(255) NOT NULL,
  role                ENUM('client','freelancer','admin') NOT NULL DEFAULT 'client',
  status              ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
  email_verified_at   DATETIME NULL,
  email_verify_token  CHAR(64) NULL,
  phone_verified      TINYINT(1) NOT NULL DEFAULT 0,
  id_verified         TINYINT(1) NOT NULL DEFAULT 0,
  payment_verified    TINYINT(1) NOT NULL DEFAULT 0,
  onboarded           TINYINT(1) NOT NULL DEFAULT 0,
  avatar_path         VARCHAR(255) NULL,
  pref_email          TINYINT(1) NOT NULL DEFAULT 1,
  pref_jobs           TINYINT(1) NOT NULL DEFAULT 1,
  pref_messages       TINYINT(1) NOT NULL DEFAULT 1,
  pref_presence       TINYINT(1) NOT NULL DEFAULT 1,
  last_seen_at        DATETIME NULL,
  referral_code       VARCHAR(12) NULL,
  referred_by         INT UNSIGNED NULL,
  signup_ip           VARCHAR(45) NULL,
  last_login_at       DATETIME NULL,
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_refcode (referral_code),
  KEY idx_users_role_status (role, status),
  KEY idx_users_created (created_at),
  CONSTRAINT fk_users_referrer FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------- user_profiles
CREATE TABLE user_profiles (
  user_id              INT UNSIGNED NOT NULL,
  -- freelancer fields
  title                VARCHAR(120) NULL,
  bio                  TEXT NULL,
  hourly_rate          DECIMAL(8,2) NULL,
  experience_level     ENUM('Entry','Intermediate','Expert') NOT NULL DEFAULT 'Intermediate',
  location             VARCHAR(120) NULL,
  availability         VARCHAR(60) NULL,
  languages            VARCHAR(255) NULL,
  response_time        VARCHAR(120) NULL,
  certifications       VARCHAR(500) NULL,
  education            TEXT NULL,
  -- client fields
  company              VARCHAR(150) NULL,
  logo_initials        VARCHAR(4) NULL,
  industry             VARCHAR(120) NULL,
  company_description  TEXT NULL,
  website              VARCHAR(255) NULL,
  hiring_preference    VARCHAR(120) NULL,
  PRIMARY KEY (user_id),
  KEY idx_profiles_rate (hourly_rate),
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ categories
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  accent      VARCHAR(30) NOT NULL DEFAULT 'var(--teal)',
  sort_order  INT NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- skills
CREATE TABLE skills (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(60) NOT NULL,
  slug  VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_skills_name (name),
  KEY idx_skills_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_skills (
  user_id   INT UNSIGNED NOT NULL,
  skill_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, skill_id),
  KEY idx_user_skills_skill (skill_id),
  CONSTRAINT fk_us_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_us_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------- files
CREATE TABLE files (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  original_name  VARCHAR(255) NOT NULL,
  stored_name    VARCHAR(120) NOT NULL,
  folder         ENUM('profiles','portfolios','documents','jobs') NOT NULL DEFAULT 'documents',
  mime           VARCHAR(100) NOT NULL,
  size_bytes     INT UNSIGNED NOT NULL,
  purpose        VARCHAR(40) NOT NULL DEFAULT 'other',
  related_type   VARCHAR(30) NULL,
  related_id     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_files_stored (stored_name),
  KEY idx_files_related (related_type, related_id),
  KEY idx_files_user (user_id),
  CONSTRAINT fk_files_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------- portfolio_items
CREATE TABLE portfolio_items (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  title        VARCHAR(150) NOT NULL,
  description  TEXT NULL,
  project_url  VARCHAR(255) NULL,
  file_id      INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_portfolio_user (user_id),
  CONSTRAINT fk_portfolio_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_portfolio_file FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- agencies
-- A freelancer (owner) can form a team. Members share revenue on contracts won by the agency.
CREATE TABLE agencies (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_id     INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  tagline      VARCHAR(160) NULL,
  description  TEXT NULL,
  status       ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agency_owner (owner_id),
  UNIQUE KEY uq_agency_name (name),
  CONSTRAINT fk_agency_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agency_members (
  agency_id      INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  role           ENUM('owner','member') NOT NULL DEFAULT 'member',
  status         ENUM('invited','active') NOT NULL DEFAULT 'invited',
  share_percent  DECIMAL(5,2) NOT NULL DEFAULT 0,
  invited_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL,
  joined_at      DATETIME NULL,
  PRIMARY KEY (agency_id, user_id),
  KEY idx_am_user (user_id, status),
  CONSTRAINT fk_am_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE,
  CONSTRAINT fk_am_user2  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------ jobs
CREATE TABLE jobs (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id         INT UNSIGNED NOT NULL,
  category_id       INT UNSIGNED NULL,
  subcategory       VARCHAR(100) NULL,
  title             VARCHAR(150) NOT NULL,
  description       TEXT NOT NULL,
  budget_type       ENUM('fixed','hourly') NOT NULL DEFAULT 'fixed',
  budget_min        DECIMAL(10,2) NOT NULL DEFAULT 0,
  budget_max        DECIMAL(10,2) NOT NULL DEFAULT 0,
  duration_estimate VARCHAR(60) NULL,
  experience_level  ENUM('Entry','Intermediate','Expert') NOT NULL DEFAULT 'Intermediate',
  deadline          DATE NULL,
  location_type     VARCHAR(20) NOT NULL DEFAULT 'remote',
  num_freelancers   TINYINT UNSIGNED NOT NULL DEFAULT 1,
  urgency           ENUM('standard','urgent') NOT NULL DEFAULT 'standard',
  nda               TINYINT(1) NOT NULL DEFAULT 0,
  featured          TINYINT(1) NOT NULL DEFAULT 0,
  is_flagged        TINYINT(1) NOT NULL DEFAULT 0,
  status            ENUM('draft','pending','open','in_progress','completed','closed','removed') NOT NULL DEFAULT 'open',
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NULL,
  closed_at         DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_jobs_status_created (status, created_at),
  KEY idx_jobs_client (client_id),
  KEY idx_jobs_category (category_id),
  KEY idx_jobs_budget (budget_type, budget_max),
  FULLTEXT KEY ft_jobs_text (title, description),
  CONSTRAINT fk_jobs_client   FOREIGN KEY (client_id)   REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_jobs_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_skills (
  job_id    INT UNSIGNED NOT NULL,
  skill_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (job_id, skill_id),
  KEY idx_job_skills_skill (skill_id),
  CONSTRAINT fk_js_job   FOREIGN KEY (job_id)   REFERENCES jobs(id)   ON DELETE CASCADE,
  CONSTRAINT fk_js_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ job_applications
CREATE TABLE job_applications (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id              INT UNSIGNED NOT NULL,
  freelancer_id       INT UNSIGNED NOT NULL,
  cover_letter        TEXT NOT NULL,
  proposed_rate       DECIMAL(10,2) NOT NULL,
  estimated_duration  VARCHAR(80) NOT NULL,
  portfolio_item_id   INT UNSIGNED NULL,
  agency_id           INT UNSIGNED NULL,
  status              ENUM('pending','shortlisted','rejected','accepted','withdrawn') NOT NULL DEFAULT 'pending',
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_application_job_freelancer (job_id, freelancer_id),
  KEY idx_app_freelancer (freelancer_id, status),
  KEY idx_app_job_status (job_id, status),
  CONSTRAINT fk_app_job        FOREIGN KEY (job_id)            REFERENCES jobs(id)            ON DELETE CASCADE,
  CONSTRAINT fk_app_freelancer FOREIGN KEY (freelancer_id)     REFERENCES users(id)           ON DELETE CASCADE,
  CONSTRAINT fk_app_portfolio  FOREIGN KEY (portfolio_item_id) REFERENCES portfolio_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_app_agency     FOREIGN KEY (agency_id)         REFERENCES agencies(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_milestones (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id  INT UNSIGNED NOT NULL,
  title           VARCHAR(150) NOT NULL,
  amount          DECIMAL(10,2) NOT NULL,
  sort_order      SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_am_app (application_id),
  CONSTRAINT fk_am_app FOREIGN KEY (application_id) REFERENCES job_applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------ saved jobs / freelancers
CREATE TABLE saved_jobs (
  user_id     INT UNSIGNED NOT NULL,
  job_id      INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (user_id, job_id),
  KEY idx_saved_jobs_job (job_id),
  CONSTRAINT fk_sj_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sj_job  FOREIGN KEY (job_id)  REFERENCES jobs(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saved_freelancers (
  user_id        INT UNSIGNED NOT NULL,
  freelancer_id  INT UNSIGNED NOT NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (user_id, freelancer_id),
  KEY idx_sf_freelancer (freelancer_id),
  CONSTRAINT fk_sf_user       FOREIGN KEY (user_id)       REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sf_freelancer FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- contracts
CREATE TABLE contracts (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id         INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NULL,
  client_id      INT UNSIGNED NOT NULL,
  freelancer_id  INT UNSIGNED NOT NULL,
  type           ENUM('fixed','hourly') NOT NULL DEFAULT 'fixed',
  total_amount   DECIMAL(12,2) NOT NULL DEFAULT 0,
  hourly_rate    DECIMAL(8,2) NULL,
  weekly_limit   SMALLINT UNSIGNED NULL,
  agency_id      INT UNSIGNED NULL,
  start_date     DATE NOT NULL,
  end_date       DATE NULL,
  status         ENUM('draft','active','paused','completed','cancelled','disputed') NOT NULL DEFAULT 'active',
  terms          TEXT NULL,
  deliverables   TEXT NULL,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contract_application (application_id),
  KEY idx_contracts_client (client_id, status),
  KEY idx_contracts_freelancer (freelancer_id, status),
  KEY idx_contracts_job (job_id),
  CONSTRAINT fk_contract_job        FOREIGN KEY (job_id)         REFERENCES jobs(id)             ON DELETE CASCADE,
  CONSTRAINT fk_contract_app        FOREIGN KEY (application_id) REFERENCES job_applications(id) ON DELETE SET NULL,
  CONSTRAINT fk_contract_client     FOREIGN KEY (client_id)      REFERENCES users(id)            ON DELETE CASCADE,
  CONSTRAINT fk_contract_freelancer FOREIGN KEY (freelancer_id)  REFERENCES users(id)            ON DELETE CASCADE,
  CONSTRAINT fk_contract_agency     FOREIGN KEY (agency_id)      REFERENCES agencies(id)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contract_milestones (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id      INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  description      TEXT NULL,
  amount           DECIMAL(10,2) NOT NULL,
  due_date         DATE NULL,
  status           ENUM('pending','funded','in_progress','submitted','revision_requested','approved','released','cancelled') NOT NULL DEFAULT 'pending',
  submission_note  TEXT NULL,
  submission_file_id INT UNSIGNED NULL,
  sort_order       SMALLINT NOT NULL DEFAULT 0,
  funded_at        DATETIME NULL,
  submitted_at     DATETIME NULL,
  approved_at      DATETIME NULL,
  released_at      DATETIME NULL,
  created_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_milestones_contract (contract_id, sort_order),
  KEY idx_milestones_status (status),
  CONSTRAINT fk_milestone_contract FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE,
  CONSTRAINT fk_milestone_file     FOREIGN KEY (submission_file_id) REFERENCES files(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------- hourly time tracking
CREATE TABLE time_entries (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id  INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  work_date    DATE NOT NULL,
  minutes      INT UNSIGNED NOT NULL DEFAULT 0,
  description  VARCHAR(255) NULL,
  source       ENUM('manual','timer') NOT NULL DEFAULT 'manual',
  started_at   DATETIME NULL,
  ended_at     DATETIME NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_te_contract_date (contract_id, work_date),
  KEY idx_te_user_running (user_id, ended_at),
  CONSTRAINT fk_te_contract FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE,
  CONSTRAINT fk_te_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per contract per ISO week (Monday start). Weekly billing: submit -> client approves/rejects.
CREATE TABLE timesheets (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id   INT UNSIGNED NOT NULL,
  week_start    DATE NOT NULL,
  status        ENUM('open','submitted','approved','rejected') NOT NULL DEFAULT 'open',
  minutes       INT UNSIGNED NOT NULL DEFAULT 0,
  rate          DECIMAL(8,2) NOT NULL DEFAULT 0,
  amount        DECIMAL(10,2) NOT NULL DEFAULT 0,
  submitted_by  INT UNSIGNED NULL,
  submitted_at  DATETIME NULL,
  decided_at    DATETIME NULL,
  client_note   TEXT NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_timesheet_week (contract_id, week_start),
  KEY idx_ts_status (status),
  CONSTRAINT fk_ts_contract FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- transactions
-- Simulated escrow ledger. No real payment processor is connected.
CREATE TABLE transactions (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  contract_id   INT UNSIGNED NULL,
  milestone_id  INT UNSIGNED NULL,
  timesheet_id  INT UNSIGNED NULL,
  type          ENUM('escrow_fund','release','withdrawal','refund','bonus') NOT NULL,
  gross         DECIMAL(12,2) NOT NULL DEFAULT 0,
  fee           DECIMAL(12,2) NOT NULL DEFAULT 0,
  net           DECIMAL(12,2) NOT NULL DEFAULT 0,
  note          VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_tx_user_type (user_id, type),
  KEY idx_tx_contract (contract_id),
  KEY idx_tx_created (created_at),
  CONSTRAINT fk_tx_user      FOREIGN KEY (user_id)      REFERENCES users(id)               ON DELETE CASCADE,
  CONSTRAINT fk_tx_contract  FOREIGN KEY (contract_id)  REFERENCES contracts(id)           ON DELETE SET NULL,
  CONSTRAINT fk_tx_milestone FOREIGN KEY (milestone_id) REFERENCES contract_milestones(id) ON DELETE SET NULL,
  CONSTRAINT fk_tx_timesheet FOREIGN KEY (timesheet_id) REFERENCES timesheets(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ messaging
CREATE TABLE conversations (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id           INT UNSIGNED NULL,
  created_by       INT UNSIGNED NOT NULL,
  pair_key         VARCHAR(40) NOT NULL,
  last_message_at  DATETIME NULL,
  created_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_conversation_pair (pair_key),
  KEY idx_conv_last (last_message_at),
  CONSTRAINT fk_conv_job     FOREIGN KEY (job_id)     REFERENCES jobs(id)  ON DELETE SET NULL,
  CONSTRAINT fk_conv_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE conversation_members (
  conversation_id  INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  joined_at        DATETIME NOT NULL,
  typing_until     DATETIME NULL,
  PRIMARY KEY (conversation_id, user_id),
  KEY idx_cm_user (user_id),
  CONSTRAINT fk_cm_conv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_user FOREIGN KEY (user_id)         REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id  INT UNSIGNED NOT NULL,
  sender_id        INT UNSIGNED NOT NULL,
  body             TEXT NOT NULL,
  file_id          INT UNSIGNED NULL,
  read_at          DATETIME NULL,
  created_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_messages_conv (conversation_id, id),
  KEY idx_messages_unread (conversation_id, sender_id, read_at),
  CONSTRAINT fk_msg_conv   FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id)       REFERENCES users(id)         ON DELETE CASCADE,
  CONSTRAINT fk_msg_file   FOREIGN KEY (file_id)         REFERENCES files(id)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------- notifications
CREATE TABLE notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(40) NOT NULL,
  body        VARCHAR(500) NOT NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read, id),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------- reviews
CREATE TABLE reviews (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id           INT UNSIGNED NOT NULL,
  reviewer_id           INT UNSIGNED NOT NULL,
  reviewee_id           INT UNSIGNED NOT NULL,
  rating                DECIMAL(3,2) NOT NULL,
  rating_communication  TINYINT UNSIGNED NOT NULL,
  rating_quality        TINYINT UNSIGNED NOT NULL,
  rating_timeliness     TINYINT UNSIGNED NOT NULL,
  rating_professionalism TINYINT UNSIGNED NOT NULL,
  comment               TEXT NULL,
  reply                 TEXT NULL,
  replied_at            DATETIME NULL,
  created_at            DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_once (contract_id, reviewer_id),
  KEY idx_reviews_reviewee (reviewee_id),
  CONSTRAINT fk_review_contract FOREIGN KEY (contract_id)  REFERENCES contracts(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_reviewer FOREIGN KEY (reviewer_id)  REFERENCES users(id)     ON DELETE CASCADE,
  CONSTRAINT fk_review_reviewee FOREIGN KEY (reviewee_id)  REFERENCES users(id)     ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating >= 1 AND rating <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- disputes
CREATE TABLE disputes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id   INT UNSIGNED NOT NULL,
  milestone_id  INT UNSIGNED NULL,
  opened_by     INT UNSIGNED NOT NULL,
  reason        TEXT NOT NULL,
  status        ENUM('open','under_review','waiting','resolved') NOT NULL DEFAULT 'open',
  resolution    TEXT NULL,
  resolved_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL,
  updated_at    DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_disputes_contract (contract_id),
  KEY idx_disputes_status (status),
  CONSTRAINT fk_dispute_contract  FOREIGN KEY (contract_id)  REFERENCES contracts(id)           ON DELETE CASCADE,
  CONSTRAINT fk_dispute_milestone FOREIGN KEY (milestone_id) REFERENCES contract_milestones(id) ON DELETE SET NULL,
  CONSTRAINT fk_dispute_opener    FOREIGN KEY (opened_by)    REFERENCES users(id)               ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------- reports
CREATE TABLE reports (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reporter_id  INT UNSIGNED NOT NULL,
  target_type  ENUM('user','job','message','other') NOT NULL,
  target_id    INT UNSIGNED NULL,
  reason       VARCHAR(100) NOT NULL,
  details      TEXT NULL,
  status       ENUM('open','resolved','rejected') NOT NULL DEFAULT 'open',
  resolution   VARCHAR(500) NULL,
  resolved_by  INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  resolved_at  DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_reports_status (status),
  KEY idx_reports_target (target_type, target_id),
  CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ admin logs
CREATE TABLE admin_logs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id     INT UNSIGNED NULL,
  action       VARCHAR(80) NOT NULL,
  target_type  VARCHAR(30) NULL,
  target_id    INT UNSIGNED NULL,
  details      VARCHAR(500) NULL,
  ip           VARCHAR(45) NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_logs_created (created_at),
  KEY idx_logs_admin (admin_id),
  CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ password resets
CREATE TABLE password_resets (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token (token_hash),
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- settings
CREATE TABLE settings (
  skey    VARCHAR(80) NOT NULL,
  svalue  TEXT NULL,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------- login_attempts
CREATE TABLE login_attempts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email       VARCHAR(190) NOT NULL,
  ip          VARCHAR(45) NOT NULL,
  success     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempts_email (email, created_at),
  KEY idx_attempts_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ support_requests
CREATE TABLE support_requests (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  message     TEXT NOT NULL,
  status      ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_support_status (status),
  CONSTRAINT fk_support_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ job_invites
-- A client invites a specific freelancer to apply to one of their open jobs.
CREATE TABLE job_invites (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id         INT UNSIGNED NOT NULL,
  client_id      INT UNSIGNED NOT NULL,
  freelancer_id  INT UNSIGNED NOT NULL,
  message        TEXT NULL,
  status         ENUM('pending','applied','declined','cancelled') NOT NULL DEFAULT 'pending',
  created_at     DATETIME NOT NULL,
  responded_at   DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invite_job_freelancer (job_id, freelancer_id),
  KEY idx_invites_freelancer (freelancer_id, status),
  KEY idx_invites_client (client_id, created_at),
  CONSTRAINT fk_invite_job        FOREIGN KEY (job_id)        REFERENCES jobs(id)  ON DELETE CASCADE,
  CONSTRAINT fk_invite_client     FOREIGN KEY (client_id)     REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_invite_freelancer FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------- contract_change_requests
-- Either party asks to change a milestone's due date or amount; the other party accepts or declines.
CREATE TABLE contract_change_requests (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id   INT UNSIGNED NOT NULL,
  milestone_id  INT UNSIGNED NOT NULL,
  requested_by  INT UNSIGNED NOT NULL,
  type          ENUM('deadline','budget') NOT NULL,
  old_due_date  DATE NULL,
  new_due_date  DATE NULL,
  old_amount    DECIMAL(10,2) NULL,
  new_amount    DECIMAL(10,2) NULL,
  reason        TEXT NULL,
  status        ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  responded_at  DATETIME NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ccr_contract (contract_id, status),
  KEY idx_ccr_milestone (milestone_id, type, status),
  CONSTRAINT fk_ccr_contract  FOREIGN KEY (contract_id)  REFERENCES contracts(id)           ON DELETE CASCADE,
  CONSTRAINT fk_ccr_milestone FOREIGN KEY (milestone_id) REFERENCES contract_milestones(id) ON DELETE CASCADE,
  CONSTRAINT fk_ccr_user      FOREIGN KEY (requested_by) REFERENCES users(id)               ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- saved_searches
-- A freelancer's saved job filters; alerts_enabled=1 sends an alert when a matching job goes live.
CREATE TABLE saved_searches (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  name           VARCHAR(80) NOT NULL,
  q              VARCHAR(100) NULL,
  category_id    INT UNSIGNED NULL,
  skill          VARCHAR(60) NULL,
  budget_type    ENUM('fixed','hourly') NULL,
  experience     ENUM('Entry','Intermediate','Expert') NULL,
  min_budget     DECIMAL(10,2) NULL,
  max_budget     DECIMAL(10,2) NULL,
  alerts_enabled TINYINT(1) NOT NULL DEFAULT 1,
  last_alert_at  DATETIME NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ss_user (user_id),
  KEY idx_ss_alerts (alerts_enabled),
  CONSTRAINT fk_ss_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_ss_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saved_search_alerts (
  search_id  INT UNSIGNED NOT NULL,
  job_id     INT UNSIGNED NOT NULL,
  sent_at    DATETIME NOT NULL,
  PRIMARY KEY (search_id, job_id),
  KEY idx_ssa_job (job_id),
  CONSTRAINT fk_ssa_search FOREIGN KEY (search_id) REFERENCES saved_searches(id) ON DELETE CASCADE,
  CONSTRAINT fk_ssa_job    FOREIGN KEY (job_id)    REFERENCES jobs(id)           ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------- skill tests
CREATE TABLE skill_tests (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title               VARCHAR(120) NOT NULL,
  skill_name          VARCHAR(60) NULL,
  description         VARCHAR(255) NULL,
  pass_percent        TINYINT UNSIGNED NOT NULL DEFAULT 70,
  time_limit_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  cooldown_days       TINYINT UNSIGNED NOT NULL DEFAULT 7,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at          DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_skill_test_title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skill_test_questions (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  test_id       INT UNSIGNED NOT NULL,
  question      TEXT NOT NULL,
  options       TEXT NOT NULL,              -- JSON array of 2-6 strings
  correct_index TINYINT UNSIGNED NOT NULL,
  sort_order    SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_stq_test (test_id, sort_order),
  CONSTRAINT fk_stq_test FOREIGN KEY (test_id) REFERENCES skill_tests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skill_test_attempts (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  test_id        INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  question_ids   TEXT NOT NULL,             -- JSON array, order shown to the user
  status         ENUM('in_progress','finished','expired') NOT NULL DEFAULT 'in_progress',
  score_percent  TINYINT UNSIGNED NULL,
  passed         TINYINT(1) NOT NULL DEFAULT 0,
  started_at     DATETIME NOT NULL,
  finished_at    DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_sta_user_test (user_id, test_id, status),
  CONSTRAINT fk_sta_test FOREIGN KEY (test_id) REFERENCES skill_tests(id) ON DELETE CASCADE,
  CONSTRAINT fk_sta_user FOREIGN KEY (user_id) REFERENCES users(id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------- referrals
CREATE TABLE referrals (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  referrer_id  INT UNSIGNED NOT NULL,
  referred_id  INT UNSIGNED NOT NULL,
  status       ENUM('pending','rewarded','rejected') NOT NULL DEFAULT 'pending',
  reward       DECIMAL(8,2) NULL,
  reason       VARCHAR(120) NULL,
  created_at   DATETIME NOT NULL,
  rewarded_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_referred (referred_id),
  KEY idx_ref_referrer (referrer_id, status),
  CONSTRAINT fk_ref_referrer FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_referred FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
