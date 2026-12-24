<?php
/**
 * Cleanup Rejected Applications Script
 * 
 * Deletes rejected student applications older than 30 days (configurable).
 * Removes associated photo files and logs the cleanup action.
 * 
 * Usage:
 *   php cleanup_rejected_applications.php [days=30]
 * 
 * Cron example (run daily at 3 AM):
 *   0 3 * * * /usr/bin/php /path/to/siwesMS/cleanup_rejected_applications.php 30 >> /var/log/siwesms_cleanup.log 2>&1
 */

require_once __DIR__ . '/config/app.php';

use App\Database;
use App\Models\StudentApplication;
use App\Models\Setting;

// Parse arguments
$daysOld = 30;
$dryRun = false;
foreach ($argv as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (is_numeric($arg) && $arg > 0) {
        $daysOld = (int) $arg;
    }
}

echo "========================================\n";
echo "SIWESMS Rejected Applications Cleanup\n";
echo "========================================\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Delete rejected applications older than: {$daysOld} days\n";
echo "Dry run: " . ($dryRun ? 'YES' : 'NO') . "\n";
echo "\n";

try {
    $deleted = StudentApplication::cleanupRejected($daysOld, $dryRun);
    
    if ($dryRun) {
        echo "[DRY RUN] Would delete {$deleted} application(s)\n";
    } else {
        echo "Successfully deleted {$deleted} application(s)\n";
    }
    
    // Also show stats
    $remaining = (int) Database::scalar(
        'SELECT COUNT(*) FROM student_applications WHERE status = "rejected" AND deleted_at IS NULL'
    );
    echo "Remaining rejected applications: {$remaining}\n";
    
    $total = (int) Database::scalar('SELECT COUNT(*) FROM student_applications WHERE deleted_at IS NULL');
    echo "Total active applications: {$total}\n";
    
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\nCleanup completed at " . date('Y-m-d H:i:s') . "\n";
exit(0);