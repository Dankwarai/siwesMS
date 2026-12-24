<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;

class DashboardController extends Controller
{
    public function index(): void
    {
        $role = primary_role();

        if ($role === 'super_admin' || $role === 'admin') {
            $this->adminDashboard();
            return;
        }
        if ($role === 'manager') {
            $this->managerDashboard();
            return;
        }
        if ($role === 'instructor') {
            $this->instructorDashboard();
            return;
        }
        $this->studentDashboard();
    }

    /* -------------------------------------------------------------
     * ADMIN DASHBOARD
     */
    private function adminDashboard(): void
    {
        $db = Database::pdo();

        $stats = [
            'total_students'   => (int) $db->query('SELECT COUNT(*) FROM students WHERE deleted_at IS NULL')->fetchColumn(),
            'active_students'  => (int) $db->query("SELECT COUNT(*) FROM students WHERE training_status = 'active' AND deleted_at IS NULL")->fetchColumn(),
            'completed_students' => (int) $db->query("SELECT COUNT(*) FROM students WHERE training_status = 'completed' AND deleted_at IS NULL")->fetchColumn(),
            'suspended_students' => (int) $db->query("SELECT COUNT(*) FROM students WHERE training_status = 'suspended' AND deleted_at IS NULL")->fetchColumn(),
            'total_managers'   => (int) $db->query("SELECT COUNT(*) FROM managers WHERE deleted_at IS NULL")->fetchColumn(),
            'active_managers'  => (int) $db->query("SELECT COUNT(*) FROM managers WHERE status = 'active' AND deleted_at IS NULL")->fetchColumn(),
            'total_batches'    => (int) $db->query('SELECT COUNT(*) FROM batches WHERE deleted_at IS NULL')->fetchColumn(),
            'active_batches'   => (int) $db->query("SELECT COUNT(*) FROM batches WHERE status = 'active' AND deleted_at IS NULL")->fetchColumn(),
        ];

        // Today's attendance
        $today = date('Y-m-d');
        $att = $db->query("SELECT status, COUNT(*) c FROM attendance WHERE attendance_date = '$today' GROUP BY status")->fetchAll();
        $atts = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
        foreach ($att as $row) { $atts[$row['status']] = (int) $row['c']; }

        // Averages
        $avgProgress = (float) $db->query('SELECT AVG(score) FROM progress WHERE score IS NOT NULL')->fetchColumn() ?: 0;
        $avgAssessment = (float) $db->query('SELECT AVG(percentage) FROM assessment_results')->fetchColumn() ?: 0;
        $curriculumPct = $this->curriculumCompletion();

        // Chart data
        $chart = $this->adminCharts();

        $this->view('dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'stats'          => $stats,
            'attendanceToday' => $atts,
            'avgProgress'    => round($avgProgress),
            'avgAssessment'  => round($avgAssessment),
            'curriculumPct'  => round($curriculumPct),
            'chart'          => $chart,
        ]);
    }

    private function curriculumCompletion(): float
    {
        $db = Database::pdo();
        $topics = (int) $db->query('SELECT COUNT(*) FROM topics')->fetchColumn();
        if ($topics === 0) return 0;
        $completed = (int) $db->query("SELECT COUNT(DISTINCT topic_id) FROM progress WHERE progress_status = 'completed' AND topic_id IS NOT NULL")->fetchColumn();
        return ($completed / $topics) * 100;
    }

    private function adminCharts(): array
    {
        $db = Database::pdo();

        // Enrollment by training status
        $enroll = [];
        foreach ($db->query("SELECT training_status, COUNT(*) c FROM students WHERE deleted_at IS NULL GROUP BY training_status") as $row) {
            $enroll[$row['training_status']] = (int) $row['c'];
        }

        // Attendance trend (last 14 days)
        $attRows = $db->query("SELECT attendance_date, status, COUNT(*) c FROM attendance WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY attendance_date, status ORDER BY attendance_date")->fetchAll();
        $attSeries = ['labels' => [], 'present' => [], 'absent' => [], 'late' => []];
        $attMap = [];
        foreach ($attRows as $r) {
            $attMap[$r['attendance_date']][$r['status']] = (int) $r['c'];
        }
        foreach (array_keys($attMap) as $d) {
            $attSeries['labels'][] = date('M d', strtotime($d));
            $attSeries['present'][] = $attMap[$d]['present'] ?? 0;
            $attSeries['absent'][] = $attMap[$d]['absent'] ?? 0;
            $attSeries['late'][] = $attMap[$d]['late'] ?? 0;
        }

        // Progress distribution (last 30 topics)
        $prog = [];
        foreach ($db->query("SELECT progress_status, COUNT(*) c FROM progress GROUP BY progress_status") as $row) {
            $prog[$row['progress_status']] = (int) $row['c'];
        }

        // Assessment average by subject
        $assesBySubject = $db->query(
            'SELECT s.name, AVG(ar.percentage) avg FROM assessment_results ar
             JOIN assessments a ON a.id = ar.assessment_id
             JOIN subjects s ON s.id = a.subject_id
             GROUP BY s.id ORDER BY s.sort_order'
        )->fetchAll();

        // Students by manager
        $byManager = $db->query(
            'SELECT m.full_name, COUNT(st.id) c FROM students st
             JOIN managers m ON m.id = st.primary_manager_id
             WHERE st.deleted_at IS NULL GROUP BY m.id ORDER BY c DESC'
        )->fetchAll();

        // Students by batch
        $byBatch = $db->query(
            'SELECT b.name, COUNT(st.id) c FROM students st
             JOIN batches b ON b.id = st.batch_id
             WHERE st.deleted_at IS NULL GROUP BY b.id'
        )->fetchAll();

        // Students by subject (via assessment results / progress)
        $bySubject = $db->query(
            'SELECT s.name, COUNT(DISTINCT p.student_id) c FROM progress p
             JOIN subjects s ON s.id = p.subject_id
             GROUP BY s.id ORDER BY s.sort_order'
        )->fetchAll();

        return [
            'enrollment'   => ['labels' => array_map('ucfirst', array_keys($enroll)), 'data' => array_values($enroll)],
            'attendance'   => $attSeries,
            'progress'     => ['labels' => array_map('ucfirst', array_keys($prog)), 'data' => array_values($prog)],
            'assessment'   => ['labels' => array_column($assesBySubject, 'name'), 'data' => array_map(fn($r) => (int) round((float) $r['avg']), $assesBySubject)],
            'byManager'    => ['labels' => array_column($byManager, 'full_name'), 'data' => array_map(fn($r) => (int) $r['c'], $byManager)],
            'byBatch'      => ['labels' => array_column($byBatch, 'name'), 'data' => array_map(fn($r) => (int) $r['c'], $byBatch)],
            'bySubject'    => ['labels' => array_column($bySubject, 'name'), 'data' => array_map(fn($r) => (int) $r['c'], $bySubject)],
        ];
    }

    /* -------------------------------------------------------------
     * MANAGER DASHBOARD
     */
    private function managerDashboard(): void
    {
        $manager = Database::fetch('SELECT * FROM managers WHERE user_id = ?', [auth_id()]);
        $managerId = $manager ? (int) $manager['id'] : 0;

        $students = Database::fetchAll('SELECT * FROM students WHERE primary_manager_id = ? AND deleted_at IS NULL', [$managerId]);

        $stats = [
            'assigned'   => count($students),
            'active'     => count(array_filter($students, fn($s) => $s['training_status'] === 'active')),
            'completed'  => count(array_filter($students, fn($s) => $s['training_status'] === 'completed')),
            'attending_today' => 0,
        ];

        if ($managerId) {
            $stats['attending_today'] = (int) Database::scalar(
                "SELECT COUNT(*) FROM attendance WHERE manager_id = ? AND attendance_date = ? AND status IN ('present','late')",
                [$managerId, date('Y-m-d')]
            );
        }

        $recentStudents = array_slice($students, 0, 8);

        $this->view('dashboard/manager', [
            'pageTitle'      => 'My Dashboard',
            'manager'        => $manager,
            'stats'          => $stats,
            'students'       => $recentStudents,
        ]);
    }

    /* -------------------------------------------------------------
     * INSTRUCTOR DASHBOARD
     */
    private function instructorDashboard(): void
    {
        $assigned = Database::fetchAll(
            'SELECT st.*, m.full_name manager FROM students st
             LEFT JOIN managers m ON m.id = st.primary_manager_id
             WHERE st.secondary_instructor_id = (SELECT id FROM instructors WHERE user_id = ?)
             AND st.deleted_at IS NULL', [auth_id()]
        );

        $this->view('dashboard/instructor', [
            'pageTitle' => 'My Dashboard',
            'students'  => $assigned,
        ]);
    }

    /* -------------------------------------------------------------
     * STUDENT DASHBOARD
     */
    private function studentDashboard(): void
    {
        $student = Database::fetch('SELECT * FROM students WHERE user_id = ? AND deleted_at IS NULL', [auth_id()]);

        if (!$student) {
            $this->view('dashboard/student', ['pageTitle' => 'My Dashboard', 'student' => null]);
            return;
        }

        $sid = (int) $student['id'];
        $batchId = (int) ($student['batch_id'] ?? 0);

        // Attendance stats
        $attTotal = (int) Database::scalar('SELECT COUNT(*) FROM attendance WHERE student_id = ?', [$sid]);
        $attPresent = (int) Database::scalar("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status IN ('present','late')", [$sid]);
        $attPct = $attTotal ? round($attPresent / $attTotal * 100) : 0;

        // Progress
        $topicsTotal = (int) Database::scalar('SELECT COUNT(*) FROM topics');
        $topicsDone = (int) Database::scalar("SELECT COUNT(*) FROM progress WHERE student_id = ? AND progress_status = 'completed'", [$sid]);
        $progress = $topicsTotal ? round($topicsDone / $topicsTotal * 100) : 0;

        // Assessments
        $avgScore = (float) (Database::scalar('SELECT AVG(percentage) FROM assessment_results WHERE student_id = ?', [$sid]) ?: 0);

        // Days remaining
        $daysRemaining = 0;
        if ($student['siwes_end_date']) {
            $daysRemaining = max(0, (int) (strtotime($student['siwes_end_date']) - time()) / 86400);
        }

        // Batch timetable (ordered) for highlight + upcoming list
        $timetable = [];
        if ($batchId) {
            $timetable = Database::fetchAll('SELECT tt.*, s.name subject FROM timetables tt JOIN subjects s ON s.id = tt.subject_id WHERE tt.batch_id = ? AND tt.status = "scheduled" AND tt.deleted_at IS NULL ORDER BY tt.week, FIELD(tt.day,"Monday","Tuesday","Wednesday","Thursday","Friday"), tt.start_time LIMIT 40', [$batchId]);
        }

        // Next / today's session highlight
        $today = date('l');
        $todaySessions = array_values(array_filter($timetable, fn($t) => $t['day'] === $today));
        $nextSession = null;
        if ($todaySessions) {
            $now = date('H:i:s');
            foreach ($todaySessions as $t) {
                if ((string) $t['start_time'] >= $now) {
                    $nextSession = $t;
                    break;
                }
            }
            $nextSession ??= $todaySessions[0];
        }
        $nextSession ??= $timetable[0] ?? null;

        // Recent attendance records
        $recentAttendance = Database::fetchAll('SELECT * FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 6', [$sid]);

        // Attendance history chart (last 10 sessions, oldest -> newest)
        $attChart = Database::fetchAll('SELECT attendance_date, status FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 10', [$sid]);
        $attChart = array_reverse($attChart);

        // Recent assessments
        $assessments = Database::fetchAll(
            'SELECT ar.percentage, ar.grade, ar.result_date, a.title, s.name subject
             FROM assessment_results ar
             JOIN assessments a ON a.id = ar.assessment_id
             JOIN subjects s ON s.id = a.subject_id
             WHERE ar.student_id = ?
             ORDER BY ar.result_date DESC LIMIT 5', [$sid]
        );

        // Assigned manager contact
        $manager = Database::fetch('SELECT * FROM managers WHERE id = ? AND deleted_at IS NULL', [(int) ($student['primary_manager_id'] ?? 0)]);

        // Student documents
        $documents = Database::fetchAll('SELECT * FROM student_documents WHERE student_id = ? ORDER BY created_at DESC LIMIT 5', [$sid]);

        // Recent notifications for this login
        $notifications = Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [auth_id()]);

        // Progress by subject (batch curriculum vs completed topics)
        $subjectProgress = [];
        if ($batchId) {
            $subjRows = Database::fetchAll(
                'SELECT DISTINCT s.id, s.name FROM timetables tt JOIN subjects s ON s.id = tt.subject_id WHERE tt.batch_id = ? AND tt.deleted_at IS NULL', [$batchId]
            );
            $topicRows = Database::fetchAll(
                'SELECT m.subject_id, COUNT(t.id) c FROM topics t JOIN modules m ON m.id = t.module_id WHERE t.deleted_at IS NULL AND m.deleted_at IS NULL GROUP BY m.subject_id'
            );
            $curriculum = [];
            foreach ($topicRows as $tr) {
                $curriculum[$tr['subject_id']] = (int) $tr['c'];
            }
            $doneRows = Database::fetchAll(
                "SELECT subject_id, COUNT(DISTINCT topic_id) c FROM progress WHERE student_id = ? AND progress_status = 'completed' AND subject_id IS NOT NULL GROUP BY subject_id", [$sid]
            );
            $doneMap = [];
            foreach ($doneRows as $dr) {
                $doneMap[$dr['subject_id']] = (int) $dr['c'];
            }
            foreach ($subjRows as $s) {
                $done = $doneMap[$s['id']] ?? 0;
                $total = $curriculum[$s['id']] ?? 0;
                $subjectProgress[] = [
                    'name'  => $s['name'],
                    'done'  => $done,
                    'total' => $total,
                    'pct'   => $total ? (int) round($done / $total * 100) : 0,
                ];
            }
        }

        $this->view('dashboard/student', [
            'pageTitle'        => 'My Dashboard',
            'student'          => $student,
            'attTotal'         => $attTotal,
            'attPresent'       => $attPresent,
            'attPct'           => $attPct,
            'progress'         => $progress,
            'avgScore'         => round($avgScore),
            'daysRemaining'    => (int) round($daysRemaining),
            'timetable'        => array_slice($timetable, 0, 6),
            'todaySessions'    => $todaySessions,
            'nextSession'      => $nextSession,
            'recentAttendance' => $recentAttendance,
            'attChart'         => $attChart,
            'assessments'      => $assessments,
            'manager'          => $manager,
            'documents'        => $documents,
            'comments'         => Database::fetchAll(
                'SELECT c.comment, c.comment_date, m.full_name manager_name FROM comments c
                 LEFT JOIN managers m ON m.id = c.manager_id
                 WHERE c.student_id = ? AND c.visibility = "public" ORDER BY c.id DESC LIMIT 5',
                [$sid]
            ),
            'notifications'    => $notifications,
            'subjectProgress'  => $subjectProgress,
            'certificate' => Database::fetch('SELECT id, certificate_number FROM certificates WHERE student_id=? ORDER BY id DESC LIMIT 1', [$sid]),
        ]);
    }

    /* -------------------------------------------------------------
     * Chart JSON endpoint (optional AJAX refresh)
     */
    public function chartData(): never
    {
        if (!is_admin()) {
            $this->json(['error' => 'Forbidden'], 403);
        }
        $this->json(['charts' => $this->adminCharts()]);
    }
}