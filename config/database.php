<?php
/**
 * S&I IT Partners - SIWES Training Management System
 * Database connection configuration.
 *
 * Edit the credentials below to match your environment.
 */

declare(strict_types=1);

return [
    'driver'   => 'mysql',
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'port'     => (int) (getenv('DB_PORT') ?: 3306),
    'database' => getenv('DB_NAME') ?: 'siwesms',
    'username' => getenv('DB_USER') ?: 'siwesms_user',
    'password' => getenv('DB_PASS') ?: 'siwesms_pass_2026',
    'charset'  => 'utf8mb4',
    'collation'=> 'utf8mb4_unicode_ci',
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];