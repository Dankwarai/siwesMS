<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Curriculum;
use App\Services\Validator;

class CurriculumController extends Controller
{
    public function index(): void
    {
        $this->view('curriculum/index', [
            'pageTitle' => 'Curriculum Overview',
            'subjects'  => Curriculum::subjects(true),
            'settings'  => [
                'max_weeks' => (int) ($this->setting('training.weeks_count', 12) ?: 12),
                'passing'   => (int) ($this->setting('assessment.passing_score', 50) ?: 50),
            ],
        ]);
    }

    public function subjects(): void
    {
        $this->view('curriculum/subjects', [
            'pageTitle' => 'Subjects',
            'subjects'  => Curriculum::subjects(true),
        ]);
    }

    public function createSubject(): void
    {
        $this->view('curriculum/subject_form', [
            'pageTitle' => 'Add Subject',
            'subject'   => null,
            'hasDivisionDefault' => (bool) ($this->setting('curriculum.default_has_divisions', false) ?: false),
        ]);
    }

    public function storeSubject(): void
    {
        $this->requireCsrf();
        $data = $this->validatedSubject();
        $next = (int) (Database::scalar('SELECT COALESCE(MAX(sort_order),0) FROM subjects') + 1);
        $data['sort_order'] = $next;

        try {
            $id = (int) Database::insert('subjects', $data);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save subject. Check for a duplicate code or name.');
            back('curriculum/subjects/create');
        }

        $this->audit('curriculum.subject_create', 'Curriculum', $id, 'Created subject ' . $data['name']);
        flash('success', 'Subject created successfully.');
        redirect('curriculum/' . $id);
    }

    public function show(array $params): void
    {
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }
        $divisions = Curriculum::divisions((int) $params['id']);
        $modules = [];
        foreach ($divisions as $d) {
            $modules[$d['id']] = [
                'division'  => $d,
                'modules'   => Curriculum::modules((int) $params['id'], (int) $d['id']),
            ];
        }
        if (!$divisions) {
            $modules[0] = ['division' => null, 'modules' => Curriculum::modules((int) $params['id'])];
        }

