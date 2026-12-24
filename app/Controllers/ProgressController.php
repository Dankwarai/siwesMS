<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Curriculum;
use App\Models\Student;
use App\Services\Validator;

class ProgressController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search'     => trim((string) ($_GET['search'] ?? '')),
            'status'     => $_GET['status'] ?? '',
            'subject_id' => $_GET['subject_id'] ?? '',
            'page'       => (int) ($_GET['page'] ?? 1),
        ];

        $where = [Student::scopeSql()];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'p.progress_status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['subject_id'])) {
            $where[] = 'p.subject_id = :subject';
            $params['subject'] = (int) $filters['subject_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(st.first_name LIKE :s1 OR st.last_name LIKE :s2 OR st.student_id LIKE :s3)';
            $params['s1'] = '%' . $filters['search'] . '%';
            $params['s2'] = $params['s1'];
            $params['s3'] = $params['s1'];
        }

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM progress p JOIN students st ON st.id = p.student_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $perPage = 20;
        $pages = max(1, (int) ceil($count / $perPage));
        $filters['page'] = max(1, min($filters['page'], $pages));

        $rows = Database::fetchAll(
            'SELECT p.*, st.first_name, st.last_name, st.id AS student_pk, st.student_id, s.name subject_name
             FROM progress p
             JOIN students st ON st.id = p.student_id
             JOIN subjects s ON s.id = p.subject_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.progress_date DESC, p.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . (int) (($filters['page'] - 1) * $perPage),
            $params
        );

        $this->view('progress/index', [
            'pageTitle' => 'Progress Tracking',
            'rows'      => $rows,
            'filters'   => $filters,
            'pagination' => [
                'rows'     => $rows,
                'total'    => $count,
                'page'     => $filters['page'],
                'pages'    => $pages,
                'per_page' => $perPage,
                'from'     => $count ? (($filters['page'] - 1) * $perPage) + 1 : 0,
                'to'       => min($count, $filters['page'] * $perPage),
            ],
            'subjects'  => Curriculum::subjectOptions(),
        ]);
    }

    public function recordForm(): void
    {
        $this->view('progress/form', [
            'pageTitle' => 'Record Progress',
            'row'       => null,
            'students'  => $this->studentOptions(),
            'subjects'  => Curriculum::subjectOptions(),
        ]);
    }

    public function record(): void
    {
        $this->requireCsrf();
        $data = $this->validated();

        if (!$this->studentInScope((int) $data['student_id'])) {
            abort(403, 'You can only record progress for students assigned to you.');
        }

        $data['manager_id'] = has_role('manager') && !is_admin()
            ? (int) (Database::scalar('SELECT id FROM managers WHERE user_id = ?', [auth_id()]) ?: 0)
            : (($_POST['manager_id'] ?? '') !== '' ? (int) $_POST['manager_id'] : null);

        $existing = Database::fetch('SELECT id FROM progress WHERE student_id = ? AND topic_id = ?', [$data['student_id'], $data['topic_id']]);
        try {
            if ($existing) {
                Database::update('progress', $data, 'id = ?', [(int) $existing['id']]);
                $id = (int) $existing['id'];
            } else {
                $id = (int) Database::insert('progress', $data);
            }
            Database::insert('progress_logs', [
                'progress_id' => $id,
                'user_id'     => auth_id(),
                'action'      => $existing ? 'updated' : 'created',
                'details'     => 'Progress ' . ($existing ? 'updated' : 'created') ,
            ]);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save progress. Check the values and try again.');
            back('progress/record');
        }

        $this->audit('progress.record', 'Progress', $id, 'Recorded progress for student #' . (int) $data['student_id']);
        flash('success', 'Progress recorded successfully.');
        redirect('progress');
    }

    public function edit(array $params): void
    {
        $row = Database::fetch('SELECT * FROM progress WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            abort(404, 'Progress record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only edit progress for students assigned to you.');
        }
        $this->view('progress/form', [
            'pageTitle' => 'Edit Progress',
            'row'       => $row,
            'students'  => $this->studentOptions(),
            'subjects'  => Curriculum::subjectOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $row = Database::fetch('SELECT * FROM progress WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            abort(404, 'Progress record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only edit progress for students assigned to you.');
        }
        $data = $this->validated();
        if (!$this->studentInScope((int) $data['student_id'])) {
            abort(403, 'You can only record progress for students assigned to you.');
        }
        try {
            Database::update('progress', $data, 'id = ?', [(int) $params['id']]);
        } catch (\PDOException $e) {
            flash('error', 'Unable to update progress. This student may already have a record for that topic.');
            back('progress/' . $params['id'] . '/edit');
        }
        Database::insert('progress_logs', [
            'progress_id' => (int) $params['id'],
            'user_id'     => auth_id(),
            'action'      => 'updated',
            'details'     => 'Progress updated',
        ]);
        $this->audit('progress.update', 'Progress', (int) $params['id'], 'Updated progress record');
        flash('success', 'Progress updated successfully.');
        redirect('progress');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $row = Database::fetch('SELECT * FROM progress WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            abort(404, 'Progress record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only delete progress for students assigned to you.');
        }
        Database::delete('progress_logs', 'progress_id = ?', [(int) $params['id']]);
        Database::delete('progress', 'id = ?', [(int) $params['id']]);
        $this->audit('progress.delete', 'Progress', (int) $params['id'], 'Deleted progress record');
        flash('success', 'Progress record deleted.');
        redirect('progress');
    }

    /* ===================================================================== */

    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->required('student_id', 'subject_id', 'topic_id')
            ->enum('progress_status', ['not_started', 'in_progress', 'completed', 'needs_improvement'])
            ->numeric('score', 0, 100)
            ->date('progress_date');

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('progress/record');
        }

        return [
            'student_id'      => (int) $_POST['student_id'],
            'week'            => ($_POST['week'] ?? '') !== '' ? (int) $_POST['week'] : null,
            'subject_id'      => (int) $_POST['subject_id'],
            'module_id'       => ($_POST['module_id'] ?? '') !== '' ? (int) $_POST['module_id'] : null,
            'topic_id'        => (int) $_POST['topic_id'],
            'progress_status' => $_POST['progress_status'] ?? 'in_progress',
            'score'           => ($_POST['score'] ?? '') !== '' ? (int) $_POST['score'] : null,
            'manager_comment' => trim((string) ($_POST['manager_comment'] ?? '')),
            'progress_date'   => ($_POST['progress_date'] ?? '') ?: date('Y-m-d'),
        ];
    }

    private function studentOptions(): array
    {
        if ($this->isManagerOnly()) {
            return Database::fetchAll(
                'SELECT st.id, st.student_id, st.first_name, st.last_name FROM students st
                 WHERE st.deleted_at IS NULL
                 AND (st.primary_manager_id = (SELECT id FROM managers WHERE user_id = ?)
                      OR st.secondary_instructor_id IN (SELECT id FROM instructors WHERE user_id = ?))
                 ORDER BY st.first_name LIMIT 500',
                [auth_id(), auth_id()]
            );
        }
        return Database::fetchAll(
            'SELECT id, student_id, first_name, last_name FROM students WHERE deleted_at IS NULL ORDER BY first_name LIMIT 500'
        );
    }

    private function isManagerOnly(): bool
    {
        return (has_role('manager') || has_role('instructor')) && !is_admin();
    }
}