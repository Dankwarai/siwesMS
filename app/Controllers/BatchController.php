<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Batch;
use App\Models\Setting;
use App\Models\Student;
use App\Services\Validator;

class BatchController extends Controller
{
    public function index(): void
    {
        $this->view('batches/index', [
            'pageTitle' => 'Batches',
            'batches'   => Batch::listForAdmin(100),
        ]);
    }

    public function create(): void
    {
        $this->view('batches/form', [
            'pageTitle' => 'Create Batch',
            'batch'     => null,
            'dayOptions' => Batch::dayOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();
        $id = Batch::create($data);
        $this->audit('batches.create', 'Batches', $id, 'Created batch ' . $data['name']);
        flash('success', 'Training batch created successfully.');
        redirect('batches/' . $id);
    }

    public function show(array $params): void
    {
        $batch = Database::fetch('SELECT * FROM batches WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$batch) {
            abort(404, 'Batch not found.');
        }
        $students = Database::fetchAll(
            'SELECT st.*, m.full_name manager_name FROM students st
             LEFT JOIN managers m ON m.id = st.primary_manager_id
             WHERE st.batch_id = ? AND st.deleted_at IS NULL AND ' . \App\Models\Student::scopeSql(),
            [(int) $params['id']]
        );
        $timetable = Database::fetchAll(
            'SELECT tt.*, s.name subject FROM timetables tt
             JOIN subjects s ON s.id = tt.subject_id
             WHERE tt.batch_id = ? ORDER BY tt.week, FIELD(tt.day,"Monday","Tuesday","Wednesday","Thursday","Friday"), tt.start_time',
            [(int) $params['id']]
        );

        $this->view('batches/show', [
            'pageTitle' => $batch['name'],
            'batch'     => $batch,
            'students'  => $students,
            'timetable' => $timetable,
        ]);
    }

    public function edit(array $params): void
    {
        $batch = Database::fetch('SELECT * FROM batches WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$batch) {
            abort(404, 'Batch not found.');
        }
        $this->view('batches/form', [
            'pageTitle'  => 'Edit Batch',
            'batch'      => $batch,
            'dayOptions' => Batch::dayOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $batch = Database::fetch('SELECT * FROM batches WHERE id = ?', [(int) $params['id']]);
        if (!$batch) {
            abort(404, 'Batch not found.');
        }
        $data = $this->validated();
        Batch::update((int) $params['id'], $data);
        $this->audit('batches.update', 'Batches', (int) $params['id'], 'Updated batch');
        flash('success', 'Batch updated successfully.');
        redirect('batches/' . $params['id']);
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $batch = Database::fetch('SELECT * FROM batches WHERE id = ?', [(int) $params['id']]);
        if (!$batch) {
            abort(404, 'Batch not found.');
        }
        Database::update('students', ['batch_id' => null], 'batch_id = ?', [(int) $params['id']]);
        Batch::softDelete((int) $params['id']);
        $this->audit('batches.delete', 'Batches', (int) $params['id'], 'Deleted batch');
        flash('success', 'Batch deleted successfully.');
        redirect('batches');
    }

    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->required('name')
            ->time('start_time')
            ->time('end_time')
            ->int('weeks_count')
            ->int('max_students')
            ->enum('status', ['active', 'inactive', 'archived'])
            ->date('start_date')
            ->date('end_date');

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('batches/create');
        }

        if (!empty($_POST['start_date']) && !empty($_POST['end_date']) && $_POST['end_date'] < $_POST['start_date']) {
            $_SESSION['old_input'] = $_POST;
            flash('error', 'End date must not be before the start date.');
            back('batches/create');
        }

        $trainingDuration = (int) (Setting::get('training.working_weeks', 12) ?: 12);
        return [
            'name'          => trim((string) $_POST['name']),
            'description'   => trim((string) ($_POST['description'] ?? '')),
            'training_days' => implode(',', (array) ($_POST['training_days'] ?? [])),
            'start_time'    => $_POST['start_time'] ?: Setting::get('training.default_start_time', '09:00'),
            'end_time'      => $_POST['end_time'] ?: Setting::get('training.default_end_time', '13:00'),
            'start_date'    => ($_POST['start_date'] ?? '') ?: null,
            'end_date'      => ($_POST['end_date'] ?? '') ?: null,
            'weeks_count'   => (int) ($_POST['weeks_count'] ?? $trainingDuration),
            'max_students'  => (int) ($_POST['max_students'] ?? 20),
            'status'        => $_POST['status'] ?? 'active',
        ];
    }
}