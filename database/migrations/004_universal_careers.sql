-- Universal careers: field of work, separate LinkedIn text, portfolio and other profile links,
-- and new task kinds for self-marketing (share), networking and small setup jobs.
ALTER TABLE users
    ADD COLUMN career_field VARCHAR(40) NULL AFTER target_role,
    ADD COLUMN linkedin_text MEDIUMTEXT NULL AFTER profile_text_updated_at,
    ADD COLUMN portfolio_url VARCHAR(300) NULL AFTER linkedin_url,
    ADD COLUMN links_json TEXT NULL AFTER portfolio_url;

ALTER TABLE reports
    ADD COLUMN career_field VARCHAR(40) NULL AFTER target_role,
    ADD COLUMN presence_score TINYINT UNSIGNED NULL AFTER profile_score;

ALTER TABLE tasks
    MODIFY type ENUM('read','watch','practice','lab','build','review','apply','share','network','setup') NOT NULL DEFAULT 'read';
