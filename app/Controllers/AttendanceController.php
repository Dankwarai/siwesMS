<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Student;
use App\Services\Validator;

class AttendanceController extends Controller
{
    public function index(): void
    {
        $isManager = has_role('manager') && !is_admin();
        $filters = [
            'status'     => $_GET['status'] ?? '',
            'date_from'  => $_GET['date_from'] ?? '',
            'date_to'    => $_GET['date_to'] ?? '',
            'batch_id'   => $_GET['batch_id'] ?? '',
            'search'     => trim((string) ($_GET['search'] ?? '')),
            'page'       => (int) ($_GET['page'] ?? 1),
        ];

        $pagination = Attendance::listForAdmin(20, $filters);
        $summary    = Attendance::dailySummary();

        $this->view('attendance/index', [
            'pageTitle'  => 'Attendance',
            'pagination' => $pagination,
            'filters'    => $filters,
            'summary'    => $summary,
            'batches'    => Batch::activeOptions(),
            'isManager'  => $isManager,
        ]);
    }

    public function recordForm(): void
    {
        $batchId = (int) ($_GET['batch_id'] ?? 0);
        $date    = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $students = [];
        if ($batchId) {
            $students = $this->batchStudents($batchId);
        }

        $this->view('attendance/record', [
            'pageTitle' => 'Record Attendance',
            'batches'   => Batch::activeOptions(),
            'batchId'   => $batchId,
            'date'      => $date,
            'students'  => $students,
            'recorded'  => $batchId ? array_column(Database::fetchAll(
                'SELECT * FROM attendance WHERE attendance_date = ?', [$date]
            ), null, 'student_id') : [],
        ]);
    }

    public function record(): void
    {
        $this->requireCsrf();
        $date = $_POST['date'] ?? date('Y-m-d');
        $batchId = (int) ($_POST['batch_id'] ?? 0);
        $statuses = (array) ($_POST['status'] ?? []);
        $timeIns = (array) ($_POST['time_in'] ?? []);
        $timeOuts = (array) ($_POST['time_out'] ?? []);

        if (!$batchId) {
            flash('error', 'Select a batch first.');
            back('attendance/record');
        }
        $v = Validator::make(['date' => $date])->required('date')->date('date');
        if ($v->fails() || $date > date('Y-m-d')) {
            flash('error', $v->fails() ? array_values($v->errors())[0] : 'Attendance cannot be recorded for a future date.');
            back('attendance/record?batch_id=' . $batchId);
        }

        $students = $this->batchStudents($batchId);

        $recorded = 0;
        $skipped = 0;
        $mgrId = null;
        if (has_role('manager') && !is_admin()) {
            $mgrId = (int) (Database::scalar('SELECT id FROM managers WHERE user_id = ?', [auth_id()]) ?: 0);
        }

        foreach ($students as $st) {
            $status = $statuses[$st['id']] ?? '';
            if (!in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
                continue;
            }
            $timeIn = ($timeIns[$st['id']] ?? '') !== '' ? $timeIns[$st['id']] : null;
            $timeOut = ($timeOuts[$st['id']] ?? '') !== '' ? $timeOuts[$st['id']] : null;
            $hours = null;
            if ($timeIn && $timeOut) {
                $minutes = (strtotime($timeOut) - strtotime($timeIn)) / 60;
                $hours = $minutes > 0 ? round($minutes / 60, 2) : null;
            }

            $result = Attendance::record([
                'student_id'      => (int) $st['id'],
                'manager_id'      => $mgrId,
                'batch_id'        => $batchId,
                'attendance_date' => $date,
                'time_in'         => $timeIn,
                'time_out'        => $timeOut,
                'total_hours'     => $hours,
                'status'          => $status,
                'comment'         => trim((string) ($_POST['comment'][$st['id']] ?? '')),
                'recorded_by'     => auth_id(),
            ]);

            if (!empty($result['duplicate'])) {
                Database::insert('attendance_logs', [
                    'attendance_id' => (int) $result['id'],
                    'user_id'       => auth_id(),
                    'action'        => 'status_updated',
                    'details'       => 'Marked ' . $status . ' for ' . $date,
                ]);
                Database::update('attendance', [
                    'status'      => $status,
                    'time_in'     => $timeIn,
                    'time_out'    => $timeOut,
                    'total_hours' => $hours,
                    'comment'     => trim((string) ($_POST['comment'][$st['id']] ?? '')),
                ], 'id = ?', [(int) $result['id']]);
                $skipped++;
            } else {
                Database::insert('attendance_logs', [
                    'attendance_id' => (int) $result['id'],
                    'user_id'       => auth_id(),
                    'action'        => 'created',
                    'details'       => 'Attendance recorded for ' . $date,
                ]);
                $recorded++;
            }
        }

        $this->audit('attendance.record', 'Attendance', null, "Recorded attendance for $recorded students on $date");
        flash('success', "Attendance recorded for $recorded student(s)." . ($skipped ? " Updated $skipped existing entry(ies)." : ''));
        redirect('attendance?date_from=' . $date . '&date_to=' . $date);
    }

