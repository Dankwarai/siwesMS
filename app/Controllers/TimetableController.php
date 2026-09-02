<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Batch;
use App\Models\Curriculum;
use App\Services\Validator;

class TimetableController extends Controller
{
    public function index(): void
    {
        $filters = [
            'batch_id' => $_GET['batch_id'] ?? '',
            'day'      => strtolower((string) ($_GET['day'] ?? 'today')),
            'week'     => (int) ($_GET['week'] ?? 0),
            'view'     => ($_GET['view'] ?? 'list') === 'grid' ? 'grid' : 'list',
        ];

        if ($filters['day'] === 'today') {
            $filters['day'] = strtolower(date('l'));
        }

        $where = ['tt.deleted_at IS NULL'];
        $params = [];

        if ($filters['view'] === 'grid') {
            // Grid view ignores the single-day filter; show all days for the batch+week.
            if (!empty($filters['batch_id'])) {
                $where[] = 'tt.batch_id = :batch';
                $params['batch'] = (int) $filters['batch_id'];
            }
            if (!empty($filters['week'])) {
                $where[] = 'tt.week = :week';
                $params['week'] = (int) $filters['week'];
            }
            if (empty($filters['batch_id'])) {
                // Default to first active batch for a useful grid
                $first = Database::fetch('SELECT id FROM batches WHERE status = "active" AND deleted_at IS NULL ORDER BY id LIMIT 1');
                if ($first) {
                    $filters['batch_id'] = (string) $first['id'];
                    $where[] = 'tt.batch_id = :batch';
                    $params['batch'] = (int) $first['id'];
                }
            }
        } else {
            if (!empty($filters['batch_id'])) {
                $where[] = 'tt.batch_id = :batch';
                $params['batch'] = (int) $filters['batch_id'];
            }
            if (!empty($filters['day'])) {
                $where[] = 'LOWER(tt.day) = :day';
                $params['day'] = $filters['day'];
            }
            if (!empty($filters['week'])) {
                $where[] = 'tt.week = :week';
                $params['week'] = (int) $filters['week'];
            }
        }

        $rows = Database::fetchAll(
            'SELECT tt.*, b.name batch_name, s.name subject, s.color subject_color, s.icon subject_icon,
                    m.name module_name, t.name topic_name
             FROM timetables tt
             JOIN batches b ON b.id = tt.batch_id
             JOIN subjects s ON s.id = tt.subject_id
             LEFT JOIN modules m ON m.id = tt.module_id
             LEFT JOIN topics t ON t.id = tt.topic_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY tt.week, FIELD(tt.day,"Monday","Tuesday","Wednesday","Thursday","Friday"), tt.start_time LIMIT 300',
            $params
        );

        // Conflicts: same day + overlapping time within a batch
        $warnings = [];
        foreach ($rows as $row) {
            $overlap = Database::fetch(
                'SELECT bb.name FROM timetables oo
                 JOIN batches bb ON bb.id = oo.batch_id
                 WHERE oo.id <> ? AND oo.batch_id = ? AND oo.deleted_at IS NULL
                   AND LOWER(oo.day) = ? AND oo.week = ?
                   AND oo.start_time < ? AND oo.end_time > ?',
                [$row['id'], $row['batch_id'], strtolower($row['day']), $row['week'], $row['end_time'], $row['start_time']]
            );
            if ($overlap) {
                $warnings[] = 'Week ' . (int) $row['week'] . ' ' . ucfirst($row['day']) . ' ' . substr($row['start_time'], 0, 5) . ' — "' . $row['subject'] . '" overlaps with "' . $overlap['name'] . '" session.';
            }
        }

        // Build a week grid (Mon-Fri columns)
        $grid = null;
        if ($filters['view'] === 'grid') {
            $weekDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            $grid = array_fill_keys($weekDays, []);
            foreach ($rows as $row) {
                $day = ucfirst(strtolower((string) $row['day']));
                if (isset($grid[$day])) {
                    $grid[$day][] = $row;
                }
            }
        }

        $this->view('timetable/index', [
            'pageTitle' => 'Timetable',
            'rows'      => $rows,
            'grid'      => $grid,
            'warnings'  => array_unique($warnings),
            'filters'   => $filters,
            'batches'   => Batch::activeOptions(),
        ]);
    }

