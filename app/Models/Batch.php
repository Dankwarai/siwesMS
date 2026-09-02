<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Batch extends BaseModel
{
    protected static string $table = 'batches';
    protected static array $searchable = ['name', 'description'];

    public static function activeOptions(): array
    {
        return Database::fetchAll('SELECT * FROM batches WHERE status = "active" AND deleted_at IS NULL ORDER BY name');
    }

    public static function listForAdmin(int $perPage = 15): array
    {
        $sql = 'SELECT b.*, COUNT(st.id) student_count
                FROM batches b
                LEFT JOIN batch_students bs ON bs.batch_id = b.id
                LEFT JOIN students st ON st.id = bs.student_id AND st.deleted_at IS NULL
                WHERE b.deleted_at IS NULL';
        $search = trim($_GET['search'] ?? '');
        $params = [];
        if ($search !== '') {
            $sql .= ' AND b.name LIKE :s';
            $params['s'] = '%' . $search . '%';
        }
        $sql .= ' GROUP BY b.id ORDER BY b.id DESC LIMIT ' . (int) $perPage;
        return Database::fetchAll($sql, $params);
    }

    public static function dayOptions(): array
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    }
}