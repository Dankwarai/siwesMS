<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use App\Services\CertificateRenderer;

class Certificate extends BaseModel
{
    protected static string $table = 'certificates';

    public static function eligibilityError(array $student, string $issueDate): ?string
    {
        if (($student['training_status'] ?? '') !== 'completed') {
            return 'Mark training as completed after reviewing the student’s record.';
        }
        $start = $student['siwes_start_date'] ?? '';
        $end = $student['siwes_end_date'] ?? '';
        foreach ([$start, $end, $issueDate] as $date) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8), (int)$date)) {
                return 'Provide valid training and issue dates.';
            }
        }
        if ($start > $end || $end > $issueDate || $issueDate > date('Y-m-d')) {
            return 'Check the training period. Issue from the last training day through today.';
        }
        return null;
    }

    public static function issue(int $studentId, string $date, int $issuer): int
    {
        $file = null;
        try {
            return Database::transaction(static function () use ($studentId, $date, $issuer, &$file) {
                $student = Database::fetch('SELECT * FROM students WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$studentId]);
                if (!$student) {
                    throw new \DomainException('Select a valid student.');
                }
                if (Database::scalar('SELECT id FROM certificates WHERE student_id=? FOR UPDATE', [$studentId])) {
                    throw new \DomainException('This student already has a certificate.');
                }
                if ($reason = self::eligibilityError($student, $date)) {
                    throw new \DomainException($reason);
                }
                // Reserve the database ID first so concurrent issuers never share a sequence number.
                $id = Database::insert('certificates', [
                    'student_id' => $studentId, 'issue_date' => $date, 'issued_by' => $issuer,
                    'certificate_number' => bin2hex(random_bytes(16)),
                ]);
                $number = sprintf('SIW-CERT-%s-%04d', substr($date, 0, 4), $id);
                Database::update('certificates', ['certificate_number' => $number], 'id=?', [$id]);
                $png = CertificateRenderer::png($student, ['certificate_number' => $number]);
                $dir = STORAGE_PATH . '/certificates/issued';
                if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                    throw new \RuntimeException('Certificate storage unavailable.');
                }
                $relative = 'certificates/issued/' . bin2hex(random_bytes(16));
                $file = STORAGE_PATH . '/' . $relative . '.png';
                if (file_put_contents($file, $png, LOCK_EX) !== strlen($png)) {
                    throw new \RuntimeException('Incomplete certificate file.');
                }
                $pdf = CertificateRenderer::pdf($png);
                if (file_put_contents(STORAGE_PATH . '/' . $relative . '.pdf', $pdf, LOCK_EX) !== strlen($pdf)) {
                    throw new \RuntimeException('Incomplete certificate PDF.');
                }
                Database::update('certificates', ['pdf_path' => $relative . '.pdf'], 'id=?', [$id]);
                return $id;
            });
        } catch (\Throwable $e) {
            if ($file) {
                foreach ([$file, substr($file, 0, -3) . 'pdf'] as $path) {
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
            }
            throw $e;
        }
    }

    public static function issued(int $id, ?int $owner = null): ?array
    {
        return Database::fetch(
            'SELECT s.*, c.certificate_number, c.issue_date, c.pdf_path FROM certificates c
             JOIN students s ON s.id=c.student_id WHERE c.id=? AND s.deleted_at IS NULL'
             . ($owner === null ? '' : ' AND s.user_id=?'), $owner === null ? [$id] : [$id, $owner]
        );
    }

    public static function contents(array $record, string $format): string
    {
        if (!in_array($format, ['png', 'pdf'], true)) {
            throw new \InvalidArgumentException('Invalid format');
        }
        if (preg_match('~^certificates/issued/[a-f0-9]{32}\.pdf$~D', $record['pdf_path'] ?? '')) {
            $path = STORAGE_PATH . '/' . substr($record['pdf_path'], 0, -3) . $format;
            if (!is_file($path)) {
                throw new \RuntimeException('Restore the issued certificate from backup.');
            }
            return file_get_contents($path);
        }
        // Historical certificates have no saved image.
        $png = CertificateRenderer::png($record, $record);
        return $format === 'pdf' ? CertificateRenderer::pdf($png) : $png;
    }
}