    public function create(): void
    {
        $this->view('timetable/form', [
            'pageTitle'    => 'Add Session',
            'entry'        => null,
            'batches'      => Batch::activeOptions(),
            'subjects'     => Curriculum::subjectOptions(),
            'trainingTypes'=> $this->trainingTypes(),
            'days'         => Batch::dayOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();
        $data['duration_minutes'] = $this->duration($data['start_time'], $data['end_time']);

        try {
            $id = (int) Database::insert('timetables', $data);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save session. Check for duplicates.');
            back('timetable/create');
        }
        $this->notifyBatch($data['batch_id'], 'New timetable session scheduled.');
        $this->audit('timetable.create', 'Timetable', $id, 'Created session week ' . (int) $data['week']);
        flash('success', 'Timetable session added successfully.');
        redirect('timetable');
    }

    public function edit(array $params): void
    {
        $entry = Database::fetch('SELECT * FROM timetables WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$entry) {
            abort(404, 'Session not found.');
        }
        $this->view('timetable/form', [
            'pageTitle'    => 'Edit Session',
            'entry'        => $entry,
            'batches'      => Batch::activeOptions(),
            'subjects'     => Curriculum::subjectOptions(),
            'trainingTypes'=> $this->trainingTypes(),
            'days'         => Batch::dayOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $entry = Database::fetch('SELECT * FROM timetables WHERE id = ?', [(int) $params['id']]);
        if (!$entry) {
            abort(404, 'Session not found.');
        }
        $data = $this->validated();
        $data['duration_minutes'] = $this->duration($data['start_time'], $data['end_time']);
        Database::update('timetables', $data, 'id = ?', [(int) $params['id']]);
        $this->audit('timetable.update', 'Timetable', (int) $params['id'], 'Updated session');
        flash('success', 'Session updated successfully.');
        redirect('timetable');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $entry = Database::fetch('SELECT * FROM timetables WHERE id = ?', [(int) $params['id']]);
        if (!$entry) {
            abort(404, 'Session not found.');
        }
        Database::update('timetables', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $params['id']]);
        $this->audit('timetable.delete', 'Timetable', (int) $params['id'], 'Deleted session');
        flash('success', 'Session deleted successfully.');
        redirect('timetable');
    }

    /* ===================================================================== */

    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->required('week', 'batch_id', 'day', 'start_time', 'end_time')
            ->time('start_time')
            ->time('end_time')
            ->int('week')
            ->enum('day', Batch::dayOptions());

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('timetable/create');
        }

        if (strtotime($_POST['end_time']) <= strtotime($_POST['start_time'])) {
            $_SESSION['old_input'] = $_POST;
            flash('error', 'End time must be after start time.');
            back('timetable/create');
        }

        return [
            'week'          => (int) $_POST['week'],
            'batch_id'      => (int) $_POST['batch_id'],
            'day'           => $_POST['day'],
            'start_time'    => $_POST['start_time'],
            'end_time'      => $_POST['end_time'],
            'subject_id'    => (int) $_POST['subject_id'],
            'module_id'     => ($_POST['module_id'] ?? '') !== '' ? (int) $_POST['module_id'] : null,
            'topic_id'      => ($_POST['topic_id'] ?? '') !== '' ? (int) $_POST['topic_id'] : null,
            'training_type' => $_POST['training_type'] ?? 'lecture',
            'manager_id'    => has_role('manager') && !is_admin()
                ? (int) (Database::scalar('SELECT id FROM managers WHERE user_id = ?', [auth_id()]) ?: 0)
                : (($_POST['manager_id'] ?? '') !== '' ? (int) $_POST['manager_id'] : null),
            'description'   => trim((string) ($_POST['description'] ?? '')),
            'status'        => $_POST['status'] ?? 'scheduled',
        ];
    }

    private function duration(string $start, string $end): int
    {
        return max(15, (int) round((strtotime($end) - strtotime($start)) / 60));
    }

    private function trainingTypes(): array
    {
        return ['lecture', 'practical', 'lecture/practical', 'assessment', 'workshop'];
    }

    private function notifyBatch(int $batchId, string $message): void
    {
        $studentUsers = Database::fetchAll(
            'SELECT u.id FROM batch_students bs
             JOIN students st ON st.id = bs.student_id
             JOIN users u ON u.id = st.user_id
             WHERE bs.batch_id = ? AND st.deleted_at IS NULL AND u.status = "active"',
            [$batchId]
        );
        foreach ($studentUsers as $u) {
            $this->notify((int) $u['id'], 'timetable', 'Timetable Updated', $message, '/timetable');
        }
    }
}