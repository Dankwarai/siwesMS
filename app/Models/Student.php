<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Student extends BaseModel
{
    protected static string $table = 'students';
    protected static array $searchable = ['student_id', 'first_name', 'last_name', 'matric_no', 'institution', 'course'];

    public const STATUSES = ['pending', 'active', 'completed', 'suspended', 'withdrawn'];

    public static function fullName(array $s): string
    {
        $name = trim(($s['first_name'] ?? '') . ' ' . ($s['middle_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
        return $name !== '' ? $name : ($s['full_name'] ?? '—');
    }

    /**
     * SQL condition limiting students to those assigned to the signed-in manager or
     * instructor. Admins are not limited. Contains only integers, so it needs no parameters.
     */
    public static function scopeSql(string $alias = 'st'): string
    {
        if (is_admin() || !(has_role('manager') || has_role('instructor'))) {
            return '1=1';
        }
        $user = (int) auth_id();
        return "($alias.primary_manager_id IN (SELECT id FROM managers WHERE user_id = $user)"
            . " OR $alias.secondary_instructor_id IN (SELECT id FROM instructors WHERE user_id = $user))";
    }

    /**
     * Detailed listing for admin with joined batch + manager.
     */
    public static function listForAdmin(int $perPage = 15, array $filters = []): array
    {
        $where = ['st.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(st.student_id LIKE :s1 OR st.first_name LIKE :s2 OR st.last_name LIKE :s3 OR st.matric_no LIKE :s4 OR st.institution LIKE :s5 OR st.course LIKE :s6)';
                    $params['s1'] = '%' . $filters['search'] . '%';
        $params['s2'] = '%' . $filters['search'] . '%';
        $params['s3'] = '%' . $filters['search'] . '%';
        $params['s4'] = '%' . $filters['search'] . '%';
        $params['s5'] = '%' . $filters['search'] . '%';
        $params['s6'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'st.training_status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['batch_id'])) {
            $where[] = 'st.batch_id = :batch';
            $params['batch'] = $filters['batch_id'];
        }
        if (!empty($filters['manager_id'])) {
            $where[] = 'st.primary_manager_id = :mgr';
            $params['mgr'] = $filters['manager_id'];
        }
        if (!empty($filters['instructor_id'])) {
            $where[] = 'st.secondary_instructor_id = :instr';
            $params['instr'] = $filters['instructor_id'];
        }

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM students st WHERE ' . implode(' AND ', $where),
            $params
        );
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min((int) ($filters['page'] ?? 1), $pages));
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT st.*, b.name batch_name, m.full_name manager_name,
                    COALESCE(SUM(a.total_hours),0) total_hours,
                    (SELECT COUNT(*) FROM attendance a2 WHERE a2.student_id = st.id) attendance_days,
                    (SELECT COUNT(*) FROM attendance a3 WHERE a3.student_id = st.id AND a3.status IN ("present","late")) attendance_present
             FROM students st
             LEFT JOIN batches b ON b.id = st.batch_id
             LEFT JOIN managers m ON m.id = st.primary_manager_id
             LEFT JOIN attendance a ON a.student_id = st.id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY st.id
             ORDER BY st.id DESC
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
     * Students visible to an authenticated manager (assigned to them).
     */
    public static function listForManager(int $managerId, int $perPage = 15, array $filters = []): array
    {
        $filters = array_replace($filters, ['manager_id' => $managerId]);
        return self::listForAdmin($perPage, $filters);
    }

    /**
     * Students visible to an authenticated instructor (assigned to them).
     */
    public static function listForInstructor(int $instructorId, int $perPage = 15, array $filters = []): array
    {
        $filters = array_replace($filters, ['instructor_id' => $instructorId]);
        return self::listForAdmin($perPage, $filters);
    }

    public static function detail(int $id): ?array
    {
        return Database::fetch(
            'SELECT st.*, b.name batch_name, m.full_name manager_name, m.id manager_pk, m.manager_code,
                    i.full_name instructor_name
             FROM students st
             LEFT JOIN batches b ON b.id = st.batch_id
             LEFT JOIN managers m ON m.id = st.primary_manager_id
             LEFT JOIN instructors i ON i.id = st.secondary_instructor_id
             WHERE st.id = ? AND st.deleted_at IS NULL',
            [$id]
        );
    }

    /**
     * Calculate training duration metrics in days.
     */
    public static function durationMetrics(array $s): array
    {
        $start = strtotime($s['siwes_start_date'] ?? '');
        $end = strtotime($s['siwes_end_date'] ?? '');
        $total = $remaining = $elapsed = 0;
        if ($start && $end && $end >= $start) {
            $total = (int) ceil(($end - $start) / 86400);
            $elapsed = max(0, (int) ceil((time() - $start) / 86400));
            $remaining = max(0, $total - $elapsed);
        }
        $pct = $total > 0 ? min(100, (int) round($elapsed / $total * 100)) : 0;
        return ['total_days' => $total, 'elapsed_days' => $elapsed, 'remaining_days' => $remaining, 'completion_pct' => $pct];
    }

    public static function attendanceSummary(int $studentId): array
    {
        $rows = Database::fetchAll(
            'SELECT status, COUNT(*) c FROM attendance WHERE student_id = ? GROUP BY status',
            [$studentId]
        );
        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0, 'percentage' => 0];
        foreach ($rows as $r) {
            $summary[$r['status']] = (int) $r['c'];
        }
        $summary['total'] = array_sum([$summary['present'], $summary['absent'], $summary['late'], $summary['excused']]);
        $attended = $summary['present'] + $summary['late'];
        $summary['percentage'] = $summary['total'] > 0 ? round($attended / $summary['total'] * 100) : 0;
        return $summary;
    }

    public static function progressSummary(int $studentId): array
    {
        $total = (int) Database::scalar('SELECT COUNT(*) FROM topics');
        $done = (int) Database::scalar(
            "SELECT COUNT(*) FROM progress WHERE student_id = ? AND progress_status = 'completed'",
            [$studentId]
        );
        $inProgress = (int) Database::scalar(
            "SELECT COUNT(*) FROM progress WHERE student_id = ? AND progress_status = 'in_progress'",
            [$studentId]
        );
        $pct = $total > 0 ? round($done / $total * 100) : 0;
        return ['total_topics' => $total, 'completed' => $done, 'in_progress' => $inProgress, 'percentage' => $pct];
    }

    public static function assessmentSummary(int $studentId): array
    {
        $avg = Database::scalar('SELECT AVG(percentage) FROM assessment_results WHERE student_id = ?', [$studentId]);
        $count = (int) Database::scalar('SELECT COUNT(*) FROM assessment_results WHERE student_id = ?', [$studentId]);
        return ['average' => round((float) $avg), 'count' => $count];
    }

    public static function relatedUser(int $studentId): ?array
    {
        return Database::fetch('SELECT u.* FROM users u JOIN students s ON s.user_id = u.id WHERE s.id = ?', [$studentId]);
    }
}