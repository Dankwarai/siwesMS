CREATE TABLE IF NOT EXISTS student_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_code VARCHAR(20) NOT NULL UNIQUE,
    first_name VARCHAR(60) NOT NULL,
    middle_name VARCHAR(60) DEFAULT NULL,
    last_name VARCHAR(60) NOT NULL,
    gender ENUM('male','female','other') DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    institution VARCHAR(150) DEFAULT NULL,
    department VARCHAR(120) DEFAULT NULL,
    course VARCHAR(150) DEFAULT NULL,
    level VARCHAR(30) DEFAULT NULL,
    matric_no VARCHAR(60) DEFAULT NULL,
    siwes_start_date DATE DEFAULT NULL,
    siwes_end_date DATE DEFAULT NULL,
    duration_months TINYINT UNSIGNED DEFAULT 3,
    emergency_contact VARCHAR(120) DEFAULT NULL,
    emergency_phone VARCHAR(30) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    preferred_batch_id INT UNSIGNED DEFAULT NULL,
    status ENUM('pending_verification','pending','under_review','approved','rejected') NOT NULL DEFAULT 'pending_verification',
    admin_notes TEXT DEFAULT NULL,
    verification_token VARCHAR(64) DEFAULT NULL,
    verification_expires DATETIME DEFAULT NULL,
    email_verified_at DATETIME DEFAULT NULL,
    reviewed_by INT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    CONSTRAINT fk_app_batch FOREIGN KEY (preferred_batch_id) REFERENCES batches(id) ON DELETE SET NULL,
    CONSTRAINT fk_app_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_app_status (status),
    INDEX idx_app_email (email),
    INDEX idx_app_matric (matric_no),
    INDEX idx_app_token (verification_token),
    INDEX idx_app_ref (reference_code),
    INDEX idx_app_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS application_cleanup_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    action ENUM('deleted_rejected') NOT NULL,
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_acl_app (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Older installations may already have the estimated duration.
SET @topic_sql = IF(EXISTS(
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'topics' AND column_name = 'est_minutes'
), 'SELECT 1', 'ALTER TABLE topics ADD COLUMN est_minutes INT UNSIGNED DEFAULT NULL AFTER default_week');
PREPARE topic_upgrade FROM @topic_sql;
EXECUTE topic_upgrade;
DEALLOCATE PREPARE topic_upgrade;

-- Preserve custom role assignments. Administrators assign new permissions after upgrade.
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('students.applications.view', 'View Student Applications', 'Students');
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('students.applications.approve', 'Approve Student Applications', 'Students');
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('students.applications.reject', 'Reject Student Applications', 'Students');
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('certificates.generate', 'Generate Certificates', 'Certificates');
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('certificates.template.manage', 'Manage Certificate Templates', 'Certificates');
INSERT IGNORE INTO permissions (slug, name, module) VALUES ('chat.view', 'View Chat', 'Chat');
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.driver', 'log', 'email', 'Email Driver', 'select', 'How to send emails. "log" writes to storage/logs/mail.log (dev). "smtp" sends via SMTP server.', 'log', 0, 26, '{"choices": [{"value": "log", "label": "Log Only (Development)"}, {"value": "smtp", "label": "SMTP (Production)"}]}');
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.host', 'smtp.gmail.com', 'email', 'SMTP Host', 'text', 'SMTP server hostname (e.g., smtp.gmail.com, smtp.office365.com).', 'smtp.gmail.com', 0, 27, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.port', '587', 'email', 'SMTP Port', 'number', 'SMTP server port (587 for TLS, 465 for SSL, 25 for plain).', '587', 0, 28, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.encryption', 'tls', 'email', 'SMTP Encryption', 'select', 'Encryption method for SMTP connection.', 'tls', 0, 29, '{"choices": [{"value": "tls", "label": "TLS (STARTTLS)"}, {"value": "ssl", "label": "SSL"}, {"value": "", "label": "None"}]}');
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.username', '', 'email', 'SMTP Username', 'text', 'SMTP authentication username (usually your full email address).', '', 0, 30, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.password', '', 'email', 'SMTP Password', 'text', 'SMTP authentication password (use Gmail App Password, not your login password).', '', 0, 31, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.from', '', 'email', 'From Email', 'text', 'Email address used as sender (e.g., noreply@yourdomain.com). Falls back to SMTP username if empty.', '', 0, 32, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.from_name', 'S&I IT Partners', 'email', 'From Name', 'text', 'Name shown as sender in recipient inbox.', 'S&I IT Partners', 0, 33, NULL);
INSERT IGNORE INTO settings (setting_key, setting_value, group_name, label, setting_type, description, default_value, is_public, sort_order, options) VALUES ('email.smtp_auth', '1', 'email', 'SMTP Authentication', 'switch', 'Enable SMTP authentication (required by most providers).', '1', 0, 34, NULL);
