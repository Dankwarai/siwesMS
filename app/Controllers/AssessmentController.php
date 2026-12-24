<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Curriculum;
use App\Services\Validator;

class AssessmentController extends Controller
{
    public function index(): void
    {
        $filters = [
            'type'       => $_GET['type'] ?? '',
            'subject_id' => $_GET['subject_id'] ?? '',
            'page'       => (int) ($_GET['page'] ?? 1),
        ];
        $pagination = Assessment::listForAdmin(20, $filters);

        $this->view('assessments/index', [
            'pageTitle'  => 'Assessments',
            'pagination' => $pagination,
            'filters'    => $filters,
            'types'      => Assessment::types(),
            'subjects'   => Curriculum::subjectOptions(),
        ]);
    }

    public function create(): void
    {
        $this->view('assessments/form', [
            'pageTitle' => 'Create Assessment',
            'assessment'=> null,
            'types'     => Assessment::types(),
            'subjects'  => Curriculum::subjectOptions(),
            'students'  => $this->studentOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();
        $data['created_by'] = auth_id();

        try {
            $id = (int) Database::insert('assessments', $data);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save assessment.');
            back('assessments/create');
        }
        $this->audit('assessments.create', 'Assessments', $id, 'Created assessment ' . $data['title']);
        flash('success', 'Assessment created successfully.');
        redirect('assessments/' . $id);
    }

    public function show(array $params): void
    {
        $assessment = Assessment::withResults((int) $params['id']);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }
        $results = Assessment::results((int) $params['id']);
        $this->view('assessments/show', [
            'pageTitle' => $assessment['title'],
            'assessment'=> $assessment,
            'results'   => $results,
        ]);
    }

    public function scoreForm(array $params): void
    {
        $assessment = Assessment::withResults((int) $params['id']);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }
        $this->view('assessments/score', [
            'pageTitle' => 'Score Assessment',
            'assessment'=> $assessment,
            'students'  => $this->studentOptions(),
        ]);
    }

    public function score(array $params): void
    {
        $this->requireCsrf();
        $assessment = Database::fetch('SELECT * FROM assessments WHERE id = ?', [(int) $params['id']]);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }

        $submitted = (array) ($_POST['score'] ?? []);
        $comments = (array) ($_POST['comment'] ?? []);
        $max = (float) $assessment['max_score'];
        $mgrId = has_role('manager') && !is_admin()
            ? (int) (Database::scalar('SELECT id FROM managers WHERE user_id = ?', [auth_id()]) ?: 0)
            : null;

        $count = 0;
        foreach ($submitted as $studentId => $rawScore) {
            $studentId = (int) $studentId;
            if ($rawScore === '') continue;
            if (!$this->studentInScope($studentId)) {
                abort(403, 'You can only score students assigned to you.');
            }
            $score = (float) $rawScore;
            if ($score < 0 || $score > $max) {
                flash('error', "Score for student #$studentId must be between 0 and $max.");
                back('assessments/' . $params['id'] . '/score');
            }
            $percentage = $max > 0 ? round($score / $max * 100, 2) : 0;
            $existing = Database::fetch('SELECT id FROM assessment_results WHERE assessment_id = ? AND student_id = ?', [(int) $params['id'], $studentId]);
            $data = [
                'score'       => $score,
                'percentage'  => $percentage,
                'grade'       => AssessmentResult::gradeFor($percentage),
                'manager_id'  => $mgrId,
                'comment'     => trim((string) ($comments[$studentId] ?? '')),
                'result_date' => date('Y-m-d'),
            ];
            if ($existing) {
                Database::update('assessment_results', $data, 'id = ?', [(int) $existing['id']]);
            } else {
                $data['assessment_id'] = (int) $params['id'];
                $data['student_id'] = $studentId;
                Database::insert('assessment_results', $data);
            }
            // Notify student
            $stu = Database::fetch('SELECT user_id FROM students WHERE id = ?', [$studentId]);
            if ($stu && $stu['user_id']) {
                $this->notify((int) $stu['user_id'], 'assessment', 'Assessment Result',
                    'Your result for ' . $assessment['title'] . ' (' . (int) $percentage . '%) is available.', '/assessments');
            }
            $count++;
        }

        $this->audit('assessments.score', 'Assessments', (int) $params['id'], "Scored $count student(s)");
        flash('success', "Saved scores for $count student(s).");
        redirect('assessments/' . $params['id']);
    }

    public function edit(array $params): void
    {
        $assessment = Assessment::withResults((int) $params['id']);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }
        $this->view('assessments/form', [
            'pageTitle' => 'Edit Assessment',
            'assessment'=> $assessment,
            'types'     => Assessment::types(),
            'subjects'  => Curriculum::subjectOptions(),
            'students'  => $this->studentOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $assessment = Database::fetch('SELECT * FROM assessments WHERE id = ?', [(int) $params['id']]);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }
        $data = $this->validated();
        Database::update('assessments', $data, 'id = ?', [(int) $params['id']]);
        $this->audit('assessments.update', 'Assessments', (int) $params['id'], 'Updated assessment');
        flash('success', 'Assessment updated successfully.');
        redirect('assessments/' . $params['id']);
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $assessment = Database::fetch('SELECT * FROM assessments WHERE id = ?', [(int) $params['id']]);
        if (!$assessment) {
            abort(404, 'Assessment not found.');
        }
        Database::update('assessments', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $params['id']]);
        $this->audit('assessments.delete', 'Assessments', (int) $params['id'], 'Deleted assessment');
        flash('success', 'Assessment deleted successfully.');
        redirect('assessments');
    }

    public function deleteResult(array $params): void
    {
        $this->requireCsrf();
        $result = Database::fetch('SELECT * FROM assessment_results WHERE id = ?', [(int) $params['id']]);
        if (!$result) {
            abort(404, 'Result not found.');
        }
        if (!$this->studentInScope((int) $result['student_id'])) {
            abort(403, 'You can only manage results for students assigned to you.');
        }
        Database::delete('assessment_results', 'id = ?', [(int) $params['id']]);
        $this->audit('assessments.result_delete', 'Assessments', (int) $result['assessment_id'], 'Deleted result');
        flash('success', 'Result deleted.');
        redirect('assessments/' . $result['assessment_id']);
    }

    /* ===================================================================== */

    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->required('title', 'subject_id')
            ->enum('assessment_type', Assessment::types())
            ->numeric('max_score', 1, 1000)
            ->numeric('pass_score', 0, 1000)
            ->date('assessment_date')
            ->date('due_date');

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('assessments/create');
        }

        return [
            'title'           => trim((string) $_POST['title']),
            'assessment_type' => $_POST['assessment_type'] ?? 'assignment',
            'subject_id'      => (int) $_POST['subject_id'],
            'module_id'       => ($_POST['module_id'] ?? '') !== '' ? (int) $_POST['module_id'] : null,
            'max_score'       => (float) ($_POST['max_score'] ?? 100),
            'pass_score'      => (float) ($_POST['pass_score'] ?? 50),
            'assessment_date' => ($_POST['assessment_date'] ?? '') ?: null,
            'due_date'        => ($_POST['due_date'] ?? '') ?: null,
            'description'     => trim((string) ($_POST['description'] ?? '')),
        ];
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