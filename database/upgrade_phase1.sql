-- =====================================================================
-- Docket — upgrade for installs made BEFORE "Phase 1" (chat files, invites, alerts,
-- review replies, change requests). Run once in phpMyAdmin on the existing `docket` database.
-- Fresh installs do NOT need this file (schema.sql already contains everything).
-- =====================================================================
SET NAMES utf8mb4;
ALTER TABLE messages ADD COLUMN file_id INT UNSIGNED NULL AFTER body,
  ADD CONSTRAINT fk_msg_file FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE SET NULL;
ALTER TABLE reviews ADD COLUMN reply TEXT NULL AFTER comment, ADD COLUMN replied_at DATETIME NULL AFTER reply;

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
