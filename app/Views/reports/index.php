<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-navy">Reports</h1>
        <p class="text-sm text-slate-500">Generate and export training reports.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php
        $reports = [
            ['students', 'Students', 'fa-user-graduate', 'Enrollment, status and contact data with per-student averages.'],
            ['attendance', 'Attendance', 'fa-clipboard-check', 'Daily attendance with time, hours and presence summaries.'],
            ['progress', 'Progress', 'fa-chart-line', 'Curriculum progress per student per topic with scores.'],
            ['assessments', 'Assessments', 'fa-file-pen', 'Assessment averages, pass-rates and result counts by subject.'],
            ['curriculum', 'Curriculum', 'fa-book', 'Subject/module/topic structure and coverage.'],
            ['batches', 'Batches', 'fa-layer-group', 'Batch summaries: capacity, schedule and registrations.'],
            ['completion', 'Completion', 'fa-award', 'Graduation readiness: topics done, scores and status.'],
        ];
        foreach ($reports as [$slug, $label, $icon, $desc]) { ?>
        <a href="<?= e(url('reports/' . $slug)) ?>" class="card card-hover">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand"><i class="fa-solid <?= e($icon) ?>"></i></div>
            <h3 class="mt-3 font-bold text-navy"><?= e($label) ?></h3>
            <p class="mt-1 text-xs text-slate-500"><?= e($desc) ?></p>
            <p class="mt-3 text-sm font-semibold text-brand">Open report <i class="fa-solid fa-arrow-right"></i></p>
        </a>
        <?php } ?>
    </div>
</div>