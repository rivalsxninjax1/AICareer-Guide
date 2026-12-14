-- v2.1: study days (if-then plans), private calendar feed, AI task coach cache.

ALTER TABLE users
    ADD COLUMN study_days VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6,7',
    ADD COLUMN calendar_token CHAR(40) NULL,
    ADD UNIQUE KEY uq_users_calendar (calendar_token);

ALTER TABLE tasks
    ADD COLUMN coach_json MEDIUMTEXT NULL,
    ADD COLUMN coach_at DATETIME NULL;
