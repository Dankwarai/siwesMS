#!/usr/bin/env bash
# ======================================================================
# S&I IT Partners - SIWES Training Management System
# One-time database setup helper.
#
# Usage (from project root):
#   sudo bash database/import_db.sh
# ======================================================================
set -euo pipefail

DB_NAME=${DB_NAME:-siwesms}
DB_USER=${DB_USER:-siwesms_user}
DB_PASS=${DB_PASS:-siwesms_pass_2026}
MYSQL_ROOT=${MYSQL_ROOT:-mysql}

echo ">> Creating database and user..."
$MYSQL_ROOT -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;"

echo ">> Importing schema..."
mysql -u "${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" < database/schema.sql

echo ">> Importing seed data..."
mysql -u "${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" < database/seed.sql

echo ">> Done. Demo accounts:"
echo "   Admin   -> admin / Admin@2026"
echo "   Manager -> manager1 / Manager@2026"
echo "   Student -> student1 / Student@2026"