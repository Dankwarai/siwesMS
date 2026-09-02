<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Base model providing common ORM-ish helpers.
 */
abstract class BaseModel
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static array $searchable = [];

    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM `' . static::$table . '`');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT * FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ?',
            [$id]
        );
    }

    public static function findActive(int $id): ?array
    {
        $row = static::find($id);
        if ($row === null || isset($row['deleted_at']) && $row['deleted_at'] !== null) {
            return null;
        }
        return $row;
    }

    public static function select(string $sql, array $params = []): array
    {
        return Database::fetchAll($sql, $params);
    }

    public static function first(string $sql, array $params = []): ?array
    {
        return Database::fetch($sql, $params);
    }

    public static function create(array $data): int
    {
        return Database::insert(static::$table, $data);
    }

    public static function update(int $id, array $data): int
    {
        return Database::update(static::$table, $data, '`' . static::$primaryKey . '` = ?', [$id]);
    }

    public static function delete(int $id): int
    {
        return Database::delete(static::$table, '`' . static::$primaryKey . '` = ?', [$id]);
    }

    public static function softDelete(int $id): int
    {
        return Database::update(
            static::$table,
            ['deleted_at' => date('Y-m-d H:i:s')],
            '`' . static::$primaryKey . '` = ?',
            [$id]
        );
    }

    public static function count(): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM `' . static::$table . '`');
    }

    /**
     * Simple paginated listing with optional search.
     */
    public static function paginate(array $filters = [], int $perPage = 15, int $page = 1): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search']) && static::$searchable) {
            $terms = [];
            foreach (static::$searchable as $i => $field) {
                $key = 'search' . ($i + 1);
                $terms[] = "`$field` LIKE :$key";
                $params[$key] = '%' . $filters['search'] . '%';
            }
            $where[] = '(' . implode(' OR ', $terms) . ')';
        }

        $order = !empty($filters['order_col']) ? '`' . $filters['order_col'] . '`' : '`id`';
        $dir = (($filters['order_dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . static::$table . '` WHERE ' . implode(' AND ', $where),
            $params
        );

        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT * FROM `' . static::$table . '` WHERE ' . implode(' AND ', $where)
            . " ORDER BY $order $dir LIMIT $perPage OFFSET $offset",
            $params
        );

        return [
            'rows'       => $rows,
            'total'      => $count,
            'page'       => $page,
            'pages'      => $pages,
            'per_page'   => $perPage,
            'from'       => $count ? $offset + 1 : 0,
            'to'         => min($count, $offset + $perPage),
        ];
    }
}