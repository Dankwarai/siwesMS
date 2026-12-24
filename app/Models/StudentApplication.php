<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class StudentApplication extends BaseModel
{
    protected static string $table = 'student_applications';
    protected static array $searchable = ['reference_code', 'first_name', 'last_name', 'email', 'matric_no', 'institution', 'course'];

    public const STATUSES = [
        'pending_verification' => 'Pending Email Verification',
        'pending'              => 'Pending Review',
        'under_review'         => 'Under Review',
        'approved'             => 'Approved',
        'rejected'             => 'Rejected',
    ];

    /**
     * List applications for admin with filters and pagination.
     */
    public static function listForAdmin(int $perPage = 15, array $filters = []): array
    {
        $where = ['sa.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(sa.reference_code LIKE :s1 OR sa.first_name LIKE :s2 OR sa.last_name LIKE :s3 OR sa.email LIKE :s4 OR sa.matric_no LIKE :s5 OR sa.institution LIKE :s6 OR sa.course LIKE :s7)';
            $params['s1'] = '%' . $filters['search'] . '%';
            $params['s2'] = '%' . $filters['search'] . '%';
            $params['s3'] = '%' . $filters['search'] . '%';
            $params['s4'] = '%' . $filters['search'] . '%';
            $params['s5'] = '%' . $filters['search'] . '%';
            $params['s6'] = '%' . $filters['search'] . '%';
            $params['s7'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'sa.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['batch_id'])) {
            $where[] = 'sa.preferred_batch_id = :batch';
            $params['batch'] = $filters['batch_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(sa.created_at) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(sa.created_at) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM student_applications sa WHERE ' . implode(' AND ', $where),
            $params
        );
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min((int) ($filters['page'] ?? 1), $pages));
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT sa.*, b.name AS preferred_batch_name
             FROM student_applications sa
             LEFT JOIN batches b ON b.id = sa.preferred_batch_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY sa.created_at DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return [
            'rows'     => $rows,
            'total'    => $count,
            'page'     => $page,
            'pages'    => $pages,
            'per_page' => $perPage,
            'from'     => $count ? $offset + 1 : 0,
            'to'       => min($count, $offset + $perPage),
        ];
    }

    /**
     * Find application by ID (including soft-deleted for admin review).
     */
    public static function find(int $id, bool $withDeleted = false): ?array
    {
        $where = $withDeleted ? 'sa.id = ?' : 'sa.id = ? AND sa.deleted_at IS NULL';
        return Database::fetch(
            'SELECT sa.*, b.name AS preferred_batch_name
             FROM student_applications sa
             LEFT JOIN batches b ON b.id = sa.preferred_batch_id
             WHERE ' . $where,
            [$id]
        );
    }

    /**
     * Find by verification token.
     */
    public static function findByToken(string $token): ?array
    {
        return Database::fetch(
            'SELECT sa.*, b.name AS preferred_batch_name
             FROM student_applications sa
             LEFT JOIN batches b ON b.id = sa.preferred_batch_id
             WHERE sa.verification_token = ? AND sa.deleted_at IS NULL',
            [$token]
        );
    }

    /**
     * Find by reference code.
     */
    public static function findByReference(string $referenceCode): ?array
    {
        return Database::fetch(
            'SELECT sa.*, b.name AS preferred_batch_name
             FROM student_applications sa
             LEFT JOIN batches b ON b.id = sa.preferred_batch_id
             WHERE sa.reference_code = ? AND sa.deleted_at IS NULL',
            [$referenceCode]
        );
    }

    /**
     * Check if email or matric_no already exists in applications (non-rejected) or students.
     */
    public static function hasDuplicate(string $email, string $matricNo = '', ?int $excludeId = null): ?string
    {
        // Check students table
        if ($matricNo !== '') {
            $student = Database::fetch(
                'SELECT id FROM students WHERE matric_no = ? AND deleted_at IS NULL' . ($excludeId ? ' AND id != ?' : ''),
                $excludeId ? [$matricNo, $excludeId] : [$matricNo]
            );
            if ($student) return 'matric_no';
        }
        if ($email !== '') {
            $student = Database::fetch(
                'SELECT id FROM students WHERE email = ? AND deleted_at IS NULL' . ($excludeId ? ' AND id != ?' : ''),
                $excludeId ? [$email, $excludeId] : [$email]
            );
            if ($student) return 'email';
        }

        // The email may belong to staff. A deleted student's login can be used again.
        if ($email !== '' && ($user = User::findByEmail($email)) && !User::isFreeStudentLogin((int) $user['id'])) {
            return 'account';
        }

        // Check applications table still waiting for an answer. Approved ones became students, checked above.
        if ($matricNo !== '') {
            $app = Database::fetch(
                'SELECT id FROM student_applications WHERE matric_no = ? AND status NOT IN ("rejected", "approved") AND NOT (status = "pending_verification" AND verification_expires < "' . date('Y-m-d H:i:s') . '") AND deleted_at IS NULL' . ($excludeId ? ' AND id != ?' : ''),
                $excludeId ? [$matricNo, $excludeId] : [$matricNo]
            );
            if ($app) return 'matric_no';
        }
        if ($email !== '') {
            $app = Database::fetch(
                'SELECT id FROM student_applications WHERE email = ? AND status NOT IN ("rejected", "approved") AND NOT (status = "pending_verification" AND verification_expires < "' . date('Y-m-d H:i:s') . '") AND deleted_at IS NULL' . ($excludeId ? ' AND id != ?' : ''),
                $excludeId ? [$email, $excludeId] : [$email]
            );
            if ($app) return 'email';
        }

        return null;
    }

    /**
     * Generate unique reference code: APP-YYYY-NNNN
     */
    public static function generateReferenceCode(): string
    {
        $year = date('Y');
        $prefix = "APP-{$year}-";
        $last = Database::scalar(
            'SELECT reference_code FROM student_applications WHERE reference_code LIKE ? ORDER BY id DESC LIMIT 1',
            [$prefix . '%']
        );
        $next = 1;
        if ($last) {
            $parts = explode('-', $last);
            $next = (int) ($parts[2] ?? 0) + 1;
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate secure verification token.
     */
    public static function generateVerificationToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Generate a unique student code: SIW-YYYY-NNNN
     */
    public static function generateStudentCode(): string
    {
        $year = date('Y');
        $prefix = "SIW-{$year}-";
        $last = Database::scalar(
            'SELECT student_id FROM students WHERE student_id LIKE ? ORDER BY id DESC LIMIT 1',
            [$prefix . '%']
        );
        $next = 1;
        if ($last) {
            $parts = explode('-', $last);
            $next = (int) ($parts[2] ?? 0) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Database::fetch('SELECT id FROM students WHERE student_id = ?', [$code]));

        return $code;
    }

    /**
     * Create application from validated data.
     */
    public static function create(array $data): int
    {
        $data['reference_code'] = self::generateReferenceCode();
        $data['verification_token'] = self::generateVerificationToken();
        $data['verification_expires'] = date('Y-m-d H:i:s', time() + 86400); // 24 hours
        $data['status'] = 'pending_verification';

        return Database::insert(self::$table, $data);
    }

    /**
     * Mark email as verified.
     */
    public static function verifyEmail(int $id): bool
    {
        $updated = Database::update(
            self::$table,
            [
                'status' => 'pending',
                'email_verified_at' => date('Y-m-d H:i:s'),
                // The token stays, so opening the link again says "already verified"
                'verification_expires' => null,
            ],
            'id = ? AND status = "pending_verification" AND verification_expires > NOW()',
            [$id]
        );
        return $updated > 0;
    }

    /**
     * New link for an application whose email was never verified. Returns it, or null
     * when there is none or a link was sent in the last minute.
     */
    public static function renewVerification(string $email): ?array
    {
        $app = Database::fetch(
            'SELECT id, matric_no FROM student_applications
             WHERE email = ? AND status = "pending_verification" AND deleted_at IS NULL
               AND (verification_expires IS NULL OR verification_expires < ?)
             ORDER BY id DESC LIMIT 1',
            [$email, date('Y-m-d H:i:s', time() + 86400 - 60)]
        );
        if (!$app || self::hasDuplicate($email, (string) $app['matric_no'], (int) $app['id'])) {
            return null;
        }
        Database::update(self::$table, [
            'verification_token'   => self::generateVerificationToken(),
            'verification_expires' => date('Y-m-d H:i:s', time() + 86400),
        ], 'id = ?', [(int) $app['id']]);
        return self::find((int) $app['id']);
    }

    /**
     * Approve application and create student + user account.
     * Returns student ID on success, false on failure.
     */
    public static function approve(
        int $appId,
        int $adminId,
        int $batchId,
        ?int $managerId,
        ?int $instructorId,
        ?string $adminNotes = null
    ): array {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            // Lock the application row
            $app = Database::fetch(
                'SELECT * FROM student_applications WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
                [$appId]
            );
            if (!$app) {
                throw new \RuntimeException('Application not found');
            }
            if ($app['status'] === 'approved') {
                throw new \RuntimeException('Application already approved');
            }
            if (!in_array($app['status'], ['pending', 'under_review'], true)) {
                throw new \RuntimeException('Only a verified application awaiting review can be approved.');
            }

            // Create student record
            $studentIdCode = self::generateStudentCode();

            $studentData = [
                'student_id'              => $studentIdCode,
                'first_name'              => $app['first_name'],
                'middle_name'             => $app['middle_name'],
                'last_name'               => $app['last_name'],
                'gender'                  => $app['gender'],
                'date_of_birth'           => $app['date_of_birth'],
                'phone'                   => $app['phone'],
                'email'                   => $app['email'],
                'address'                 => $app['address'],
                'institution'             => $app['institution'],
                'department'              => $app['department'],
                'course'                  => $app['course'],
                'level'                   => $app['level'],
                'matric_no'               => $app['matric_no'],
                'siwes_start_date'        => $app['siwes_start_date'],
                'siwes_end_date'          => $app['siwes_end_date'],
                'duration_months'         => $app['duration_months'],
                'batch_id'                => $batchId,
                'primary_manager_id'      => $managerId,
                'secondary_instructor_id' => $instructorId,
                'training_status'         => 'active',
                'photo'                   => $app['photo'],
                'emergency_contact'       => $app['emergency_contact'],
                'emergency_phone'         => $app['emergency_phone'],
                'notes'                   => $app['notes'],
            ];

            $studentPk = Database::insert('students', $studentData);
            if (!$studentPk) {
                throw new \RuntimeException('Failed to create student record');
            }

            // Add to batch_students
            if ($batchId) {
                Database::insert('batch_students', [
                    'batch_id' => $batchId,
                    'student_id' => $studentPk,
                ]);
            }

            // Create linked user account
            $initialPassword = \App\Services\AuthService::temporaryPassword();
            $userId = self::createLinkedUser($app, $studentIdCode, $initialPassword);
            if (!$userId) {
                throw new \RuntimeException('Failed to create user account');
            }

            // Link student to user
            Database::update('students', ['user_id' => $userId], 'id = ?', [$studentPk]);

            // Update application status
            Database::update('student_applications', [
                'status' => 'approved',
                'reviewed_by' => $adminId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'admin_notes' => $adminNotes,
            ], 'id = ?', [$appId]);

            $pdo->commit();

            // Send welcome email
            self::sendApprovalEmail($app, $studentIdCode, $userId, $initialPassword);

            return ['success' => true, 'student_id' => $studentPk, 'student_code' => $studentIdCode];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('[StudentApplication::approve] ' . $e->getMessage());
            return ['success' => false, 'error' => $e instanceof \RuntimeException && !$e instanceof \PDOException
                ? $e->getMessage()
                : 'The application could not be approved because of a system error. Please try again.'];
        }
    }

    /**
     * Create linked user account for approved student.
     */
    private static function createLinkedUser(array $app, string $studentCode, string $initialPassword): int
    {
        $existing = User::findByEmail((string) $app['email']);
        if ($existing) {
            if (!User::isFreeStudentLogin((int) $existing['id'])) {
                throw new \RuntimeException('This email already belongs to another account. Reject this application and ask the applicant to apply with a different email.');
            }
            User::reactivate((int) $existing['id'], trim($app['first_name'] . ' ' . $app['last_name']), $initialPassword);
            return (int) $existing['id'];
        }

        // Determine username: prefer matric_no, fall back to name-based
        $matricNo = trim((string) ($app['matric_no'] ?? ''));
        if ($matricNo !== '') {
            $usernameBase = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($matricNo)), '-');
        } else {
            $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $app['first_name'] . '.' . $app['last_name']));
            $usernameBase = substr($base, 0, 24) . '-' . substr($studentCode, -3);
        }
        if ($usernameBase === '') {
            $usernameBase = 'student-' . substr($studentCode, -4);
        }

        // Avoid collisions
        $candidate = $usernameBase;
        $suffix = 1;
        while (Database::fetch('SELECT id FROM users WHERE username = ?', [$candidate])) {
            $candidate = $usernameBase . '-' . ($suffix++);
        }

        $uid = Database::insert('users', [
            'name'                 => trim($app['first_name'] . ' ' . $app['last_name']),
            'username'             => $candidate,
            'email'                => $app['email'] ?? '',
            'password_hash'        => password_hash($initialPassword, PASSWORD_DEFAULT),
            'status'               => 'active',
            'must_change_password' => 1,
        ]);

        $roleId = (int) Database::scalar('SELECT id FROM roles WHERE slug = ?', ['student']);
        if ($roleId) {
            Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId]);
        }

        return $uid;
    }

    /**
     * Send approval email with credentials.
     */
    private static function sendApprovalEmail(array $app, string $studentCode, int $userId, string $initialPassword): void
    {
        if (empty($app['email'])) return;

        $user = Database::fetch('SELECT username FROM users WHERE id = ?', [$userId]);
        $username = $user['username'] ?? $studentCode;
        $appName = (string) \App\Models\Setting::get('app.name', 'S&I IT Partners');

        ob_start();
        $firstName = $app['first_name'];
        $lastName = $app['last_name'];
        require VIEW_PATH . '/emails/application_approved.php';
        $html = ob_get_clean();

        \App\Services\Mailer::send(
            $app['email'],
            'Your ' . $appName . ' Application Approved — Welcome!',
            $html,
            "Student ID: $studentCode\nUsername: $username\nInitial Password: $initialPassword\n\nPlease log in and change your password immediately."
        );
    }

    /**
     * Reject application.
     */
    public static function reject(int $appId, int $adminId, string $reason): bool
    {
        $updated = Database::update(
            self::$table,
            [
                'status' => 'rejected',
                'reviewed_by' => $adminId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'admin_notes' => $reason,
            ],
            'id = ? AND deleted_at IS NULL AND status IN ("pending", "under_review")',
            [$appId]
        );

        if ($updated) {
            // Send rejection email
            self::sendRejectionEmail($appId, $reason);
        }

        return $updated > 0;
    }

    /**
     * Send rejection email.
     */
    private static function sendRejectionEmail(int $appId, string $reason): void
    {
        $app = self::find($appId, true);
        if (!$app || empty($app['email'])) return;

        $appName = (string) \App\Models\Setting::get('app.name', 'S&I IT Partners');

        ob_start();
        $firstName = $app['first_name'];
        $lastName = $app['last_name'];
        require VIEW_PATH . '/emails/application_rejected.php';
        $html = ob_get_clean();

        \App\Services\Mailer::send(
            $app['email'],
            'Your ' . $appName . ' Application Update',
            $html,
            "Application Update\n\nYour application was not approved.\nReason: $reason\n\nContact administration for questions."
        );
    }

    /**
     * Delete rejected applications older than specified days (cleanup job).
     * Returns count of deleted applications.
     */
    public static function cleanupRejected(int $daysOld = 30, bool $dryRun = false): int
    {
        $apps = Database::fetchAll(
            'SELECT id, photo FROM student_applications
             WHERE status = "rejected"
             AND reviewed_at < DATE_SUB(NOW(), INTERVAL ? DAY)
             AND deleted_at IS NULL',
            [$daysOld]
        );

        if ($dryRun) {
            return count($apps);
        }

        $deleted = 0;
        foreach ($apps as $app) {
            \App\Services\UploadService::delete($app['photo']);
            Database::delete(self::$table, 'id = ?', [$app['id']]);
            Database::insert('application_cleanup_log', [
                'application_id' => $app['id'],
                'action' => 'deleted_rejected',
            ]);
            $deleted++;
        }

        return $deleted;
    }

    /**
     * Get status badge class.
     */
    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'pending_verification' => 'bg-amber-100 text-amber-800',
            'pending'              => 'bg-blue-100 text-blue-800',
            'under_review'         => 'bg-violet-100 text-violet-800',
            'approved'             => 'bg-green-100 text-green-800',
            'rejected'             => 'bg-red-100 text-red-800',
            default                => 'bg-slate-100 text-slate-800',
        };
    }
}