CREATE TABLE IF NOT EXISTS interviews (
 application_id BIGINT UNSIGNED PRIMARY KEY,
 starts_at_utc DATETIME NOT NULL,
 duration_minutes SMALLINT UNSIGNED NOT NULL,
 meeting_type ENUM('online','onsite','phone') NOT NULL,
 details VARCHAR(460) NOT NULL DEFAULT '',
 cancelled_at_utc DATETIME NULL,
 updated_at_utc DATETIME NOT NULL,
 INDEX interviews_start (starts_at_utc,application_id),
 CONSTRAINT interview_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
 CONSTRAINT interview_duration CHECK (duration_minutes IN (15,30,45,60,90))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interview_zoom_links (
 application_id BIGINT UNSIGNED PRIMARY KEY,
 join_url VARCHAR(1200) NULL,
 CONSTRAINT interview_zoom_application FOREIGN KEY (application_id) REFERENCES interviews(application_id) ON DELETE CASCADE
) ENGINE=InnoDB;
