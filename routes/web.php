<?php

declare(strict_types=1);

use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Router;

$router = new Router();

/* =====================================================================
 * AUTH
 * ===================================================================== */
$router->get('login', [App\Controllers\AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('login', [App\Controllers\AuthController::class, 'login'], [GuestMiddleware::class]);
$router->post('logout', [App\Controllers\AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('forgot-password', [App\Controllers\AuthController::class, 'showForgot'], [GuestMiddleware::class]);
$router->post('forgot-password', [App\Controllers\AuthController::class, 'forgot'], [GuestMiddleware::class]);
$router->get('reset-password/{token}', [App\Controllers\AuthController::class, 'showReset'], [GuestMiddleware::class]);
$router->post('reset-password/{token}', [App\Controllers\AuthController::class, 'reset'], [GuestMiddleware::class]);
$router->get('change-password', [App\Controllers\AuthController::class, 'changePassword'], [AuthMiddleware::class]);
$router->post('change-password', [App\Controllers\AuthController::class, 'updatePassword'], [AuthMiddleware::class]);

/* =====================================================================
 * STUDENT APPLICATIONS (Self-Registration)
 * ===================================================================== */
$router->get('register', [App\Controllers\StudentApplicationController::class, 'showForm'], [GuestMiddleware::class]);
$router->post('register', [App\Controllers\StudentApplicationController::class, 'submit'], [GuestMiddleware::class]);
$router->get('register/thanks', [App\Controllers\StudentApplicationController::class, 'thanks'], [GuestMiddleware::class]);

/* =====================================================================
 * ADMIN: STUDENT APPLICATIONS
 * ===================================================================== */
$router->get('admin/applications', [App\Controllers\StudentApplicationController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.applications.view']]]);
$router->get('admin/applications/{id}', [App\Controllers\StudentApplicationController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.applications.view']]]);
$router->post('admin/applications/{id}/approve', [App\Controllers\StudentApplicationController::class, 'approve'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.applications.approve']]]);
$router->post('admin/applications/{id}/reject', [App\Controllers\StudentApplicationController::class, 'reject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.applications.reject']]]);

/* =====================================================================
 * DASHBOARD
 * ===================================================================== */
$router->get('dashboard', [App\Controllers\DashboardController::class, 'index'], [AuthMiddleware::class]);
$router->get('dashboard/charts', [App\Controllers\DashboardController::class, 'chartData'], [AuthMiddleware::class]);

/* =====================================================================
 * STUDENTS
 * ===================================================================== */
$router->get('students', [App\Controllers\StudentController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.view']]]);
$router->get('students/create', [App\Controllers\StudentController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.create']]]);
$router->post('students', [App\Controllers\StudentController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.create']]]);
$router->get('students/import', [App\Controllers\StudentController::class, 'importForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.create']]]);
$router->post('students/import', [App\Controllers\StudentController::class, 'import'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.create']]]);
$router->get('students/{id}', [App\Controllers\StudentController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.view']]]);
$router->get('students/{id}/edit', [App\Controllers\StudentController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.edit']]]);
$router->post('students/{id}/update', [App\Controllers\StudentController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.edit']]]);
$router->post('students/{id}/delete', [App\Controllers\StudentController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.delete']]]);
$router->get('students/{id}/assign', [App\Controllers\StudentController::class, 'assignForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.assign']]]);
$router->post('students/{id}/assign', [App\Controllers\StudentController::class, 'assignManager'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.assign']]]);
$router->get('students/assign/bulk', [App\Controllers\StudentController::class, 'bulkAssignForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.bulk_assign']]]);
$router->post('students/assign/bulk', [App\Controllers\StudentController::class, 'bulkAssign'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.bulk_assign']]]);
$router->post('students/{id}/documents/upload', [App\Controllers\StudentDocumentController::class, 'upload'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.edit']]]);
$router->post('students/documents/{id}/delete', [App\Controllers\StudentDocumentController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['students.edit']]]);

/* =====================================================================
 * MANAGERS
 * ===================================================================== */
$router->get('managers', [App\Controllers\ManagerController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.view']]]);
$router->get('managers/create', [App\Controllers\ManagerController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.create']]]);
$router->post('managers', [App\Controllers\ManagerController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.create']]]);
$router->get('managers/{id}', [App\Controllers\ManagerController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.view']]]);
$router->get('managers/{id}/edit', [App\Controllers\ManagerController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.edit']]]);
$router->post('managers/{id}/update', [App\Controllers\ManagerController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.edit']]]);
$router->post('managers/{id}/delete', [App\Controllers\ManagerController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['managers.delete']]]);

/* =====================================================================
 * INSTRUCTORS
 * ===================================================================== */
$router->get('instructors', [App\Controllers\InstructorController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.view']]]);
$router->get('instructors/create', [App\Controllers\InstructorController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.create']]]);
$router->post('instructors', [App\Controllers\InstructorController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.create']]]);
$router->get('instructors/{id}/edit', [App\Controllers\InstructorController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.edit']]]);
$router->post('instructors/{id}/update', [App\Controllers\InstructorController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.edit']]]);
$router->post('instructors/{id}/delete', [App\Controllers\InstructorController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['instructors.delete']]]);

/* =====================================================================
 * BATCHES
 * ===================================================================== */
$router->get('batches', [App\Controllers\BatchController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.view']]]);
$router->get('batches/create', [App\Controllers\BatchController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.create']]]);
$router->post('batches', [App\Controllers\BatchController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.create']]]);
$router->get('batches/{id}', [App\Controllers\BatchController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.view']]]);
$router->get('batches/{id}/edit', [App\Controllers\BatchController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.edit']]]);
$router->post('batches/{id}/update', [App\Controllers\BatchController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.edit']]]);
$router->post('batches/{id}/delete', [App\Controllers\BatchController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['batches.delete']]]);

/* =====================================================================
 * CURRICULUM
 * ===================================================================== */
$router->get('curriculum', [App\Controllers\CurriculumController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.view']]]);
$router->get('curriculum/subjects', [App\Controllers\CurriculumController::class, 'subjects'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.view']]]);
$router->get('curriculum/subjects/create', [App\Controllers\CurriculumController::class, 'createSubject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->post('curriculum/subjects', [App\Controllers\CurriculumController::class, 'storeSubject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->get('curriculum/subjects/{id}/edit', [App\Controllers\CurriculumController::class, 'editSubject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.edit']]]);
$router->post('curriculum/subjects/{id}/update', [App\Controllers\CurriculumController::class, 'updateSubject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.edit']]]);
$router->post('curriculum/subjects/{id}/delete', [App\Controllers\CurriculumController::class, 'destroySubject'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.delete']]]);
$router->get('curriculum/{id}', [App\Controllers\CurriculumController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.view']]]);
$router->get('curriculum/{id}/modules/create', [App\Controllers\CurriculumController::class, 'createModule'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->post('curriculum/{id}/modules', [App\Controllers\CurriculumController::class, 'storeModule'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->get('modules/{id}/topics/create', [App\Controllers\CurriculumController::class, 'createTopic'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->post('modules/{id}/topics', [App\Controllers\CurriculumController::class, 'storeTopic'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.create']]]);
$router->post('modules/{id}/delete', [App\Controllers\CurriculumController::class, 'destroyModule'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.delete']]]);
$router->post('topics/{id}/delete', [App\Controllers\CurriculumController::class, 'destroyTopic'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.delete']]]);
$router->post('curriculum/reorder', [App\Controllers\CurriculumController::class, 'reorder'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['curriculum.reorder']]]);

/* =====================================================================
 * TIMETABLE
 * ===================================================================== */
$router->get('timetable', [App\Controllers\TimetableController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.view']]]);
$router->get('timetable/create', [App\Controllers\TimetableController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.create']]]);
$router->post('timetable', [App\Controllers\TimetableController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.create']]]);
$router->get('timetable/{id}/edit', [App\Controllers\TimetableController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.edit']]]);
$router->post('timetable/{id}/update', [App\Controllers\TimetableController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.edit']]]);
$router->post('timetable/{id}/delete', [App\Controllers\TimetableController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['timetable.delete']]]);

/* =====================================================================
 * ATTENDANCE
 * ===================================================================== */
$router->get('attendance', [App\Controllers\AttendanceController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.view']]]);
$router->get('attendance/record', [App\Controllers\AttendanceController::class, 'recordForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.record']]]);
$router->post('attendance/record', [App\Controllers\AttendanceController::class, 'record'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.record']]]);
$router->post('attendance/{id}/delete', [App\Controllers\AttendanceController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.edit']]]);
$router->get('attendance/{id}/edit', [App\Controllers\AttendanceController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.edit']]]);
$router->post('attendance/{id}/update', [App\Controllers\AttendanceController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['attendance.edit']]]);

/* =====================================================================
 * PROGRESS
 * ===================================================================== */
$router->get('progress', [App\Controllers\ProgressController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.view']]]);
$router->get('progress/record', [App\Controllers\ProgressController::class, 'recordForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.record']]]);
$router->post('progress/record', [App\Controllers\ProgressController::class, 'record'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.record']]]);
$router->get('progress/{id}/edit', [App\Controllers\ProgressController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.edit']]]);
$router->post('progress/{id}/update', [App\Controllers\ProgressController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.edit']]]);
$router->post('progress/{id}/delete', [App\Controllers\ProgressController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['progress.edit']]]);

/* =====================================================================
 * ASSESSMENTS
 * ===================================================================== */
$router->get('assessments', [App\Controllers\AssessmentController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.view']]]);
$router->get('assessments/create', [App\Controllers\AssessmentController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.create']]]);
$router->post('assessments', [App\Controllers\AssessmentController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.create']]]);
$router->get('assessments/{id}', [App\Controllers\AssessmentController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.view']]]);
$router->get('assessments/{id}/score', [App\Controllers\AssessmentController::class, 'scoreForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.score']]]);
$router->post('assessments/{id}/score', [App\Controllers\AssessmentController::class, 'score'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.score']]]);
$router->get('assessments/{id}/edit', [App\Controllers\AssessmentController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.edit']]]);
$router->post('assessments/{id}/update', [App\Controllers\AssessmentController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.edit']]]);
$router->post('assessments/{id}/delete', [App\Controllers\AssessmentController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.delete']]]);
$router->post('assessments/results/{id}/delete', [App\Controllers\AssessmentController::class, 'deleteResult'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['assessments.score']]]);

/* =====================================================================
 * COMMENTS
 * ===================================================================== */
$router->get('comments', [App\Controllers\CommentController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['comments.view']]]);
$router->get('comments/create', [App\Controllers\CommentController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['comments.create']]]);
$router->post('comments', [App\Controllers\CommentController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['comments.create']]]);
$router->post('comments/{id}/delete', [App\Controllers\CommentController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['comments.delete']]]);

/* =====================================================================
 * REPORTS
 * ===================================================================== */
$router->get('reports', [App\Controllers\ReportController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/students', [App\Controllers\ReportController::class, 'students'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/attendance', [App\Controllers\ReportController::class, 'attendance'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/progress', [App\Controllers\ReportController::class, 'progress'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/assessments', [App\Controllers\ReportController::class, 'assessments'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/curriculum', [App\Controllers\ReportController::class, 'curriculum'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/batches', [App\Controllers\ReportController::class, 'batches'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/completion', [App\Controllers\ReportController::class, 'completion'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.view']]]);
$router->get('reports/{type}/export', [App\Controllers\ReportController::class, 'export'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.export']]]);
$router->get('reports/student/{id}/print', [App\Controllers\ReportController::class, 'studentPrint'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['reports.export']]]);

/* =====================================================================
 * NOTIFICATIONS
 * ===================================================================== */
$router->get('notifications', [App\Controllers\NotificationController::class, 'index'], [AuthMiddleware::class]);
$router->post('notifications/read/{id}', [App\Controllers\NotificationController::class, 'read'], [AuthMiddleware::class]);
$router->post('notifications/read-all', [App\Controllers\NotificationController::class, 'readAll'], [AuthMiddleware::class]);

/* =====================================================================
 * CHAT / MESSAGING
 * ===================================================================== */
$router->get('chat', [App\Controllers\ChatController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->get('chat/list', [App\Controllers\ChatController::class, 'list'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->get('chat/messages/{id}', [App\Controllers\ChatController::class, 'messages'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/send/{id}', [App\Controllers\ChatController::class, 'send'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/start-direct', [App\Controllers\ChatController::class, 'startDirect'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/create-group', [App\Controllers\ChatController::class, 'createGroup'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/add-participant/{id}', [App\Controllers\ChatController::class, 'addParticipant'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/remove-participant/{id}', [App\Controllers\ChatController::class, 'removeParticipant'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/leave/{id}', [App\Controllers\ChatController::class, 'leave'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/mark-read/{id}', [App\Controllers\ChatController::class, 'markRead'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/edit/{id}', [App\Controllers\ChatController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/delete/{id}', [App\Controllers\ChatController::class, 'delete'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/react/{id}', [App\Controllers\ChatController::class, 'react'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/unreact/{id}', [App\Controllers\ChatController::class, 'unreact'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/typing/{id}', [App\Controllers\ChatController::class, 'typing'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/stop-typing/{id}', [App\Controllers\ChatController::class, 'stopTyping'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->get('chat/typing/{id}', [App\Controllers\ChatController::class, 'typingUsers'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->get('chat/search', [App\Controllers\ChatController::class, 'search'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->get('chat/search-users', [App\Controllers\ChatController::class, 'searchUsers'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);
$router->post('chat/settings/{id}', [App\Controllers\ChatController::class, 'updateSettings'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['chat.view']]]);

/* =====================================================================
 * SETTINGS
 * ===================================================================== */
$router->get('settings', [App\Controllers\SettingController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['settings.view']]]);
$router->post('settings', [App\Controllers\SettingController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['settings.manage']]]);

/* =====================================================================
 * AUDIT LOG
 * ===================================================================== */
$router->get('audit-logs', [App\Controllers\AuditController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['audit.view']]]);

/* =====================================================================
 * CERTIFICATES
 * ===================================================================== */
$router->get('certificates', [App\Controllers\CertificateController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.view']]]);
$router->get('certificates/issue', [App\Controllers\CertificateController::class, 'issueForm'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.issue']]]);
$router->post('certificates', [App\Controllers\CertificateController::class, 'issue'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.issue']]]);
$router->get('my-certificates/{id}', [App\Controllers\CertificateController::class, 'personal'], [AuthMiddleware::class]);
$router->get('certificates/{id}/pdf', [App\Controllers\CertificateController::class, 'pdf'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.view']]]);

/* =====================================================================
 * CERTIFICATE TEMPLATES (PNG-based)
 * ===================================================================== */
$router->get('certificates/template', [App\Controllers\CertificateTemplateController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->get('certificates/template/image/{id}', [App\Controllers\CertificateTemplateController::class, 'serveImage'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->post('certificates/template/upload', [App\Controllers\CertificateTemplateController::class, 'upload'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->post('certificates/template/replace', [App\Controllers\CertificateTemplateController::class, 'replace'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->post('certificates/template/delete/{id}', [App\Controllers\CertificateTemplateController::class, 'delete'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->post('certificates/template/update-fields', [App\Controllers\CertificateTemplateController::class, 'updateFields'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.template.manage']]]);
$router->get('certificates/template/preview', [App\Controllers\CertificateTemplateController::class, 'preview'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.generate']]]);
$router->post('certificates/template/preview-render', [App\Controllers\CertificateTemplateController::class, 'previewRender'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.generate']]]);
$router->post('certificates/template/generate', [App\Controllers\CertificateTemplateController::class, 'generate'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.generate']]]);
$router->post('certificates/template/bulk-generate', [App\Controllers\CertificateTemplateController::class, 'bulkGenerate'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['certificates.generate']]]);

/* =====================================================================
 * BACKUP
 * ===================================================================== */
$router->get('backups', [App\Controllers\BackupController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['backup.view']]]);
$router->post('backups', [App\Controllers\BackupController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['backup.create']]]);
$router->get('backups/{id}/download', [App\Controllers\BackupController::class, 'download'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['backup.download']]]);
$router->post('backups/{id}/delete', [App\Controllers\BackupController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['backup.delete']]]);

/* =====================================================================
 * USERS & ROLES
 * ===================================================================== */
$router->get('users', [App\Controllers\UserController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.view']]]);
$router->get('users/create', [App\Controllers\UserController::class, 'create'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.create']]]);
$router->post('users', [App\Controllers\UserController::class, 'store'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.create']]]);
$router->get('users/{id}/edit', [App\Controllers\UserController::class, 'edit'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.edit']]]);
$router->post('users/{id}/update', [App\Controllers\UserController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.edit']]]);
$router->post('users/{id}/delete', [App\Controllers\UserController::class, 'destroy'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['users.delete']]]);
$router->get('roles', [App\Controllers\RoleController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['roles.view']]]);
$router->get('roles/{id}', [App\Controllers\RoleController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['roles.view']]]);
$router->post('roles/{id}/permissions', [App\Controllers\RoleController::class, 'updatePermissions'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['roles.manage']]]);

/* =====================================================================
 * PROFILE
 * ===================================================================== */
$router->get('profile', [App\Controllers\ProfileController::class, 'show'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['profile.view']]]);
$router->post('profile', [App\Controllers\ProfileController::class, 'update'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['profile.edit']]]);

/* =====================================================================
 * SEARCH
 * ===================================================================== */
$router->get('search', [App\Controllers\SearchController::class, 'index'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['search.global']]]);
$router->get('search/api', [App\Controllers\SearchController::class, 'api'], [['class' => AuthMiddleware::class, 'method' => 'permission', 'args' => ['search.global']]]);

/* =====================================================================
 * STORED FILES (served from storage/uploads, outside the web root)
 * ===================================================================== */
$router->get('uploads/{splat}', [App\Controllers\FileController::class, 'serve'], [AuthMiddleware::class]);

/* =====================================================================
 * HOME
 * ===================================================================== */
$router->get('', [App\Controllers\HomeController::class, 'index']);

return $router;