    public function edit(array $params): void
    {
        $row = Database::fetch(
            'SELECT a.*, st.first_name, st.last_name, st.student_id AS student_code FROM attendance a JOIN students st ON st.id = a.student_id WHERE a.id = ?',
            [(int) $params['id']]
        );
        if (!$row) {
            abort(404, 'Attendance record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only edit attendance for students assigned to you.');
        }
        $this->view('attendance/edit', [
            'pageTitle' => 'Edit Attendance',
            'row'       => $row,
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $row = Database::fetch('SELECT * FROM attendance WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            abort(404, 'Attendance record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only edit attendance for students assigned to you.');
        }

        $v = Validator::make($_POST)->enum('status', ['present', 'absent', 'late', 'excused']);
        if ($v->fails()) {
            flash('error', 'Invalid attendance status.');
            back('attendance/' . $params['id'] . '/edit');
        }

        $timeIn = ($_POST['time_in'] ?? '') !== '' ? $_POST['time_in'] : null;
        $timeOut = ($_POST['time_out'] ?? '') !== '' ? $_POST['time_out'] : null;
        $hours = null;
        if ($timeIn && $timeOut) {
            $minutes = (strtotime($timeOut) - strtotime($timeIn)) / 60;
            $hours = $minutes > 0 ? round($minutes / 60, 2) : null;
        }

        Database::update('attendance', [
            'status'      => $_POST['status'] ?? 'present',
            'time_in'     => $timeIn,
            'time_out'    => $timeOut,
            'total_hours' => $hours,
            'comment'     => trim((string) ($_POST['comment'] ?? '')),
        ], 'id = ?', [(int) $params['id']]);

        Database::insert('attendance_logs', [
            'attendance_id' => (int) $params['id'],
            'user_id'       => auth_id(),
            'action'        => 'edited',
            'details'       => 'Attendance edited',
        ]);
        $this->audit('attendance.update', 'Attendance', (int) $params['id'], 'Edited attendance record');
        flash('success', 'Attendance updated successfully.');
        redirect('attendance');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $row = Database::fetch('SELECT * FROM attendance WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            abort(404, 'Attendance record not found.');
        }
        if (!$this->studentInScope((int) $row['student_id'])) {
            abort(403, 'You can only delete attendance for students assigned to you.');
        }
        Attendance::delete((int) $params['id']);
        $this->audit('attendance.delete', 'Attendance', (int) $params['id'], 'Deleted attendance record');
        flash('success', 'Attendance record deleted.');
        redirect('attendance');
    }

    private function batchStudents(int $batchId): array
    {
        return Database::fetchAll(
            'SELECT st.id, st.student_id, st.first_name, st.last_name
             FROM students st WHERE st.batch_id = ? AND st.deleted_at IS NULL AND ' . Student::scopeSql() . ' ORDER BY st.first_name',
            [$batchId]
        );
    }
}