        $this->view('curriculum/show', [
            'pageTitle' => $subject['name'],
            'subject'   => $subject,
            'divisions' => $divisions,
            'grouped'   => $modules,
        ]);
    }

    public function editSubject(array $params): void
    {
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }
        $this->view('curriculum/subject_form', [
            'pageTitle' => 'Edit Subject',
            'subject'   => $subject,
            'hasDivisionDefault' => true,
        ]);
    }

    public function updateSubject(array $params): void
    {
        $this->requireCsrf();
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }
        $data = $this->validatedSubject();
        Curriculum::update((int) $params['id'], $data);
        $this->audit('curriculum.subject_update', 'Curriculum', (int) $params['id'], 'Updated subject');
        flash('success', 'Subject updated successfully.');
        redirect('curriculum/' . $params['id']);
    }

    public function destroySubject(array $params): void
    {
        $this->requireCsrf();
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }
        Curriculum::softDelete((int) $params['id']);
        Database::update('modules', ['deleted_at' => date('Y-m-d H:i:s')], 'subject_id = ?', [(int) $params['id']]);
        $this->audit('curriculum.subject_delete', 'Curriculum', (int) $params['id'], 'Deleted subject');
        flash('success', 'Subject deleted successfully.');
        redirect('curriculum/subjects');
    }

    /* =====================================================================
     * MODULES
     * ===================================================================== */

    public function createModule(array $params): void
    {
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }
        $this->view('curriculum/module_form', [
            'pageTitle' => 'Add Module',
            'subject'   => $subject,
            'module'    => null,
            'divisions' => Curriculum::divisions((int) $params['id']),
        ]);
    }

    public function storeModule(array $params): void
    {
        $this->requireCsrf();
        $subject = Curriculum::subjectDetail((int) $params['id']);
        if (!$subject) {
            abort(404, 'Subject not found.');
        }

        $v = Validator::make($_POST)->required('name');
        if ($v->fails()) {
            flash('error', array_values($v->errors())[0]);
            back('curriculum/' . $params['id'] . '/modules/create');
        }

        $next = (int) (Database::scalar('SELECT COALESCE(MAX(sort_order),0) FROM modules WHERE subject_id = ?', [(int) $params['id']]) + 1);
        $id = (int) Database::insert('modules', [
            'subject_id'  => (int) $params['id'],
            'division_id' => ($_POST['division_id'] ?? '') !== '' ? (int) $_POST['division_id'] : null,
            'name'        => trim((string) $_POST['name']),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'sort_order'  => $next,
        ]);
        $this->audit('curriculum.module_create', 'Curriculum', $id, 'Created module');
        flash('success', 'Module created successfully.');
        redirect('curriculum/' . $params['id']);
    }

    public function destroyModule(array $params): void
    {
        $this->requireCsrf();
        $module = Database::fetch('SELECT * FROM modules WHERE id = ?', [(int) $params['id']]);
        if (!$module) {
            abort(404, 'Module not found.');
        }
        Database::update('modules', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $params['id']]);
        Database::update('topics', ['deleted_at' => date('Y-m-d H:i:s')], 'module_id = ?', [(int) $params['id']]);
        $this->audit('curriculum.module_delete', 'Curriculum', (int) $params['id'], 'Deleted module');
        flash('success', 'Module deleted successfully.');
        redirect('curriculum/' . $module['subject_id']);
    }

    /* =====================================================================
     * TOPICS
     * ===================================================================== */

    public function createTopic(array $params): void
    {
        $module = Database::fetch('SELECT * FROM modules WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$module) {
            abort(404, 'Module not found.');
        }
        $this->view('curriculum/topic_form', [
            'pageTitle' => 'Add Topic',
            'module'    => $module,
            'topic'     => null,
        ]);
    }

    public function storeTopic(array $params): void
    {
        $this->requireCsrf();
        $module = Database::fetch('SELECT * FROM modules WHERE id = ?', [(int) $params['id']]);
        if (!$module) {
            abort(404, 'Module not found.');
        }

        $v = Validator::make($_POST)->required('name');
        if ($v->fails()) {
            flash('error', array_values($v->errors())[0]);
            back('modules/' . $params['id'] . '/topics/create');
        }

        $next = (int) (Database::scalar('SELECT COALESCE(MAX(sort_order),0) FROM topics WHERE module_id = ?', [(int) $params['id']]) + 1);
        $id = (int) Database::insert('topics', [
            'module_id'   => (int) $params['id'],
            'name'        => trim((string) $_POST['name']),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'est_minutes' => (int) ($_POST['est_minutes'] ?? 60),
            'sort_order'  => $next,
        ]);
        $this->audit('curriculum.topic_create', 'Curriculum', $id, 'Created topic');
        flash('success', 'Topic created successfully.');
        redirect('curriculum/' . $module['subject_id']);
    }

    public function destroyTopic(array $params): void
    {
        $this->requireCsrf();
        $topic = Database::fetch('SELECT * FROM topics WHERE id = ?', [(int) $params['id']]);
        if (!$topic) {
            abort(404, 'Topic not found.');
        }
        Database::update('topics', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $params['id']]);
        $this->audit('curriculum.topic_delete', 'Curriculum', (int) $params['id'], 'Deleted topic');
        flash('success', 'Topic deleted successfully.');
        redirect('curriculum/' . $topic['subject_id']);
    }

    public function reorder(): void
    {
        $this->requireCsrf();
        $rows = (array) ($_POST['rows'] ?? []);
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $order = (int) ($row['order'] ?? 0);
            $type = (string) ($row['type'] ?? '');
            if (!$id) continue;
            if ($type === 'module') {
                Database::update('modules', ['sort_order' => $order], 'id = ?', [$id]);
            } elseif ($type === 'topic') {
                Database::update('topics', ['sort_order' => $order], 'id = ?', [$id]);
            }
        }
        $this->audit('curriculum.reorder', 'Curriculum', null, 'Reordered curriculum items');
        $this->json(['ok' => true]);
    }

    /* ===================================================================== */

    private function validatedSubject(): array
    {
        $v = Validator::make($_POST)->required('name');
        if ($v->fails()) {
            flash('error', array_values($v->errors())[0]);
            back('curriculum/subjects/create');
        }
        return [
            'code'            => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'name'            => trim((string) $_POST['name']),
            'description'     => trim((string) ($_POST['description'] ?? '')),
            'has_divisions'   => !empty($_POST['has_divisions']) ? 1 : 0,
            'is_active'       => !empty($_POST['is_active']) ? 1 : 0,
        ];
    }
}