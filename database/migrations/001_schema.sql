-- AICareer Guide schema. Compatible with MySQL 8.0+ and MariaDB 10.6+.
-- All timestamps are stored in UTC.

CREATE TABLE IF NOT EXISTS users (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email              VARCHAR(191) NOT NULL,
    password_hash      VARCHAR(255) NOT NULL,
    name               VARCHAR(100) NOT NULL,
    role               ENUM('user','admin') NOT NULL DEFAULT 'user',
    status             ENUM('active','disabled') NOT NULL DEFAULT 'active',
    session_version    INT UNSIGNED NOT NULL DEFAULT 1,
    email_verified_at  DATETIME NULL,
    github_username    VARCHAR(39) NULL,
    linkedin_url       VARCHAR(255) NULL,
    target_role        VARCHAR(80) NULL,
    experience_level   ENUM('student','beginner','junior','mid','senior') NOT NULL DEFAULT 'beginner',
    hours_per_week     TINYINT UNSIGNED NOT NULL DEFAULT 8,
    profile_text       MEDIUMTEXT NULL,
    profile_text_updated_at DATETIME NULL,
    timezone           VARCHAR(64) NOT NULL DEFAULT 'UTC',
    reminder_hour      TINYINT UNSIGNED NOT NULL DEFAULT 19,
    reminders_enabled  TINYINT(1) NOT NULL DEFAULT 1,
    email_reminders    TINYINT(1) NOT NULL DEFAULT 0,
    last_reminded_on   DATE NULL,
    last_login_at      DATETIME NULL,
    created_at         DATETIME NOT NULL,
    updated_at         DATETIME NOT NULL,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_reminders (reminders_enabled, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        ENUM('verify','reset') NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL,
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_tokens_user (user_id, type),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Curated, human-checked FREE learning resources. The AI may only pick from these.
CREATE TABLE IF NOT EXISTS resources (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug            VARCHAR(80) NOT NULL,
    title           VARCHAR(160) NOT NULL,
    url             VARCHAR(500) NOT NULL,
    provider        VARCHAR(80) NOT NULL,
    kind            ENUM('course','docs','lab','video','book','practice','article','roadmap') NOT NULL,
    level           ENUM('beginner','intermediate','advanced','all') NOT NULL DEFAULT 'all',
    tags            VARCHAR(255) NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    last_checked_at DATETIME NULL,
    last_status     SMALLINT NULL,
    UNIQUE KEY uq_resources_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One AI analysis. Built in steps (outline, then one call per month) to respect provider rate limits.
CREATE TABLE IF NOT EXISTS reports (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    status           ENUM('queued','outlined','building','ready','failed') NOT NULL DEFAULT 'queued',
    progress_step    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    progress_total   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status_message   VARCHAR(255) NULL,
    retry_after      DATETIME NULL,
    attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    target_role      VARCHAR(80) NOT NULL,
    months           TINYINT UNSIGNED NOT NULL,
    hours_per_week   TINYINT UNSIGNED NOT NULL,
    experience_level VARCHAR(20) NOT NULL,
    github_username  VARCHAR(39) NULL,
    inputs_json      LONGTEXT NOT NULL,
    result_json      LONGTEXT NULL,
    readiness_score  TINYINT UNSIGNED NULL,
    projected_score  TINYINT UNSIGNED NULL,
    github_score     TINYINT UNSIGNED NULL,
    profile_score    TINYINT UNSIGNED NULL,
    level            VARCHAR(20) NULL,
    provider         VARCHAR(40) NULL,
    model            VARCHAR(120) NULL,
    created_at       DATETIME NOT NULL,
    completed_at     DATETIME NULL,
    KEY idx_reports_user (user_id, created_at),
    CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A learning path (TryHackMe-style): path → modules (months) → units (weeks) → tasks.
CREATE TABLE IF NOT EXISTS paths (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    report_id        INT UNSIGNED NULL,
    title            VARCHAR(160) NOT NULL,
    target_role      VARCHAR(80) NOT NULL,
    status           ENUM('active','paused','completed','archived') NOT NULL DEFAULT 'active',
    baseline_score   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    target_score     TINYINT UNSIGNED NOT NULL DEFAULT 100,
    hours_per_week   TINYINT UNSIGNED NOT NULL DEFAULT 8,
    start_date       DATE NOT NULL,
    end_date         DATE NOT NULL,
    last_task_id     INT UNSIGNED NULL,
    last_activity_at DATETIME NULL,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    KEY idx_paths_user (user_id, status),
    CONSTRAINT fk_paths_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_paths_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modules (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    path_id   INT UNSIGNED NOT NULL,
    position  SMALLINT UNSIGNED NOT NULL,
    title     VARCHAR(160) NOT NULL,
    goal      VARCHAR(500) NULL,
    KEY idx_modules_path (path_id, position),
    CONSTRAINT fk_modules_path FOREIGN KEY (path_id) REFERENCES paths(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS units (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module_id  INT UNSIGNED NOT NULL,
    path_id    INT UNSIGNED NOT NULL,
    position   SMALLINT UNSIGNED NOT NULL,
    title      VARCHAR(160) NOT NULL,
    focus      VARCHAR(500) NULL,
    KEY idx_units_module (module_id, position),
    CONSTRAINT fk_units_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
    CONSTRAINT fk_units_path FOREIGN KEY (path_id) REFERENCES paths(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tasks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    path_id         INT UNSIGNED NOT NULL,
    unit_id         INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    position        SMALLINT UNSIGNED NOT NULL,
    title           VARCHAR(200) NOT NULL,
    description     TEXT NULL,
    type            ENUM('read','watch','practice','lab','build','review','apply') NOT NULL DEFAULT 'read',
    estimated_hours DECIMAL(5,1) NOT NULL DEFAULT 1.0,
    due_date        DATE NULL,
    status          ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
    started_at      DATETIME NULL,
    completed_at    DATETIME NULL,
    notes           TEXT NULL,
    is_custom       TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL,
    updated_at      DATETIME NOT NULL,
    KEY idx_tasks_unit (unit_id, position),
    KEY idx_tasks_user_due (user_id, status, due_date),
    KEY idx_tasks_path (path_id, status),
    CONSTRAINT fk_tasks_path FOREIGN KEY (path_id) REFERENCES paths(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS task_resources (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id     INT UNSIGNED NOT NULL,
    resource_id INT UNSIGNED NULL,
    title       VARCHAR(200) NOT NULL,
    url         VARCHAR(500) NOT NULL,
    provider    VARCHAR(80) NOT NULL,
    kind        VARCHAR(20) NOT NULL,
    KEY idx_task_resources_task (task_id),
    CONSTRAINT fk_tr_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_tr_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Used for streaks, the activity chart and "where you left off".
CREATE TABLE IF NOT EXISTS activity_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    path_id     INT UNSIGNED NULL,
    task_id     INT UNSIGNED NULL,
    action      VARCHAR(30) NOT NULL,
    local_date  DATE NOT NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_activity_user_date (user_id, local_date),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS push_subscriptions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    endpoint      VARCHAR(1000) NOT NULL,
    endpoint_hash CHAR(64) NOT NULL,
    p256dh        VARCHAR(255) NULL,
    auth_secret   VARCHAR(255) NULL,
    user_agent    VARCHAR(255) NULL,
    created_at    DATETIME NOT NULL,
    last_used_at  DATETIME NULL,
    UNIQUE KEY uq_push_endpoint (endpoint_hash),
    KEY idx_push_user (user_id),
    CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    title        VARCHAR(120) NOT NULL,
    body         VARCHAR(300) NOT NULL,
    url          VARCHAR(255) NOT NULL DEFAULT '/dashboard',
    created_at   DATETIME NOT NULL,
    delivered_at DATETIME NULL,
    read_at      DATETIME NULL,
    KEY idx_notifications_user (user_id, delivered_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_usage (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NULL,
    report_id         INT UNSIGNED NULL,
    provider          VARCHAR(40) NOT NULL,
    model             VARCHAR(120) NOT NULL,
    purpose           VARCHAR(40) NOT NULL,
    prompt_tokens     INT UNSIGNED NOT NULL DEFAULT 0,
    completion_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    success           TINYINT(1) NOT NULL,
    error             VARCHAR(255) NULL,
    latency_ms        INT UNSIGNED NOT NULL DEFAULT 0,
    created_at        DATETIME NOT NULL,
    KEY idx_ai_usage_created (created_at),
    KEY idx_ai_usage_user (user_id, created_at),
    CONSTRAINT fk_ai_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    rkey         CHAR(64) PRIMARY KEY,
    hits         INT UNSIGNED NOT NULL,
    window_start INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=ascii;

CREATE TABLE IF NOT EXISTS http_cache (
    ckey        CHAR(64) PRIMARY KEY,
    status      SMALLINT NOT NULL,
    body        MEDIUMTEXT NOT NULL,
    expires_at  DATETIME NOT NULL,
    KEY idx_http_cache_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_locks (
    name         VARCHAR(64) PRIMARY KEY,
    locked_until DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=ascii;
