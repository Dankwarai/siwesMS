<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Backup;

class BackupController extends Controller
{
    public function index(): void
    {
        $backups = Database::fetchAll('SELECT * FROM backups ORDER BY id DESC LIMIT 100');
        $this->view('backups/index', [
            'pageTitle' => 'Database Backups',
            'backups'   => $backups,
            'backupPath'=> BACKUP_PATH,
            'canCreate' => is_writable(BACKUP_PATH),
        ]);
    }

    public function create(): void
    {
        $this->requireCsrf();
        $db = require CONFIG_PATH . '/database.php';

        try {
            $filename = 'siwesms_' . date('Y-m-d_His') . '.sql';
            $dest = BACKUP_PATH . '/' . $filename;

            // mysqldump with dedicated user (fallback to root with -p inherited)
            $cmd = sprintf(
                'mysqldump --no-tablespaces -h %s -P %d -u %s --password=%s --single-transaction %s > %s',
                escapeshellarg($db['host']),
                (int) $db['port'],
                escapeshellarg($db['username']),
                escapeshellarg($db['password']),
                escapeshellarg($db['database']),
                escapeshellarg($dest)
            );
            exec($cmd . ' 2>&1', $out, $code);

            if ($code !== 0 || !is_file($dest) || filesize($dest) < 32) {
                // Fallback: export via PDO (works without shell access)
                $this->pdoDump($dest);
            }

            $id = (int) Database::insert('backups', [
                'filename'   => $filename,
                'file_size'  => (int) (filesize($dest) ?: 0),
                'backup_type'=> 'manual',
                'created_by' => auth_id(),
            ]);
        } catch (\Throwable $e) {
            flash('error', 'Backup failed: ' . $e->getMessage());
            back('backups');
        }

        $this->audit('backup.create', 'Backups', $id, 'Created database backup ' . $filename);
        flash('success', 'Backup created successfully.');
        redirect('backups');
    }

    public function download(array $params): never
    {
        $backup = Database::fetch('SELECT * FROM backups WHERE id = ?', [(int) $params['id']]);
        if (!$backup) {
            abort(404, 'Backup not found.');
        }
        $file = BACKUP_PATH . '/' . $backup['filename'];
        if (!is_file($file)) {
            abort(404, 'Backup file is missing from disk.');
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $backup = Database::fetch('SELECT * FROM backups WHERE id = ?', [(int) $params['id']]);
        if (!$backup) {
            abort(404, 'Backup not found.');
        }
        $file = BACKUP_PATH . '/' . $backup['filename'];
        if (is_file($file)) {
            @unlink($file);
        }
        Backup::delete((int) $params['id']);
        $this->audit('backup.delete', 'Backups', (int) $params['id'], 'Deleted backup');
        flash('success', 'Backup deleted.');
        redirect('backups');
    }

    private function pdoDump(string $dest): void
    {
        $db = require CONFIG_PATH . '/database.php';
        $pdo = new \PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['database']),
            $db['username'],
            $db['password'],
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        $sql = "-- S&I IT Partners SIWESMS backup\n-- Generated " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tables as $t) {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(\PDO::FETCH_NUM)[1];
            $sql .= "\nDROP TABLE IF EXISTS `$t`;\n$create;\n";
            $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll(\PDO::FETCH_NUM);
            if ($rows) {
                foreach ($rows as $i => $r) {
                    $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($r));
                    if ($i % 100 === 0) {
                        $sql .= "INSERT INTO `$t` VALUES ";
                    }
                    $sql .= '(' . implode(',', $vals) . (($i % 100 === 99 || $i === count($rows) - 1) ? ";\n" : ",\n");
                }
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        file_put_contents($dest, $sql);
    }
}