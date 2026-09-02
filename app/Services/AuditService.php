<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;

/**
 * Audit logging service - write-only log of privileged actions.
 */
class AuditService
{
    public static function log(
        string $action,
        string $module,
        ?int $recordId = null,
        ?string $description = null,
        ?int $userId = null
    ): void {
        $userId = $userId ?? (isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null);
        $username = $_SESSION['user']['username'] ?? ($userId ? "user#$userId" : 'system');

        Database::insert('audit_logs', [
            'user_id'     => $userId,
            'username'    => $username,
            'action'      => $action,
            'module'      => $module,
            'record_id'   => $recordId,
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'description' => $description,
        ]);
    }

    public static function latest(int $limit = 10): array
    {
        return Database::fetchAll('SELECT * FROM audit_logs ORDER BY id DESC LIMIT ' . (int) $limit);
    }

    public static function paginate(int $perPage = 20, int $page = 1, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['module'])) {
            $where[] = 'module = :module';
            $params['module'] = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'action LIKE :action';
            $params['action'] = '%' . $filters['action'] . '%';
        }

        $total = (int) Database::scalar('SELECT COUNT(*) FROM audit_logs WHERE ' . implode(' AND ', $where), $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT * FROM audit_logs WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return [
            'rows'    => $rows,
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'per_page'=> $perPage,
            'from'    => $total ? $offset + 1 : 0,
            'to'      => min($total, $offset + $perPage),
        ];
    }
}