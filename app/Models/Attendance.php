<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Attendance extends BaseModel
{
    protected static string $table = 'attendance';

    public static function record(array $data): array
    {
        // Prevent duplicates (student + date)
        $existing = Database::fetch(
            'SELECT * FROM attendance WHERE student_id = ? AND attendance_date = ?',
            [(int) $data['student_id'], $data['attendance_date']]
        );
        if ($existing) {
            return ['duplicate' => true, 'id' => (int) $existing['id']];
        }
        $id = Database::insert('attendance', $data);
        return ['duplicate' => false, 'id' => $id];
    }

    public static function listForAdmin(int $perPage = 15, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'a.attendance_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'a.attendance_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        if (!empty($filters['batch_id'])) {
            $where[] = 'a.batch_id = :batch';
            $params['batch'] = $filters['batch_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(st.first_name LIKE :s1 OR st.last_name LIKE :s2 OR st.student_id LIKE :s3)';
                    $params['s1'] = '%' . $filters['search'] . '%';
        $params['s2'] = '%' . $filters['search'] . '%';
        $params['s3'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['manager_id'])) {
            $where[] = 'a.manager_id = :mgr';
            $params['mgr'] = $filters['manager_id'];
        }

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM attendance a JOIN students st ON st.id = a.student_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min((int) ($filters['page'] ?? 1), $pages));

        $rows = Database::fetchAll(
            'SELECT a.*, st.first_name, st.last_name, st.id AS student_pk, st.student_id, b.name batch_name, m.full_name manager_name
             FROM attendance a
             JOIN students st ON st.id = a.student_id
             LEFT JOIN batches b ON b.id = a.batch_id
             LEFT JOIN managers m ON m.id = a.manager_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.attendance_date DESC, a.id DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) (($page - 1) * $perPage),
            $params
        );

        return ['rows' => $rows, 'count' => $count, 'total' => $count, 'pages' => $pages, 'page' => $page, 'per_page' => $perPage, 'from' => $count ? (($page - 1) * $perPage) + 1 : 0, 'to' => min($count, $page * $perPage)];
    }

    public static function dailySummary(?string $date = null): array
    {
        $date = $date ?? date('Y-m-d');
        $rows = Database::fetchAll(
            'SELECT status, COUNT(*) c FROM attendance WHERE attendance_date = ? GROUP BY status',
            [$date]
        );
        $out = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }
}