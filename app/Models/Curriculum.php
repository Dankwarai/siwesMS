<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Curriculum extends BaseModel
{
    protected static string $table = 'subjects';

    public static function subjects(bool $withCounts = false): array
    {
        $sql = 'SELECT s.*,
                (SELECT COUNT(*) FROM modules m WHERE m.subject_id = s.id AND m.deleted_at IS NULL) module_count,
                (SELECT COUNT(*) FROM topics t JOIN modules m2 ON m2.id = t.module_id WHERE m2.subject_id = s.id AND t.deleted_at IS NULL) topic_count
                FROM subjects s WHERE s.deleted_at IS NULL ORDER BY s.sort_order, s.id';
        return Database::fetchAll($sql);
    }

    public static function subjectDetail(int $id): ?array
    {
        return Database::fetch('SELECT * FROM subjects WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    public static function divisions(int $subjectId): array
    {
        return Database::fetchAll('SELECT * FROM subject_divisions WHERE subject_id = ? ORDER BY sort_order', [$subjectId]);
    }

    public static function modules(int $subjectId, ?int $divisionId = null): array
    {
        $params = [$subjectId];
        $sql = 'SELECT * FROM modules WHERE subject_id = ? AND deleted_at IS NULL';
        if ($divisionId !== null) {
            $sql .= ' AND division_id = ' . (int) $divisionId;
        }
        $sql .= ' ORDER BY sort_order, id';
        return Database::fetchAll($sql, $params);
    }

    public static function topics(int $moduleId): array
    {
        return Database::fetchAll('SELECT * FROM topics WHERE module_id = ? AND deleted_at IS NULL ORDER BY sort_order, id', [$moduleId]);
    }

    public static function topicCount(): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL');
    }

    public static function subjectOptions(): array
    {
        return Database::fetchAll('SELECT id, code, name FROM subjects WHERE deleted_at IS NULL AND is_active = 1 ORDER BY sort_order');
    }

    public static function moduleOptions(int $subjectId): array
    {
        return Database::fetchAll('SELECT id, name, division_id FROM modules WHERE subject_id = ? AND deleted_at IS NULL ORDER BY sort_order', [$subjectId]);
    }

    public static function topicOptions(int $moduleId): array
    {
        return Database::fetchAll('SELECT id, name FROM topics WHERE module_id = ? AND deleted_at IS NULL ORDER BY sort_order', [$moduleId]);
    }
}