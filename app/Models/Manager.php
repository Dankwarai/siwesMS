<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Manager extends BaseModel
{
    protected static string $table = 'managers';
    protected static array $searchable = ['full_name', 'email', 'manager_code', 'specialization', 'department'];

    public static function listForAdmin(int $perPage = 15): array
    {
        $sql = 'SELECT m.*, COUNT(st.id) student_count,
                SUM(CASE WHEN st.training_status = "active" THEN 1 ELSE 0 END) active_count,
                SUM(CASE WHEN st.training_status = "completed" THEN 1 ELSE 0 END) completed_count
                FROM managers m
                LEFT JOIN students st ON st.primary_manager_id = m.id AND st.deleted_at IS NULL
                WHERE m.deleted_at IS NULL';

        $search = trim($_GET['search'] ?? '');
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (m.full_name LIKE :s1 OR m.manager_code LIKE :s2 OR m.specialization LIKE :s3 OR m.email LIKE :s4)';
                    $params['s1'] = '%' . $search . '%';
        $params['s2'] = '%' . $search . '%';
        $params['s3'] = '%' . $search . '%';
        $params['s4'] = '%' . $search . '%';
        }
        $sql .= ' GROUP BY m.id ORDER BY m.id DESC LIMIT ' . (int) $perPage;

        return Database::fetchAll($sql, $params);
    }

    public static function activeOptions(): array
    {
        return Database::fetchAll('SELECT id, full_name, specialization, max_students FROM managers WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name');
    }

    public static function assignedStudentCount(int $managerId): int
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM students WHERE primary_manager_id = ? AND deleted_at IS NULL',
            [$managerId]
        );
    }

    public static function specializationOptions(): array
    {
        return ['IT Support', 'Networking', 'Programming', 'Data Analysis', 'Graphics Design', 'CCTV', 'Administration'];
    }

    /**
     * Resolve manager by authenticated user.
     */
    public static function forUser(int $userId): ?array
    {
        return Database::fetch('SELECT * FROM managers WHERE user_id = ? AND deleted_at IS NULL LIMIT 1', [$userId]);
    }
}