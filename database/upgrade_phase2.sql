-- =====================================================================
-- Docket — upgrade for installs made BEFORE "Phase 2"
-- (hourly time tracking, skill tests, referrals, agencies, typing/online status).
-- Run ONCE in phpMyAdmin on the existing `docket` database. Run upgrade_phase1.sql first if you
-- never did. Fresh installs do NOT need this file.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE users
  ADD COLUMN pref_presence TINYINT(1) NOT NULL DEFAULT 1 AFTER pref_messages,
  ADD COLUMN last_seen_at DATETIME NULL AFTER pref_presence,
  ADD COLUMN referral_code VARCHAR(12) NULL AFTER last_seen_at,
  ADD COLUMN referred_by INT UNSIGNED NULL AFTER referral_code,
  ADD COLUMN signup_ip VARCHAR(45) NULL AFTER referred_by;
UPDATE users SET referral_code = UPPER(SUBSTRING(MD5(CONCAT('docket-ref-', id)), 1, 8)) WHERE referral_code IS NULL;
ALTER TABLE users ADD UNIQUE KEY uq_users_refcode (referral_code),
  ADD CONSTRAINT fk_users_referrer FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE conversation_members ADD COLUMN typing_until DATETIME NULL;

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


ALTER TABLE job_applications ADD COLUMN agency_id INT UNSIGNED NULL AFTER portfolio_item_id,
  ADD CONSTRAINT fk_app_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL;
ALTER TABLE contracts ADD COLUMN hourly_rate DECIMAL(8,2) NULL AFTER total_amount,
  ADD COLUMN weekly_limit SMALLINT UNSIGNED NULL AFTER hourly_rate,
  ADD COLUMN agency_id INT UNSIGNED NULL AFTER weekly_limit,
  ADD CONSTRAINT fk_contract_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL;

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

ALTER TABLE transactions MODIFY type ENUM('escrow_fund','release','withdrawal','refund','bonus') NOT NULL,
  ADD COLUMN timesheet_id INT UNSIGNED NULL AFTER milestone_id,
  ADD CONSTRAINT fk_tx_timesheet FOREIGN KEY (timesheet_id) REFERENCES timesheets(id) ON DELETE SET NULL;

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

INSERT IGNORE INTO settings (skey, svalue) VALUES ('referral_bonus', '10');
