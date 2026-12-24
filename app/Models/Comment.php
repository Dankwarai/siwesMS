<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Comment extends BaseModel
{
    protected static string $table = 'comments';

    public static function listForAdmin(int $perPage = 15, array $filters = []): array
    {
        $where = [Student::scopeSql()];
        $params = [];
        if (!empty($filters['category'])) {
            $where[] = 'c.category = :cat';
            $params['cat'] = $filters['category'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(st.first_name LIKE :s1 OR st.last_name LIKE :s2 OR st.student_id LIKE :s3)';
                    $params['s1'] = '%' . $filters['search'] . '%';
        $params['s2'] = '%' . $filters['search'] . '%';
        $params['s3'] = '%' . $filters['search'] . '%';
        }
        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM comments c JOIN students st ON st.id = c.student_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min((int) ($filters['page'] ?? 1), $pages));
        $rows = Database::fetchAll(
            'SELECT c.*, st.first_name, st.last_name, st.id AS student_pk, st.student_id, m.full_name manager_name
             FROM comments c
             JOIN students st ON st.id = c.student_id
             LEFT JOIN managers m ON m.id = c.manager_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) (($page - 1) * $perPage),
            $params
        );
        return ['rows' => $rows, 'count' => $count, 'total' => $count, 'pages' => $pages, 'page' => $page, 'per_page' => $perPage, 'from' => $count ? (($page - 1) * $perPage) + 1 : 0, 'to' => min($count, $page * $perPage)];
    }
}