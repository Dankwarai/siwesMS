<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;

/**
 * Bulk student import from CSV/XLSX files.
 *
 * Expected headers (in any order, case-insensitive):
 *   first_name (required), last_name (required), email, phone, gender,
 *   institution, department, course, level, matric_no, batch (batch name or id)
 */
class StudentImporter
{
    /**
     * @return array{imported:int, skipped:int, errors:array<int,string>}
     */
    public static function runFromFile(string $tmpPath, string $origName): array
    {
        $rows = self::readRows($tmpPath, $origName);
        return self::import($rows);
    }

    /**
     * Parse an uploaded file into an associative array of rows (indexed by header).
     */
    private static function readRows(string $path, string $origName): array
    {
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (in_array($ext, ['xlsx', 'xls'], true)) {
            // Validate it's really a spreadsheet before handing to PhpSpreadsheet
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);
            if (!in_array($mime, [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-excel',
                'application/octet-stream',
                'application/zip',
            ], true)) {
                throw new \RuntimeException('Invalid spreadsheet file.');
            }

            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
            return self::mapHeaderRows($sheet);
        }

        if ($ext === 'csv' || $ext === 'txt') {
            $handle = fopen($path, 'r');
            if ($handle === false) {
                throw new \RuntimeException('Unable to read the CSV file.');
            }
            $rows = [];
            $header = null;
            while (($line = fgetcsv($handle)) !== false) {
                if ($line === [null] || $line === null) {
                    continue;
                }
                if ($header === null) {
                    // Excel's "CSV UTF-8" starts with an invisible marker
                    $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line[0]);
                    $header = array_map('trim', $line);
                    continue;
                }
                if (count($line) === count($header)) {
                    $rows[] = array_combine($header, $line);
                }
            }
            fclose($handle);
            return $rows;
        }

        throw new \RuntimeException('Unsupported file type. Upload a CSV or Excel (.xlsx) file.');
    }

    /**
     * Converts 1-indexed alphabet sheet keys into header-keyed associative rows.
     */
    private static function mapHeaderRows(array $sheet): array
    {
        $rows = [];
        $headerNum = null;
        $header = [];
        foreach ($sheet as $row) {
            $values = array_values($row);
            if ($headerNum === null) {
                // First non-empty row becomes the header.
                $header = array_map('trim', array_map('strval', $values));
                $headerNum = count($header);
                continue;
            }
            if (count($values) !== $headerNum) {
                $values = array_pad($values, $headerNum, null);
            }
            $assoc = [];
            foreach ($header as $i => $colName) {
                $assoc[$colName] = $values[$i] ?? null;
            }
            $rows[] = $assoc;
        }
        return $rows;
    }

    private static function import(array $rows): array
    {
        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        $line = 1;

        foreach ($rows as $raw) {
            $line++;
            $rec = [];
            foreach ($raw as $key => $value) {
                $key = strtolower(trim((string) $key));
                $value = is_scalar($value) ? trim((string) $value) : '';
                if ($key === '') continue;
                $rec[$key] = $value;
            }

            $firstName = $rec['first_name'] ?? '';
            $lastName  = $rec['last_name'] ?? '';
            if ($firstName === '' || $lastName === '') {
                $result['skipped']++;
                $result['errors'][] = "Line $line: missing first_name or last_name — skipped.";
                continue;
            }

            $email = $rec['email'] ?? '';
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result['skipped']++;
                $result['errors'][] = "Line $line: invalid email '$email' — skipped.";
                continue;
            }
            // Duplicate email within the system
            if ($email !== '' && Database::fetch('SELECT id FROM users WHERE email = ?', [$email])) {
                $result['skipped']++;
                $result['errors'][] = "Line $line: email '$email' already exists — skipped.";
                continue;
            }

            $batchId = null;
            $batchRef = $rec['batch'] ?? '';
            if ($batchRef !== '') {
                $batch = Database::fetch('SELECT id FROM batches WHERE id = ? OR name = ?', [(int) $batchRef, $batchRef]);
                $batchId = $batch ? (int) $batch['id'] : null;
                if (!$batchId) {
                    $result['errors'][] = "Line $line: unknown batch '$batchRef' — student imported without a batch.";
                }
            }

            $gender = strtolower($rec['gender'] ?? '');
            if (!in_array($gender, ['male', 'female', 'other'], true)) {
                $gender = null;
            }

            $check = Validator::make($rec)
                ->date('siwes_start_date')->date('siwes_end_date')
                ->numeric('duration_months', 1, 12)
                ->enum('training_status', \App\Models\Student::STATUSES);
            $start = $rec['siwes_start_date'] ?? '';
            $end = $rec['siwes_end_date'] ?? '';
            if ($check->fails() || ($start !== '' && $end !== '' && $end <= $start)) {
                $result['skipped']++;
                $result['errors'][] = "Line $line: " . (array_values($check->errors())[0] ?? 'SIWES end date must be after the start date.') . ' Skipped.';
                continue;
            }

            $studentId = self::nextStudentId();
            try {
                $sid = Database::insert('students', [
                    'student_id'        => $studentId,
                    'first_name'        => $firstName,
                    'middle_name'       => $rec['middle_name'] ?? '',
                    'last_name'         => $lastName,
                    'siwes_start_date'  => $start ?: null,
                    'siwes_end_date'    => $end ?: null,
                    'duration_months'   => (int) (($rec['duration_months'] ?? '') ?: 3),
                    'training_status'   => ($rec['training_status'] ?? '') ?: 'pending',
                    'gender'            => $gender,
                    'phone'             => $rec['phone'] ?? '',
                    'email'             => $email,
                    'institution'       => $rec['institution'] ?? '',
                    'department'        => $rec['department'] ?? '',
                    'course'            => $rec['course'] ?? '',
                    'level'             => $rec['level'] ?? '',
                    'matric_no'         => $rec['matric_no'] ?? '',
                    'batch_id'          => $batchId,
                ]);
            } catch (\PDOException $e) {
                $result['skipped']++;
                $result['errors'][] = "Line $line: database error — {$e->getMessage()}";
                continue;
            }

            if ($sid && $email !== '') {
                self::createLogin($firstName, $lastName, $email, $studentId, $sid);
            }
            $result['imported']++;
        }

        return $result;
    }

    private static function nextStudentId(): string
    {
        $next = (int) Database::scalar('SELECT COUNT(*) FROM students') + 1;
        return 'SIW-' . date('Y') . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private static function createLogin(string $firstName, string $lastName, string $email, string $studentId, int $studentPk): void
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $firstName . '.' . $lastName));
        $username = substr($base, 0, 24) . '-' . substr($studentId, -3);
        $candidate = $username;
        $suffix = 1;
        while (Database::fetch('SELECT id FROM users WHERE username = ?', [$candidate])) {
            $candidate = $username . '-' . ($suffix++);
        }

        $tempPassword = AuthService::temporaryPassword();
        $uid = Database::insert('users', [
            'name'                 => trim($firstName . ' ' . $lastName),
            'username'             => $candidate,
            'email'                => $email,
            'password_hash'        => password_hash($tempPassword, PASSWORD_DEFAULT),
            'status'               => 'active',
            'must_change_password' => 1,
        ]);
        $roleId = (int) Database::scalar('SELECT id FROM roles WHERE slug = "student"');
        if ($roleId) {
            Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId]);
        }
        Database::update('students', ['user_id' => $uid], 'id = ?', [$studentPk]);

        $appName = (string) \App\Models\Setting::get('app.name', 'S&I IT Partners');
        Mailer::send(
            $email,
            'Your ' . $appName . ' student account',
            '<p>Hello ' . e($firstName . ' ' . $lastName) . ',</p>'
                . '<p>An account has been created for you on ' . e($appName) . '.</p>'
                . '<p>Username: <strong>' . e($candidate) . '</strong><br>Temporary password: <strong>' . e($tempPassword) . '</strong></p>'
                . '<p>Please log in and change your password immediately.</p>',
            "Username: $candidate" . PHP_EOL . "Temporary password: $tempPassword" . PHP_EOL . 'Please change it on first login.'
        );
    }
}
