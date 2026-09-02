<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Assessment extends BaseModel
{
    protected static string $table = 'assessments';

    public static function types(): array
    {
        return ['quiz', 'practical', 'assignment', 'project', 'mid_term', 'final_assessment'];
    }

    public static function listForAdmin(int $perPage = 15, array $filters = []): array
    {
        $where = ['a.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['type'])) {
            $where[] = 'a.assessment_type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'a.subject_id = :subject';
            $params['subject'] = $filters['subject_id'];
        }
        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM assessments a WHERE ' . implode(' AND ', $where),
            $params
        );
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min((int) ($filters['page'] ?? 1), $pages));

        $rows = Database::fetchAll(
            'SELECT a.*, s.name subject_name,
                    (SELECT COUNT(*) FROM assessment_results r WHERE r.assessment_id = a.id) result_count
             FROM assessments a JOIN subjects s ON s.id = a.subject_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) (($page - 1) * $perPage),
            $params
        );
        return ['rows' => $rows, 'count' => $count, 'total' => $count, 'pages' => $pages, 'page' => $page, 'per_page' => $perPage, 'from' => $count ? (($page - 1) * $perPage) + 1 : 0, 'to' => min($count, $page * $perPage)];
    }

    public static function withResults(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, s.name subject_name FROM assessments a JOIN subjects s ON s.id = a.subject_id WHERE a.id = ?',
            [$id]
        );
    }

    public static function results(int $assessmentId): array
    {
        return Database::fetchAll(
            'SELECT ar.*, st.first_name, st.last_name, st.id AS student_pk, st.student_id FROM assessment_results ar
             JOIN students st ON st.id = ar.student_id
             WHERE ar.assessment_id = ? ORDER BY ar.score DESC',
            [$assessmentId]
        );
    }
}

class AssessmentResult extends BaseModel
{
    protected static string $table = 'assessment_results';

    /**
     * Compute percentage and grade from score + settings boundaries.
     */
    public static function gradeFor(float $percentage): string
    {
        $a = (float) (Setting::get('assessment.grade_a_min', 80) ?: 80);
        $b = (float) (Setting::get('assessment.grade_b_min', 70) ?: 70);
        $c = (float) (Setting::get('assessment.grade_c_min', 60) ?: 60);
        $d = (float) (Setting::get('assessment.grade_d_min', 50) ?: 50);
        if ($percentage >= $a) return 'A';
        if ($percentage >= $b) return 'B';
        if ($percentage >= $c) return 'C';
        if ($percentage >= $d) return 'D';
        return 'F';
    }
}