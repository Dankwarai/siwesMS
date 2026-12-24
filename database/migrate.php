<?php

declare(strict_types=1);

// MySQL DDL commits implicitly. Run only against a backed-up installation.
if (PHP_SAPI !== 'cli' || !getenv('DB_NAME')) {
    throw new RuntimeException("Set DB_NAME explicitly and run from the command line.");
}

require_once __DIR__ . '/../vendor/autoload.php';
define('CONFIG_PATH', dirname(__DIR__) . '/config');
$pdo = App\Database::pdo();
if (!$pdo->query("SHOW TABLES LIKE 'settings'")->fetchColumn()) {
    throw new RuntimeException('Install the base schema first.');
}
if (!(int) $pdo->query("SELECT GET_LOCK(CONCAT('siwes:', MD5(DATABASE())), 5)")->fetchColumn()) {
    throw new RuntimeException('Another migration is running.');
}

$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(120) PRIMARY KEY,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');
$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$record = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');

foreach (glob(__DIR__ . '/updates/[0-9]*.sql') as $file) {
    $version = basename($file);
    if (in_array($version, $applied, true)) {
        continue;
    }
    $sql = file_get_contents($file);
    if (!$sql) {
        throw new RuntimeException("Cannot read $version");
    }
    if ($version === '001_settings_upgrade.sql') {
        $columns = $pdo->query('SHOW COLUMNS FROM settings')->fetchAll(PDO::FETCH_COLUMN);
        $existing = array_intersect(['description', 'default_value', 'updated_by'], $columns);
        if (count($existing) === 3) {
            $record->execute([$version]);
            echo "Already installed $version\n";
            continue;
        }
        if ($existing) {
            throw new RuntimeException('Partial settings upgrade. Inspect settings before continuing.');
        }
    }
    echo "Applying $version\n";
    $pdo->exec($sql);
    $record->execute([$version]);
}
