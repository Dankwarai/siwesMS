-- S&I IT Partners - SIWES Training Management System
-- One-time database setup (run as root via sudo).
-- Run:  sudo mysql < database/db_setup.sql

CREATE DATABASE IF NOT EXISTS siwesms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'siwesms_user'@'localhost' IDENTIFIED BY 'siwesms_pass_2026';
GRANT ALL PRIVILEGES ON siwesms.* TO 'siwesms_user'@'localhost';
FLUSH PRIVILEGES;