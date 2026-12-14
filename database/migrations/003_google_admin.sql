-- v2.2: Sign in with Google, sign-in history for the admin page.

ALTER TABLE users
    ADD COLUMN google_sub VARCHAR(64) NULL,
    ADD COLUMN avatar_url VARCHAR(500) NULL,
    ADD COLUMN password_set TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN login_count INT UNSIGNED NOT NULL DEFAULT 0,
    ADD UNIQUE KEY uq_users_google (google_sub);

-- Successful sign-ins only (kept 90 days, see Cron).
CREATE TABLE IF NOT EXISTS login_events (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    method      ENUM('password','google') NOT NULL,
    ip          VARCHAR(45) NOT NULL,
    user_agent  VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_login_events_created (created_at),
    KEY idx_login_events_user (user_id, created_at),
    CONSTRAINT fk_login_events_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
