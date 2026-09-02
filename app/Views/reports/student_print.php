<?php
/** @var array $student @var array $metrics @var array $attendance @var array $progressSummary @var array $assessmentSummary @var array $comments */
$company = (string) (\App\Models\Setting::get('brand.company_name', 'S&I IT Partners') ?: 'S&I IT Partners');
$name = \App\Models\Student::fullName($student);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Student Report — <?= e($name) ?></title>
<style>
@page { margin: 24px 28px; }
body { font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #0B1F33; font-size: 13px; }
.head { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #027DC3; padding-bottom: 14px; }
.logo { height: 46px; }
h1 { font-size: 20px; margin: 0; color: #027DC3; }
h2 { font-size: 15px; margin: 22px 0 8px 0; color: #027DC3; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; }
.muted { color: #64748B; font-size: 12px; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td { border: 1px solid #E2E8F0; padding: 6px 8px; text-align: left; font-size: 12px; }
th { background: #F1F5F9; }
.kpis { display: flex; gap: 12px; margin-top: 14px; }
.kpi { flex: 1; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; }
.kpi .n { font-size: 18px; font-weight: 700; color: #027DC3; }
.kpi .l { font-size: 10px; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; }
.grid2 { display: flex; gap: 16px; }
.grid2 > div { flex: 1; }
.badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
.bg-green { background: #DCFCE7; color: #166534; }
.bg-red { background: #FEE2E2; color: #991B1B; }
.bg-amber { background: #FEF3C7; color: #92400E; }
.bg-blue { background: #DBEAFE; color: #1D4ED8; }
@media print { .noprint { display: none; } }
</style>
</head>
<body>
<div class="noprint" style="margin-bottom:14px">
    <button onclick="window.print()" style="background:#027DC3;color:#fff;border:0;padding:8px 16px;border-radius:8px;cursor:pointer;font-weight:600">Print / Save PDF</button>
</div>

<div class="head">
    <div>
        <h1><?= e($company) ?></h1>
        <div class="muted">SIWES Internship Report</div>
    </div>
    <div class="muted" style="text-align:right">Generated <?= e(date('j F Y')) ?><br><?= e($student['student_id']) ?></div>
</div>

<h2>Student Information</h2>
<div class="grid2">
    <div>
        <p><strong><?= e($name) ?></strong></p>
        <p class="muted">Gender: <?= e(ucfirst($student['gender'] ?? '—')) ?> • DOB: <?= e(fmt_date($student['date_of_birth'])) ?></p>
        <p class="muted">Phone: <?= e($student['phone'] ?? '—') ?> • Email: <?= e($student['email'] ?? '—') ?></p>
    </div>
    <div>
        <p class="muted">Institution: <strong><?= e($student['institution'] ?? '—') ?></strong></p>
        <p class="muted">Department: <?= e($student['department'] ?? '—') ?> • Course: <?= e($student['course'] ?? '—') ?></p>
        <p class="muted">Matric No: <?= e($student['matric_no'] ?? '—') ?> • Level: <?= e($student['level'] ?? '—') ?></p>
    </div>
</div>

<div class="kpis">
    <div class="kpi"><div class="n"><?= $metrics['total_days'] ?>d</div><div class="l">Program Days</div></div>
    <div class="kpi"><div class="n"><?= $attendance['percentage'] ?>%</div><div class="l">Attendance</div></div>
    <div class="kpi"><div class="n"><?= $progressSummary['percentage'] ?>%</div><div class="l">Progress</div></div>
    <div class="kpi"><div class="n"><?= $assessmentSummary['average'] ?>%</div><div class="l">Avg Score</div></div>
    <div class="kpi"><div class="n"><?= e(ucwords(str_replace('_',' ',$student['training_status']))) ?></div><div class="l">Status</div></div>
</div>

<h2>Placement Summary</h2>
<p class="muted">Training period: <strong><?= e(fmt_date($student['siwes_start_date'])) ?> — <?= e(fmt_date($student['siwes_end_date'])) ?></strong>
&nbsp;•&nbsp; Batch: <strong><?= e($student['batch_name'] ?? '—') ?></strong>
&nbsp;•&nbsp; Manager: <strong><?= e($student['manager_name'] ?? '—') ?></strong></p>

<div class="grid2">
    <div>
        <h2>Attendance Breakdown</h2>
        <p class="muted">Present: <?= $attendance['present'] ?> • Late: <?= $attendance['late'] ?> • Absent: <?= $attendance['absent'] ?> • Excused: <?= $attendance['excused'] ?></p>
    </div>
    <div>
        <h2>Curriculum Progress</h2>
        <p class="muted">Completed topics: <?= $progressSummary['completed'] ?> / <?= $progressSummary['total_topics'] ?> • In progress: <?= $progressSummary['in_progress'] ?></p>
    </div>
</div>

<h2>Manager Comments</h2>
<?php if (!$comments) { ?><p class="muted">No comments recorded.</p><?php } ?>
<?php foreach ($comments as $c) { ?>
<div style="border-left:3px solid #027DC3;padding-left:10px;margin:8px 0">
    <p><?= e($c['comment']) ?></p>
    <p class="muted">— <?= e($c['manager_name'] ?? 'Manager') ?> • <?= e(fmt_date($c['created_at'])) ?></p>
</div>
<?php } ?>

<p style="margin-top:34px;border-top:1px solid #E2E8F0;padding-top:10px;text-align:center" class="muted"><?= e($company) ?> — SIWES Training Management System • Confidential</p>
</body>
</html>