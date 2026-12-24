<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Comment;
use App\Services\Validator;

class CommentController extends Controller
{
    public function index(): void
    {
        $filters = [
            'category' => $_GET['category'] ?? '',
            'search'   => trim((string) ($_GET['search'] ?? '')),
            'page'     => (int) ($_GET['page'] ?? 1),
        ];
        $pagination = Comment::listForAdmin(20, $filters);
        $comments = \App\Database::fetchAll('SELECT DISTINCT category FROM comments ORDER BY category');

        $this->view('comments/index', [
            'pageTitle'  => 'Manager Comments',
            'pagination' => $pagination,
            'filters'    => $filters,
            'categories' => $comments,
        ]);
    }

    public function create(): void
    {
        $this->view('comments/form', [
            'pageTitle' => 'Add Comment',
            'students'  => $this->studentOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $v = Validator::make($_POST)->required('student_id', 'comment');
        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('comments/create');
        }

        if (!$this->studentInScope((int) $_POST['student_id'])) {
            abort(403, 'You can only comment on students assigned to you.');
        }

        $managerId = has_role('manager') && !is_admin()
            ? (int) (Database::scalar('SELECT id FROM managers WHERE user_id = ?', [auth_id()]) ?: 0)
            : (($_POST['manager_id'] ?? '') !== '' ? (int) $_POST['manager_id'] : null);

        $id = (int) Database::insert('comments', [
            'student_id'   => (int) $_POST['student_id'],
            'manager_id'   => $managerId,
            'comment_date' => date('Y-m-d'),
            'comment_type' => in_array($_POST['comment_type'] ?? '', ['daily','weekly','performance','behavior','technical','final'], true) ? $_POST['comment_type'] : 'daily',
            'category'     => in_array($_POST['category'] ?? '', ['general','performance','attendance','technical','behavior','recommendation'], true) ? $_POST['category'] : 'general',
            'comment'      => trim((string) $_POST['comment']),
            'visibility'   => in_array($_POST['visibility'] ?? '', ['private','manager','admin','public'], true) ? $_POST['visibility'] : 'manager',
        ]);

        // Students only see public comments, on their dashboard
        $stu = ($_POST['visibility'] ?? '') === 'public'
            ? Database::fetch('SELECT user_id FROM students WHERE id = ?', [(int) $_POST['student_id']])
            : null;
        if ($stu && $stu['user_id']) {
            $this->notify((int) $stu['user_id'], 'comment', 'New Comment', 'A comment was added to your record.', '/dashboard');
        }
        $this->audit('comments.create', 'Comments', $id, 'Added comment on student #' . (int) $_POST['student_id']);
        flash('success', 'Comment added successfully.');
        redirect('comments');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $comment = Database::fetch('SELECT * FROM comments WHERE id = ?', [(int) $params['id']]);
        if (!$comment) {
            abort(404, 'Comment not found.');
        }
        if (!$this->studentInScope((int) $comment['student_id'])) {
            abort(403, 'You can only delete comments on students assigned to you.');
        }
        Comment::delete((int) $params['id']);
        $this->audit('comments.delete', 'Comments', (int) $params['id'], 'Deleted comment');
        flash('success', 'Comment deleted.');
        redirect('comments');
    }

    private function studentOptions(): array
    {
        if ((has_role('manager') || has_role('instructor')) && !is_admin()) {
            return Database::fetchAll(
                'SELECT st.id, st.student_id, st.first_name, st.last_name FROM students st
                 WHERE st.deleted_at IS NULL
                 AND (st.primary_manager_id = (SELECT id FROM managers WHERE user_id = ?)
                      OR st.secondary_instructor_id IN (SELECT id FROM instructors WHERE user_id = ?))
                 ORDER BY st.first_name LIMIT 500',
                [auth_id(), auth_id()]
            );
        }
        return Database::fetchAll('SELECT id, student_id, first_name, last_name FROM students WHERE deleted_at IS NULL ORDER BY first_name LIMIT 500');
    }
}