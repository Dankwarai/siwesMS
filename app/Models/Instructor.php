<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Instructor extends BaseModel
{
    protected static string $table = 'instructors';
    protected static array $searchable = ['full_name', 'email', 'instructor_code', 'specialization'];

    public static function listForAdmin(int $perPage = 15): array
    {
        $sql = 'SELECT i.*, COUNT(st.id) student_count
                FROM instructors i
                LEFT JOIN students st ON st.secondary_instructor_id = i.id AND st.deleted_at IS NULL
                WHERE i.deleted_at IS NULL';
        $search = trim($_GET['search'] ?? '');
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (i.full_name LIKE :s1 OR i.instructor_code LIKE :s2 OR i.specialization LIKE :s3 OR i.email LIKE :s4)';
                    $params['s1'] = '%' . $search . '%';
        $params['s2'] = '%' . $search . '%';
        $params['s3'] = '%' . $search . '%';
        $params['s4'] = '%' . $search . '%';
        }
        $sql .= ' GROUP BY i.id ORDER BY i.id DESC LIMIT ' . (int) $perPage;
        return Database::fetchAll($sql, $params);
    }

    public static function specializationOptions(): array
    {
        return ['IT Support', 'Networking', 'Programming', 'Data Analysis', 'Graphics Design', 'CCTV', 'Administration'];
    }
}