<?php
/** @var array $student @var array $metrics @var array $attendance @var array $attendanceRows @var array $progressSummary @var array $progressRows @var array $assessmentSummary @var array $assessmentRows @var array $comments @var array $timetable @var array $timeline */
$photo = $student['photo'] ? BASE_URL . '/' . $student['photo'] : null;
$attPct = (int) ($attendance['percentage'] ?? 0);
$progPct = (int) ($progressSummary['percentage'] ?? 0);
$avg = (int) ($assessmentSummary['average'] ?? 0);
?>
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Student Profile</h1>
            <p class="text-sm text-slate-500"><?= e($student['student_id']) ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if (can('students.edit')) { ?>
            <a href="<?= e(url('students/' . $student['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <?php } ?>
            <?php if (can('students.assign')) { ?>
            <a href="<?= e(url('students/' . $student['id'] . '/assign')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-user-plus"></i> Assign</a>
            <?php } ?>
            <?php if (can('reports.export')) { ?>
            <a href="<?= e(url('reports/student/' . $student['id'] . '/print')) ?>" target="_blank" class="btn btn-secondary btn-sm"><i class="fa-solid fa-print"></i> Report</a>
            <?php } ?>
        </div>
    </div>

    <!-- Profile card -->
    <div class="card flex flex-col gap-6 md:flex-row md:items-center">
        <div class="flex shrink-0 items-center justify-center">
            <?php if ($photo) { ?>
            <img src="<?= e($photo) ?>" alt="Profile photo" class="h-28 w-28 rounded-3xl object-cover ring-4 ring-brand-50">
            <?php } else { ?>
            <div class="flex h-28 w-28 items-center justify-center rounded-3xl bg-gradient-to-br from-brand to-light text-4xl font-extrabold text-white"><?= e(strtoupper(substr($student['first_name'],0,1) . substr($student['last_name'],0,1))) ?></div>
            <?php } ?>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-2xl font-extrabold text-navy"><?= e($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']) ?></h2>
                <span class="badge <?= e(status_badge($student['training_status'])) ?>"><?= e(ucwords(str_replace('_', ' ', $student['training_status']))) ?></span>
            </div>
            <p class="mt-1 text-sm text-slate-500"><?= e($student['course']) ?> • <?= e($student['institution']) ?></p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div><p class="text-xs text-slate-400">Manager</p><p class="text-sm font-semibold text-navy"><?= e($student['manager_name'] ?? '—') ?></p></div>
                <div><p class="text-xs text-slate-400">Batch</p><p class="text-sm font-semibold text-navy"><?= e($student['batch_name'] ?? '—') ?></p></div>
                <div><p class="text-xs text-slate-400">Training Period</p><p class="text-sm font-semibold text-navy"><?= e(fmt_date($student['siwes_start_date'])) ?> → <?= e(fmt_date($student['siwes_end_date'])) ?></p></div>
            </div>
        </div>
        <div class="grid shrink-0 grid-cols-2 gap-3 md:grid-cols-1">
            <div class="rounded-2xl bg-slate-50 p-4 text-center">
                <p class="text-xl font-extrabold text-brand"><?= $attPct ?>%</p>
                <p class="text-[11px] font-semibold text-slate-500">Attendance</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 text-center">
                <p class="text-xl font-extrabold text-brand"><?= $progPct ?>%</p>
                <p class="text-[11px] font-semibold text-slate-500">Progress</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 text-center">
                <p class="text-xl font-extrabold text-brand"><?= $avg ?>%</p>
                <p class="text-[11px] font-semibold text-slate-500">Avg Score</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 text-center">
                <p class="text-xl font-extrabold text-navy"><?= (int) $metrics['remaining_days'] ?></p>
                <p class="text-[11px] font-semibold text-slate-500">Days Left</p>
            </div>
        </div>
    </div>

    <!-- Info row -->
    <div class="grid gap-4 md:grid-cols-3">
        <div class="card"><p class="text-xs font-bold uppercase tracking-wide text-slate-400 mb-2">Contact</p>
            <ul class="space-y-1.5 text-sm text-slate-600">
                <li><i class="fa-solid fa-phone mr-2 text-brand/60"></i><?= e($student['phone'] ?? '—') ?></li>
                <li><i class="fa-solid fa-envelope mr-2 text-brand/60"></i><?= e($student['email'] ?? '—') ?></li>
                <li><i class="fa-solid fa-location-dot mr-2 text-brand/60"></i><?= e($student['address'] ?? '—') ?></li>
            </ul>
        </div>
        <div class="card"><p class="text-xs font-bold uppercase tracking-wide text-slate-400 mb-2">Academic</p>
            <ul class="space-y-1.5 text-sm text-slate-600">
                <li><span class="font-semibold text-navy">Level:</span> <?= e($student['level'] ?? '—') ?></li>
                <li><span class="font-semibold text-navy">Matric:</span> <?= e($student['matric_no'] ?? '—') ?></li>
                <li><span class="font-semibold text-navy">Department:</span> <?= e($student['department'] ?? '—') ?></li>
            </ul>
        </div>
        <div class="card"><p class="text-xs font-bold uppercase tracking-wide text-slate-400 mb-2">Training Duration</p>
            <div class="flex items-center justify-between text-sm">
                <span class="font-semibold text-navy"><?= (int) $metrics['completion_pct'] ?>%</span>
                <span class="text-xs text-slate-400">Day <?= (int) $metrics['elapsed_days'] ?> of <?= (int) $metrics['total_days'] ?></span>
            </div>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-brand to-light" style="width:<?= (int) $metrics['completion_pct'] ?>%"></div>
            </div>
            <p class="mt-2 text-xs text-slate-500"><?= (int) $metrics['remaining_days'] ?> days remaining</p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="card p-0" data-tabs>
        <div class="flex flex-wrap gap-1 border-b border-slate-100 px-4 pt-3" role="tablist">
            <?php $tabs = ['overview' => 'Overview', 'attendance' => 'Attendance', 'timetable' => 'Timetable', 'curriculum' => 'Curriculum', 'progress' => 'Progress', 'assessments' => 'Assessments', 'comments' => 'Comments', 'timeline' => 'Timeline']; ?>
            <?php foreach ($tabs as $key => $label) { ?>
            <button type="button" role="tab" data-tab="<?= $key ?>" aria-controls="tab-<?= $key ?>"
                    aria-selected="<?= $key === 'overview' ? 'true' : 'false' ?>"
                    class="-mb-px border-b-2 px-3 py-2.5 text-sm font-semibold transition <?= $key === 'overview' ? 'border-brand text-brand' : 'border-transparent text-slate-500 hover:text-navy' ?>">
                <?= e($label) ?>
            </button>
            <?php } ?>
        </div>

        <!-- Overview tab -->
        <div id="tab-overview" role="tabpanel" class="p-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <h3 class="mb-3 font-bold text-navy">Emergency Contact</h3>
                    <?php if ($student['emergency_contact']) { ?>
                    <p class="text-sm text-slate-600"><span class="font-semibold"><?= e($student['emergency_contact']) ?></span> — <?= e($student['emergency_phone'] ?? '') ?></p>
                    <?php } else { ?>
                    <p class="text-sm text-slate-400">No emergency contact recorded.</p>
                    <?php } ?>
                    <?php if ($student['notes']) { ?>
                    <h3 class="mt-6 mb-3 font-bold text-navy">Notes</h3>
                    <p class="text-sm text-slate-600"><?= e($student['notes']) ?></p>
                    <?php } ?>
                    <h3 class="mt-6 mb-3 font-bold text-navy">Documents</h3>
                    <?php $docs = \App\Database::fetchAll('SELECT * FROM student_documents WHERE student_id = ? ORDER BY id DESC', [$student['id']]); ?>
                    <?php if (!$docs) { ?>
                    <p class="text-sm text-slate-400">No documents uploaded.</p>
                    <?php } else { foreach ($docs as $d) { ?>
                    <div class="flex items-center justify-between gap-2 py-1.5">
                        <a href="<?= e(BASE_URL . '/' . $d['file_path']) ?>" target="_blank" class="flex items-center gap-2 text-sm text-brand hover:underline"><i class="fa-solid fa-file"></i> <?= e($d['doc_name']) ?></a>
                        <?php if (can('students.edit')) { ?>
                        <form method="POST" action="<?= e(url('students/documents/' . $d['id'] . '/delete')) ?>" class="inline" onsubmit="return confirm('Delete this document?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-xs text-red-600 hover:underline" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        <?php } ?>
                    </div>
                    <?php } } ?>
                    <?php if (can('students.edit')) { ?>
                    <details class="mt-3 rounded-lg border border-slate-200 p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-brand">Upload document</summary>
                        <form method="POST" action="<?= e(url('students/' . $student['id'] . '/documents/upload')) ?>" enctype="multipart/form-data" class="mt-3 space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="label" for="doc_name">Document Name</label>
                                <input type="text" id="doc_name" name="doc_name" required class="input">
                            </div>
                            <div>
                                <label class="label" for="document">File (PDF, Word, Excel, CSV, TXT — max 5MB)</label>
                                <input type="file" id="document" name="document" required class="input">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-upload"></i> Upload</button>
                        </form>
                    </details>
                    <?php } ?>
                </div>
                <div>
                    <h3 class="mb-3 font-bold text-navy">Performance at a Glance</h3>
                    <div class="space-y-3">
                        <div>
                            <div class="mb-1 flex justify-between text-sm"><span class="text-slate-500">Attendance</span><span class="font-bold text-navy"><?= $attPct ?>%</span></div>
                            <div class="h-2 rounded-full bg-slate-100"><div class="h-full rounded-full bg-green-500" style="width:<?= $attPct ?>%"></div></div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm"><span class="text-slate-500">Training Progress</span><span class="font-bold text-navy"><?= $progPct ?>%</span></div>
                            <div class="h-2 rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= $progPct ?>%"></div></div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm"><span class="text-slate-500">Average Score</span><span class="font-bold text-navy"><?= $avg ?>%</span></div>
                            <div class="h-2 rounded-full bg-slate-100"><div class="h-full rounded-full bg-violet-500" style="width:<?= $avg ?>%"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance tab -->
        <div id="tab-attendance" role="tabpanel" class="p-6 hidden">
            <div class="mb-4 grid grid-cols-4 gap-3">
                <?php foreach (['present' => 'green', 'absent' => 'red', 'late' => 'amber', 'excused' => 'slate'] as $k => $c) { ?>
                <div class="rounded-2xl bg-slate-50 p-3 text-center"><p class="text-xl font-extrabold text-<?= $c ?>-600"><?= (int) $attendance[$k] ?></p><p class="text-xs font-semibold capitalize text-slate-500"><?= $k ?></p></div>
                <?php } ?>
            </div>
            <div class="table-wrap" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Date</th><th>Time In</th><th>Time Out</th><th>Hours</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$attendanceRows) { ?><tr><td colspan="5" class="py-8 text-center text-slate-400">No attendance records yet.</td></tr><?php } ?>
                    <?php foreach ($attendanceRows as $a) { ?>
                    <tr>
                        <td><?= e(fmt_date($a['attendance_date'])) ?></td>
                        <td><?= e($a['time_in'] ? date('g:i A', strtotime($a['time_in'])) : '—') ?></td>
                        <td><?= e($a['time_out'] ? date('g:i A', strtotime($a['time_out'])) : '—') ?></td>
                        <td><?= e((string) $a['total_hours']) ?></td>
                        <td><span class="badge <?= e(status_badge($a['status'])) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Timetable tab -->
        <div id="tab-timetable" role="tabpanel" class="p-6 hidden">
            <div class="table-wrap" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Week</th><th>Day</th><th>Time</th><th>Subject</th><th>Type</th></tr></thead>
                    <tbody>
                    <?php if (!$timetable) { ?><tr><td colspan="5" class="py-8 text-center text-slate-400">No timetable entries for this batch.</td></tr><?php } ?>
                    <?php foreach ($timetable as $t) { ?>
                    <tr>
                        <td>Week <?= (int) $t['week'] ?></td>
                        <td><?= e($t['day']) ?></td>
                        <td><?= e(date('g:i A', strtotime($t['start_time']))) ?> – <?= e(date('g:i A', strtotime($t['end_time']))) ?></td>
                        <td><?= e($t['subject']) ?></td>
                        <td><span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('/',' / ',$t['training_type']))) ?></span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Curriculum tab -->
        <div id="tab-curriculum" role="tabpanel" class="p-6 hidden">
            <h3 class="mb-4 font-bold text-navy">Training Curriculum</h3>
            <?php $subjects = \App\Models\Curriculum::subjects(); ?>
            <div class="grid gap-4 md:grid-cols-2">
                <?php foreach ($subjects as $subj) { ?>
                <div class="rounded-2xl border border-slate-100 p-4">
                    <div class="flex items-center gap-3">
                        <span class="stat-icon" style="background:<?= e($subj['color']) ?>15;color:<?= e($subj['color']) ?>"><i class="fa-solid <?= e($subj['icon']) ?>"></i></span>
                        <div><p class="font-bold text-navy"><?= e($subj['name']) ?></p><p class="text-xs text-slate-400"><?= (int) $subj['module_count'] ?> modules • <?= (int) $subj['topic_count'] ?> topics</p></div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>

        <!-- Progress tab -->
        <div id="tab-progress" role="tabpanel" class="p-6 hidden">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-bold text-navy">Overall Progress</h3>
                <span class="badge bg-brand-50 text-brand"><?= $progPct ?>% complete</span>
            </div>
            <div class="mb-4 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-brand to-light" style="width:<?= $progPct ?>%"></div>
            </div>
            <div class="table-wrap" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Subject</th><th>Topic</th><th>Week</th><th>Status</th><th>Score</th></tr></thead>
                    <tbody>
                    <?php if (!$progressRows) { ?><tr><td colspan="5" class="py-8 text-center text-slate-400">No progress recorded yet.</td></tr><?php } ?>
                    <?php foreach ($progressRows as $p) { ?>
                    <tr>
                        <td><?= e($p['subject_name']) ?></td>
                        <td><?= e($p['topic_name'] ?? '—') ?></td>
                        <td>Week <?= (int) $p['week'] ?></td>
                        <td><span class="badge <?= e(status_badge($p['progress_status'])) ?>"><?= e(ucwords(str_replace('_', ' ', $p['progress_status']))) ?></span></td>
                        <td><?= $p['score'] !== null ? e((string) $p['score']) : '—' ?></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Assessments tab -->
        <div id="tab-assessments" role="tabpanel" class="p-6 hidden">
            <div class="mb-4 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-slate-50 p-4 text-center"><p class="text-2xl font-extrabold text-brand"><?= $avg ?>%</p><p class="text-xs font-semibold text-slate-500">Average Score</p></div>
                <div class="rounded-2xl bg-slate-50 p-4 text-center"><p class="text-2xl font-extrabold text-navy"><?= (int) $assessmentSummary['count'] ?></p><p class="text-xs font-semibold text-slate-500">Assessments</p></div>
            </div>
            <div class="table-wrap" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Assessment</th><th>Subject</th><th>Type</th><th>Score</th><th>Percentage</th><th>Grade</th></tr></thead>
                    <tbody>
                    <?php if (!$assessmentRows) { ?><tr><td colspan="6" class="py-8 text-center text-slate-400">No assessment results yet.</td></tr><?php } ?>
                    <?php foreach ($assessmentRows as $ar) { ?>
                    <tr>
                        <td class="font-semibold text-navy"><?= e($ar['title']) ?></td>
                        <td><?= e($ar['subject_name']) ?></td>
                        <td><span class="badge bg-slate-100 text-slate-600"><?= e(ucwords(str_replace('_', ' ', $ar['assessment_type']))) ?></span></td>
                        <td><?= e((string) $ar['score']) ?></td>
                        <td><?= e((string) $ar['percentage']) ?>%</td>
                        <td><span class="badge <?= in_array($ar['grade'], ['A','B','C']) ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= e($ar['grade']) ?></span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Comments tab -->
        <div id="tab-comments" role="tabpanel" class="p-6 hidden">
            <?php if (!$comments) { ?>
            <p class="py-8 text-center text-sm text-slate-400">No comments yet.</p>
            <?php } else { ?>
            <div class="space-y-3">
                <?php foreach ($comments as $c) { ?>
                <div class="rounded-2xl border border-slate-100 p-4">
                    <div class="mb-1 flex items-center justify-between">
                        <p class="text-sm font-bold text-navy"><?= e($c['manager_name'] ?? 'System') ?></p>
                        <div class="flex gap-2">
                            <span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('_', ' ', $c['comment_type']))) ?></span>
                            <span class="badge bg-slate-100 text-slate-500"><?= e(ucwords($c['category'])) ?></span>
                        </div>
                    </div>
                    <p class="text-sm text-slate-600"><?= e($c['comment']) ?></p>
                    <p class="mt-1 text-xs text-slate-400"><?= e(fmt_date($c['comment_date'])) ?></p>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>

        <!-- Timeline tab -->
        <div id="tab-timeline" role="tabpanel" class="p-6 hidden">
            <?php if (!$timeline) { ?>
            <p class="py-8 text-center text-sm text-slate-400">No activity recorded yet.</p>
            <?php } else { ?>
            <ol class="relative ml-3 space-y-6 border-l-2 border-slate-100">
                <?php foreach ($timeline as $item) { ?>
                <li class="ml-6">
                    <span class="absolute -left-[9px] flex h-4 w-4 items-center justify-center rounded-full bg-slate-200"></span>
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg <?= e($item['color']) ?> text-white"><i class="fa-solid <?= e($item['icon']) ?>"></i></span>
                        <div>
                            <p class="text-sm font-semibold text-navy"><?= e($item['text']) ?></p>
                            <p class="text-xs text-slate-400"><?= e(time_ago($item['date'])) ?></p>
                        </div>
                    </div>
                </li>
                <?php } ?>
            </ol>
            <?php } ?>
        </div>
    </div>
</div>