<?php
/** @var array $stats @var array $attendanceToday @var float $avgProgress @var float $avgAssessment @var float $curriculumPct @var array $chart */
?>
<div class="space-y-6">
    <!-- Page header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Dashboard</h1>
            <p class="text-sm text-slate-500">Overview of SIWES training at S&I IT Partners.</p>
        </div>
        <div class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm ring-1 ring-slate-200">
            <i class="fa-solid fa-calendar-day text-brand"></i>
            <span class="font-semibold text-navy"><?= e(date('l, F j, Y')) ?></span>
        </div>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-brand-50 text-brand"><i class="fa-solid fa-user-graduate"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['total_students'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Total Students</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-green-50 text-green-600"><i class="fa-solid fa-user-check"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['active_students'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Active Students</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-blue-100 text-brand"><i class="fa-solid fa-graduation-cap"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['completed_students'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Completed</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-amber-50 text-amber-600"><i class="fa-solid fa-user-clock"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['suspended_students'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Suspended</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-violet-50 text-violet-600"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['active_managers'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Active Managers</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-slate-100 text-navy"><i class="fa-solid fa-layer-group"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['active_batches'] ?>">0</span></p>
                <p class="text-xs font-semibold text-slate-500">Active Batches</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-sky-100 text-brand"><i class="fa-solid fa-clipboard-check"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= round($avgProgress) ?>">0</span><span class="text-sm text-slate-400">%</span></p>
                <p class="text-xs font-semibold text-slate-500">Avg Student Progress</p>
            </div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-teal-50 text-teal-600"><i class="fa-solid fa-file-pen"></i></div>
            <div>
                <p class="text-2xl font-extrabold text-navy"><span data-counter="<?= round($avgAssessment) ?>">0</span><span class="text-sm text-slate-400">%</span></p>
                <p class="text-xs font-semibold text-slate-500">Avg Assessment Score</p>
            </div>
        </div>
    </div>

    <!-- Attendance today + curriculum completion -->
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy">Today's Attendance</h2>
                <a href="<?= e(url('attendance')) ?>" class="text-xs font-semibold text-brand hover:underline">View all</a>
            </div>
            <div class="grid grid-cols-4 gap-3">
                <?php foreach (['present' => ['text-green-600', 'bg-green-50', 'fa-user-check'], 'absent' => ['text-red-500', 'bg-red-50', 'fa-user-xmark'], 'late' => ['text-amber-600', 'bg-amber-50', 'fa-user-clock'], 'excused' => ['text-slate-500', 'bg-slate-100', 'fa-user-minus']] as $key => [$color, $bg, $icon]) { ?>
                <div class="rounded-2xl <?= e($bg) ?> p-4 text-center">
                    <i class="fa-solid <?= e($icon) ?> <?= e($color) ?> text-xl"></i>
                    <p class="mt-1 text-xl font-extrabold <?= e($color) ?>"><?= (int) $attendanceToday[$key] ?></p>
                    <p class="text-[11px] font-semibold capitalize text-slate-600"><?= e($key) ?></p>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="card">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-navy">Curriculum Completion</h2>
                <span class="badge bg-brand-50 text-brand"><?= e((string) round($curriculumPct)) ?>%</span>
            </div>
            <div class="mb-2 flex items-end justify-between">
                <span class="text-3xl font-extrabold text-navy"><?= e((string) round($curriculumPct)) ?>%</span>
                <span class="text-xs text-slate-400">of topics delivered</span>
            </div>
            <div class="h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                <div class="h-full rounded-full bg-gradient-to-r from-brand to-light transition-all duration-1000" style="width: <?= (float) $curriculumPct ?>%"></div>
            </div>
            <p class="mt-4 text-xs text-slate-500">Progress is calculated from completed curriculum topics across all students.</p>
        </div>
    </div>

    <!-- Charts row 1 -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-4 font-bold text-navy">Student Enrollment</h2>
            <div class="h-64"><canvas id="chart-enrollment"></canvas></div>
        </div>
        <div class="card">
            <h2 class="mb-4 font-bold text-navy">Attendance Trend</h2>
            <div class="h-64"><canvas id="chart-attendance"></canvas></div>
        </div>
    </div>

    <!-- Charts row 2 -->
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card">
            <h2 class="mb-4 font-bold text-navy">Assessment Performance</h2>
            <div class="h-56"><canvas id="chart-assessment"></canvas></div>
        </div>
        <div class="card">
            <h2 class="mb-4 font-bold text-navy">Students by Batch</h2>
            <div class="h-56"><canvas id="chart-batch"></canvas></div>
        </div>
        <div class="card">
            <h2 class="mb-4 font-bold text-navy">Students by Manager</h2>
            <div class="h-56"><canvas id="chart-manager"></canvas></div>
        </div>
    </div>
</div>

<script>
(function () {
    var chart = <?= json_encode($chart) ?>;
    var brand = '#027DC3', light = '#76C5EE', navy = '#0B1F33';
    var palette = [brand, light, '#22c55e', '#f59e0b', '#8b5cf6', '#ef4444', '#14b8a6', '#f97316'];
    Chart.defaults.color = '#64748b';
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.borderColor = 'rgba(148,163,184,.15)';
    if (typeof chart.enrollment !== 'undefined' && document.getElementById('chart-enrollment')) {
        new Chart(document.getElementById('chart-enrollment'), {
            type: 'doughnut',
            data: {
                labels: chart.enrollment.labels,
                datasets: [{ data: chart.enrollment.data, backgroundColor: palette, borderWidth: 2, borderColor: 'white' }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } } } }
        });
    }
    if (document.getElementById('chart-attendance')) {
        new Chart(document.getElementById('chart-attendance'), {
            type: 'line',
            data: {
                labels: chart.attendance.labels,
                datasets: [
                    { label: 'Present', data: chart.attendance.present, borderColor: brand, backgroundColor: brand + '22', fill: true, tension: .4, pointRadius: 3 },
                    { label: 'Absent', data: chart.attendance.absent, borderColor: '#ef4444', backgroundColor: '#ef444422', fill: true, tension: .4, pointRadius: 3 },
                    { label: 'Late', data: chart.attendance.late, borderColor: '#f59e0b', tension: .4, pointRadius: 3 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { boxWidth: 12 } } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
    if (document.getElementById('chart-assessment')) {
        new Chart(document.getElementById('chart-assessment'), {
            type: 'bar',
            data: {
                labels: chart.assessment.labels,
                datasets: [{ label: 'Avg Score %', data: chart.assessment.data, backgroundColor: brand, borderRadius: 8, maxBarThickness: 42 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }
    if (document.getElementById('chart-batch')) {
        new Chart(document.getElementById('chart-batch'), {
            type: 'bar',
            data: { labels: chart.byBatch.labels, datasets: [{ label: 'Students', data: chart.byBatch.data, backgroundColor: [brand, light, '#14b8a6'], borderRadius: 8, maxBarThickness: 46 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
    if (document.getElementById('chart-manager')) {
        new Chart(document.getElementById('chart-manager'), {
            type: 'doughnut',
            data: { labels: chart.byManager.labels, datasets: [{ data: chart.byManager.data, backgroundColor: palette, borderWidth: 2, borderColor: 'white' }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } } } }
        });
    }
})();
</script>