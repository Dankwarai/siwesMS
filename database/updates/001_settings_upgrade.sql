-- ======================================================================
-- S&I IT Partners - SIWES Training Management System
-- Incremental update 001: settings table upgrade + new settings rows.
--
-- Run ONCE against an existing database:
--   mysql -u siwesms_user -p siwesms < database/updates/001_settings_upgrade.sql
--
-- Fresh installs do NOT need this file: database/schema.sql and
-- database/seed.sql already contain the equivalent definitions.
-- ======================================================================

ALTER TABLE settings
    ADD COLUMN description  VARCHAR(255) DEFAULT NULL COMMENT 'Help text shown under the field' AFTER options,
    ADD COLUMN default_value TEXT DEFAULT NULL COMMENT 'Factory default, used by Reset' AFTER description,
    ADD COLUMN updated_by   INT UNSIGNED DEFAULT NULL COMMENT 'users.id of last editor' AFTER is_public,
    ADD INDEX idx_st_group (group_name),
    ADD INDEX idx_st_updated_by (updated_by);

-- ----------------------------------------------------------------------
-- New rows added by this update (INSERT IGNORE keeps a re-run harmless).
-- ----------------------------------------------------------------------
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order) VALUES ('system.maintenance_message', '', 'system', 'Maintenance Message', 'textarea', 'Shown on the maintenance page instead of the default message. Leave blank to use the default.', '', 0, 34);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order) VALUES ('curriculum.default_has_divisions', '0', 'curriculum', 'Subjects Use Divisions by Default', 'switch', 'Pre-ticks "Group modules by divisions" on new subject forms.', '0', 1, 33);

-- ----------------------------------------------------------------------
-- Help text + factory defaults for rows that already exist (from seed.sql).
-- Without default_value, "Reset to defaults" has nothing to reset to.
-- ----------------------------------------------------------------------
UPDATE settings SET description = 'Shown in the sidebar, login page, emails and printed documents.', default_value = 'S&I IT Partners' WHERE setting_key = 'app.name';
UPDATE settings SET description = 'Short tagline shown under the logo on the login screen.', default_value = 'SIWES Training Management System' WHERE setting_key = 'app.tagline';
UPDATE settings SET description = 'Image used in the sidebar, favicon and error pages. Recommended: square PNG or JPG.', default_value = 'assets/images/logo.jpg' WHERE setting_key = 'app.logo';
UPDATE settings SET description = 'Printed on certificates and student reports.', default_value = 'No. 12, Kano Business District, Kano, Nigeria' WHERE setting_key = 'app.address';
UPDATE settings SET description = 'Printed on certificates and student reports.', default_value = '+234 800 000 0000' WHERE setting_key = 'app.phone';
UPDATE settings SET description = 'Printed on certificates and student reports.', default_value = 'info@siitpartners.com' WHERE setting_key = 'app.email';
UPDATE settings SET description = 'Shown on printed documents.', default_value = 'www.siitpartners.com' WHERE setting_key = 'app.website';
UPDATE settings SET description = 'Used as the description on the login page and browser metadata.', default_value = 'S&I IT Partners provides industrial training (SIWES) for students in IT fundamentals, networking, programming, data analysis, graphics design and CCTV installation.' WHERE setting_key = 'app.description';
UPDATE settings SET description = 'Main accent colour for buttons, links and highlights.', default_value = '#027DC3' WHERE setting_key = 'branding.primary_color';
UPDATE settings SET description = 'Supporting colour used for gradients and secondary accents.', default_value = '#76C5EE' WHERE setting_key = 'branding.secondary_color';
UPDATE settings SET description = 'Full-screen background image on the login and password screens.', default_value = '' WHERE setting_key = 'branding.login_background';
UPDATE settings SET description = 'Pre-filled when creating a new training batch.', default_value = '3' WHERE setting_key = 'training.default_duration_months';
UPDATE settings SET description = 'Used to convert months into weeks when planning a batch.', default_value = '4' WHERE setting_key = 'training.weeks_per_month';
UPDATE settings SET description = 'Pre-filled for new batches and attendance time-in fields.', default_value = '09:00' WHERE setting_key = 'training.default_start_time';
UPDATE settings SET description = 'Pre-filled for new batches and attendance time-out fields.', default_value = '13:00' WHERE setting_key = 'training.default_end_time';
UPDATE settings SET description = 'Comma-separated days sessions run, e.g. Monday,Wednesday.', default_value = 'Monday,Wednesday' WHERE setting_key = 'training.working_days';
UPDATE settings SET description = 'Default working weeks used for curriculum planning and new batches.', default_value = '12' WHERE setting_key = 'training.working_weeks';
UPDATE settings SET description = 'Minutes after a session starts before a trainee is marked late.', default_value = '15' WHERE setting_key = 'attendance.late_threshold_minutes';
UPDATE settings SET description = 'Minimum attendance a trainee must reach to be eligible to graduate.', default_value = '75' WHERE setting_key = 'attendance.min_percentage';
UPDATE settings SET description = 'Minimum score for a grade A. Must be greater than or equal to the grade B minimum.', default_value = '80' WHERE setting_key = 'assessment.grade_a_min';
UPDATE settings SET description = 'Minimum score for a grade B. Must sit between grade A and grade C.', default_value = '70' WHERE setting_key = 'assessment.grade_b_min';
UPDATE settings SET description = 'Minimum score for a grade C. Must sit between grade B and grade D.', default_value = '60' WHERE setting_key = 'assessment.grade_c_min';
UPDATE settings SET description = 'Minimum score for a grade D. Must be greater than or equal to the passing score.', default_value = '50' WHERE setting_key = 'assessment.grade_d_min';
UPDATE settings SET description = 'Score required to pass an assessment. Must not exceed the grade D minimum.', default_value = '50' WHERE setting_key = 'assessment.pass_score';
UPDATE settings SET description = 'Master switch for in-app notifications. Turning this off suppresses all of them.', default_value = '1' WHERE setting_key = 'notifications.enabled';
UPDATE settings SET description = 'Idle minutes before a signed-in user is logged out.', default_value = '60' WHERE setting_key = 'security.session_timeout_minutes';
UPDATE settings SET description = 'Failed logins allowed within the window before the account is locked out.', default_value = '5' WHERE setting_key = 'security.login_attempt_limit';
UPDATE settings SET description = 'Length of the failed-login counting window, in minutes.', default_value = '15' WHERE setting_key = 'security.login_attempt_window_minutes';
UPDATE settings SET description = 'Minimum characters required when setting a password.', default_value = '8' WHERE setting_key = 'security.password_min_length';
UPDATE settings SET description = 'Applied to every date and time the system records.', default_value = 'Africa/Lagos' WHERE setting_key = 'system.timezone';
UPDATE settings SET description = 'PHP date format used across lists and reports, e.g. Y-m-d or d/m/Y.', default_value = 'Y-m-d' WHERE setting_key = 'system.date_format';
UPDATE settings SET description = 'Blocks everyone except signed-in staff. Sign out after saving to see the maintenance page.', default_value = '0' WHERE setting_key = 'system.maintenance_mode';

-- End of update 001
