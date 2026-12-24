<?php
/** @var array|null $student @var int $attTotal @var int $attPresent @var int $attPct @var int $progress @var float $avgScore @var int $daysRemaining @var array $timetable @var array $todaySessions @var array|null $nextSession @var array $recentAttendance @var array $attChart @var array $assessments @var array|null $manager @var array $documents @var array $notifications @var array $subjectProgress */
$attStatusColor = static fn (string $s): string => match (strtolower($s)) {
    'present' => '#16a34a',
    'late'    => '#f59e0b',
    'absent'  => '#dc2626',
    'excused' => '#3b82f6',
    default   => '#94a3b8',
};
$pctCls = static fn (float $p): string => $p >= 70 ? 'text-green-600' : ($p >= 50 ? 'text-amber-600' : 'text-red-600');
$badgeCls = static fn (float $p): string => $p >= 70 ? 'bg-green-100 text-green-700' : ($p >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700');
?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">My Dashboard</h1>
            <p class="text-sm text-slate-500">Your SIWES training summary.</p>
        </div>
        <a href="<?= e(url('profile')) ?>" class="btn btn-secondary"><i class="fa-solid fa-user"></i> View Profile</a>
    </div>

    <?php if (!empty($certificate)) { ?>
    <div class="card p-5 flex flex-wrap items-center justify-between gap-4">
        <div><h2 class="font-bold text-navy">Your SIWES certificate</h2>
            <p class="text-sm text-slate-500"><?= e($certificate['certificate_number']) ?></p></div>
        <a class="btn btn-primary" href="<?= e(url('my-certificates/' . $certificate['id'])) ?>"><i class="fa-solid fa-download"></i> Download PDF</a>
    </div>
    <?php } ?>
    <?php if (!$student) { ?>
    <div class="card">
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-user-slash"></i></div>
            <p class="mt-3 font-semibold text-navy">No training profile linked</p>
            <p class="text-sm text-slate-500">Please contact the administrator to link your student profile.</p>
        </div>
    </div>
    <?php } else { ?>
    <div class="card flex flex-col items-center gap-4 sm:flex-row sm:items-center">
        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand text-xl font-extrabold text-white"><?= e(strtoupper(substr($student['first_name'],0,1) . substr($student['last_name'],0,1))) ?></div>
        <div class="min-w-0 flex-1 text-center sm:text-left">
            <h2 class="truncate text-xl font-extrabold text-navy"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></h2>
            <p class="text-sm text-slate-500"><?= e($student['student_id']) ?> • <?= e($student['institution']) ?> • <?= e($student['course']) ?></p>
        </div>
        <span class="badge <?= e(status_badge($student['training_status'])) ?>"><?= e(ucwords($student['training_status'])) ?></span>
    </div>

    <?php if ($nextSession) { ?>
    <div class="card border-0 bg-brand text-white">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-50">Next Session</p>
                <h2 class="mt-1 text-xl font-extrabold"><?= e($nextSession['subject']) ?></h2>
                <p class="mt-1 text-sm text-brand-50">
                    <i class="fa-regular fa-calendar mr-1"></i><?= $nextSession['day'] === date('l') ? 'Today' : e($nextSession['day']) ?>
                    • <?= e(date('g:i A', strtotime($nextSession['start_time']))) ?> – <?= e(date('g:i A', strtotime($nextSession['end_time']))) ?>
                    <?php if ((int) $nextSession['week']) { ?>• Week <?= (int) $nextSession['week'] ?><?php } ?>
                </p>
            </div>
            <span class="badge bg-white/20 text-white"><?= e(ucwords(str_replace('/',' / ',$nextSession['training_type']))) ?></span>
        </div>
        <?php if ($todaySessions) { ?>
        <div class="mt-4 flex flex-wrap gap-2 border-t border-white/20 pt-4">
            <?php foreach ($todaySessions as $ts) { ?>
            <span class="rounded-lg bg-white/15 px-3 py-1 text-xs font-semibold"><i class="fa-regular fa-clock mr-1"></i><?= e(date('g:i A', strtotime($ts['start_time']))) ?> – <?= e($ts['subject']) ?></span>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
    <?php } ?>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card text-center">
            <p class="text-3xl font-extrabold text-brand"><span data-counter="<?= (int) $attPct ?>">0</span>%</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Attendance</p>
            <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= (int) $attPct ?>%"></div></div>
        </div>
        <div class="card text-center">
            <p class="text-3xl font-extrabold text-brand"><span data-counter="<?= (int) $progress ?>">0</span>%</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Training Progress</p>
            <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand" style="width:<?= (int) $progress ?>%"></div></div>
        </div>
        <div class="card text-center">
            <p class="text-3xl font-extrabold text-brand"><span data-counter="<?= (int) $avgScore ?>">0</span>%</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Average Score</p>
        </div>
        <div class="card text-center">
            <p class="text-3xl font-extrabold text-navy"><span data-counter="<?= (int) $daysRemaining ?>">0</span></p>
            <p class="mt-1 text-xs font-semibold text-slate-500">Days Remaining</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy"><i class="fa-solid fa-chart-column mr-2 text-brand"></i>Attendance History</h2>
                <?php if (can('attendance.view')) { ?>
                <a href="<?= e(url('attendance')) ?>" class="text-xs font-semibold text-brand hover:underline">View all</a>
                <?php } ?>
            </div>
            <?php if (!$attChart) { ?>
            <p class="py-6 text-center text-sm text-slate-400">No attendance records yet.</p>
            <?php } else { ?>
            <div class="mb-3 flex flex-wrap gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:#16a34a"></span>Present</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:#f59e0b"></span>Late</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:#dc2626"></span>Absent</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:#3b82f6"></span>Excused</span>
            </div>
            <div class="h-52"><canvas id="chart-attendance-history"></canvas></div>
            <?php } ?>
        </div>

        <div class="card">
            <h2 class="mb-4 font-bold text-navy"><i class="fa-solid fa-user-tie mr-2 text-brand"></i>My Manager</h2>
            <?php if ($manager) { ?>
            <div class="flex items-center gap-4">
                <?php if (!empty($manager['photo'])) { ?>
                <img src="<?= e(url(ltrim($manager['photo'], '/'))) ?>" alt="Manager" class="h-14 w-14 rounded-2xl object-cover ring-2 ring-brand-50">
                <?php } else { ?>
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-lg font-extrabold text-brand"><?= e(strtoupper(substr($manager['full_name'],0,1))) ?></div>
                <?php } ?>
                <div class="min-w-0">
                    <p class="truncate font-bold text-navy"><?= e($manager['full_name']) ?></p>
                    <p class="text-xs text-slate-500"><?= e($manager['department']) ?><?= $manager['specialization'] ? ' • ' . e($manager['specialization']) : '' ?></p>
                </div>
            </div>
            <div class="mt-4 space-y-2 text-sm">
                <?php if ($manager['email']) { ?>
                <a href="mailto:<?= e($manager['email']) ?>" class="flex items-center gap-2 text-slate-600 hover:text-brand"><i class="fa-regular fa-envelope w-4 text-slate-400"></i><span class="truncate"><?= e($manager['email']) ?></span></a>
                <?php } ?>
                <?php if ($manager['phone']) { ?>
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $manager['phone'])) ?>" class="flex items-center gap-2 text-slate-600 hover:text-brand"><i class="fa-solid fa-phone w-4 text-slate-400"></i><?= e($manager['phone']) ?></a>
                <?php } ?>
            </div>
            <?php } else { ?>
            <p class="py-6 text-center text-sm text-slate-400">No manager assigned yet.</p>
            <?php } ?>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy"><i class="fa-solid fa-file-signature mr-2 text-brand"></i>My Assessments</h2>
                <?php if (can('assessments.view')) { ?>
                <a href="<?= e(url('assessments')) ?>" class="text-xs font-semibold text-brand hover:underline">View all</a>
                <?php } ?>
            </div>
            <?php if (!$assessments) { ?>
            <p class="py-6 text-center text-sm text-slate-400">No assessment results yet.</p>
            <?php } else { ?>
            <div class="space-y-2">
                <?php foreach ($assessments as $a) { ?>
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand"><i class="fa-solid fa-clipboard-list"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-navy"><?= e($a['title']) ?></span>
                        <span class="block text-xs text-slate-400"><?= e($a['subject']) ?><?= $a['result_date'] ? ' • ' . e(fmt_date($a['result_date'])) : '' ?></span>
                    </span>
                    <span class="text-right">
                        <span class="block text-lg font-extrabold <?= e($pctCls((float) $a['percentage'])) ?>"><?= e(round((float) $a['percentage'])) ?>%</span>
                        <span class="badge <?= e($badgeCls((float) $a['percentage'])) ?>"><?= e($a['grade'] ?: '') ?></span>
                    </span>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>

        <div class="card">
            <h2 class="mb-4 font-bold text-navy"><i class="fa-solid fa-list-check mr-2 text-brand"></i>Progress by Subject</h2>
            <?php if (!$subjectProgress) { ?>
            <p class="py-6 text-center text-sm text-slate-400">No curriculum assigned to your batch yet.</p>
            <?php } else { ?>
            <div class="space-y-4">
                <?php foreach ($subjectProgress as $sp) { ?>
                <div>
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="font-semibold text-navy"><?= e($sp['name']) ?></span>
                        <span class="text-xs text-slate-500"><?= $sp['total'] ? (int) $sp['done'] . ' / ' . (int) $sp['total'] . ' topics' : 'No topics' ?></span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-slate-100">
                        <div class="h-full rounded-full <?= $sp['pct'] >= 70 ? 'bg-green-500' : ($sp['pct'] >= 50 ? 'bg-brand' : 'bg-amber-500') ?>" style="width:<?= (int) $sp['pct'] ?>%"></div>
                    </div>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy"><i class="fa-solid fa-calendar-check mr-2 text-brand"></i>Recent Attendance</h2>
                <?php if (can('attendance.view')) { ?>
                <a href="<?= e(url('attendance')) ?>" class="text-xs font-semibold text-brand hover:underline">View all</a>
                <?php } ?>
            </div>
            <?php if (!$recentAttendance) { ?>
            <p class="py-6 text-center text-sm text-slate-400">No attendance records yet.</p>
            <?php } else { ?>
            <div class="space-y-2">
                <?php foreach ($recentAttendance as $ra) { ?>
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand"><i class="fa-regular fa-calendar"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-navy"><?= e(fmt_date($ra['attendance_date'])) ?></span>
                        <span class="block text-xs text-slate-400">
                            <?= $ra['time_in'] ? 'In ' . e(date('g:i A', strtotime($ra['time_in']))) : '' ?><?= $ra['time_in'] && $ra['time_out'] ? ' • ' : '' ?><?= $ra['time_out'] ? 'Out ' . e(date('g:i A', strtotime($ra['time_out']))) : '' ?>
                        </span>
                    </span>
                    <span class="badge <?= e(status_badge($ra['status'])) ?>"><?= e(ucfirst($ra['status'])) ?></span>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>

        <div class="card">
            <h2 class="mb-4 font-bold text-navy"><i class="fa-solid fa-folder-open mr-2 text-brand"></i>My Documents</h2>
            <?php if (!$documents) { ?>
            <p class="py-6 text-center text-sm text-slate-400">No documents uploaded yet.</p>
            <?php } else { ?>
            <div class="space-y-2">
                <?php foreach ($documents as $doc) { ?>
                <a href="<?= e(url(ltrim($doc['file_path'], '/'))) ?>" target="_blank" class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 hover:border-brand-100 hover:bg-brand-50/40">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand"><i class="fa-regular fa-file-lines"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-navy"><?= e($doc['doc_name']) ?></span>
                        <span class="block text-xs text-slate-400"><?= e($doc['doc_type'] ?: 'Document') ?> • <?= e(fmt_date($doc['created_at'])) ?></span>
                    </span>
                    <span class="text-brand"><i class="fa-solid fa-download"></i></span>
                </a>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </div>

    <?php if ($comments) { ?>
    <div class="card">
        <h2 class="mb-4 font-bold text-navy"><i class="fa-regular fa-comment mr-2 text-brand"></i>Comments From Staff</h2>
        <div class="space-y-2">
            <?php foreach ($comments as $c) { ?>
            <div class="rounded-xl border border-slate-100 p-3">
                <p class="text-sm text-slate-600"><?= e($c['comment']) ?></p>
                <p class="mt-1 text-xs text-slate-400"><?= e($c['manager_name'] ?? 'Staff') ?> • <?= e(fmt_date($c['comment_date'])) ?></p>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>

    <div class="card">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-navy"><i class="fa-regular fa-bell mr-2 text-brand"></i>Notifications</h2>
            <?php if (can('notifications.view')) { ?>
            <a href="<?= e(url('notifications')) ?>" class="text-xs font-semibold text-brand hover:underline">View all</a>
            <?php } ?>
        </div>
        <?php if (!$notifications) { ?>
        <p class="py-6 text-center text-sm text-slate-400">No notifications yet.</p>
        <?php } else { ?>
        <div class="space-y-2">
            <?php foreach ($notifications as $n) { ?>
            <div class="flex items-start gap-3 rounded-xl border border-slate-100 p-3 <?= $n['is_read'] ? 'opacity-60' : '' ?>">
                <?php if (!$n['is_read']) { ?><span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-brand"></span><?php } else { ?><span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-slate-200"></span><?php } ?>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-navy"><?= e($n['title']) ?></p>
                    <?php if ($n['message']) { ?><p class="text-sm text-slate-500"><?= e($n['message']) ?></p><?php } ?>
                    <p class="mt-1 text-xs text-slate-400"><?= e(time_ago($n['created_at'])) ?></p>
                </div>
            </div>
        </div>
        <?php } ?>
        <?php } ?>
    </div>

    <div class="card">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-navy"><i class="fa-solid fa-calendar-days mr-2 text-brand"></i>Upcoming Timetable</h2>
            <?php if (can('timetable.view')) { ?>
            <a href="<?= e(url('timetable')) ?>" class="text-xs font-semibold text-brand hover:underline">Full timetable</a>
            <?php } ?>
        </div>
        <?php if (!$timetable) { ?>
        <p class="py-6 text-center text-sm text-slate-400">No timetable entries yet.</p>
        <?php } else { ?>
        <div class="space-y-2">
            <?php foreach ($timetable as $t) { ?>
            <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand"><i class="fa-solid <?= $t['training_type'] === 'practical' ? 'fa-wrench' : 'fa-book' ?>"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-navy"><?= e($t['subject']) ?></span>
                    <span class="block text-xs text-slate-400">Week <?= (int) $t['week'] ?> • <?= e($t['day']) ?> • <?= e(date('g:i A', strtotime($t['start_time']))) ?> – <?= e(date('g:i A', strtotime($t['end_time']))) ?></span>
                </span>
                <span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('/',' / ',$t['training_type']))) ?></span>
            </div>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>

<?php if (isset($attChart) && $attChart) { ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const labels = <?= json_encode(array_map(fn($a) => date('j M', strtotime($a['attendance_date'])), $attChart)) ?>;
    const statuses = <?= json_encode(array_map(fn($a) => ucfirst($a['status']), $attChart)) ?>;
    const colors = <?= json_encode(array_map(fn($a) => $attStatusColor($a['status']), $attChart)) ?>;
    new Chart(document.getElementById('chart-attendance-history'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Attendance',
                data: labels.map(() => 1),
                backgroundColor: colors,
                borderRadius: 6,
                maxBarThickness: 34
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: items => items.length ? labels[items[0].dataIndex] : '',
                        label: item => ' ' + statuses[item.dataIndex]
                    }
                }
            },
            scales: {
                y: { display: false, beginAtZero: true, max: 1 },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
});
</script>
<?php } ?>
