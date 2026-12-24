<?php /** @var array $certificates */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Certificates</h1>
            <p class="text-sm text-slate-500">Issued completion certificates.</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <?php if (can('certificates.generate')) { ?>
        <a href="<?= e(url('certificates/template/preview')) ?>" class="btn btn-secondary">Preview &amp; export</a>
        <?php } ?>
        <?php if (can('certificates.issue')) { ?>
        <a href="<?= e(url('certificates/issue')) ?>" class="btn btn-primary"><i class="fa-solid fa-award"></i> Issue Certificate</a>
        <?php } ?>
        </div>
    </div>

    <div class="card p-0">
        <?php if (!$certificates) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-award"></i></div><p class="mt-3 font-semibold text-navy">No certificates issued</p><p class="text-sm text-slate-500">Issue a certificate to a completed student.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Certificate No.</th><th>Student</th><th>Course</th><th>Issued On</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($certificates as $c) { ?>
                <tr>
                    <td class="font-semibold text-brand"><?= e($c['certificate_number']) ?></td>
                    <td><span class="font-semibold text-navy"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($c['student_id']) ?></span></td>
                    <td class="text-slate-600"><?= e($c['course'] ?? '—') ?></td>
                    <td class="text-slate-600"><?= e(fmt_date($c['issue_date'])) ?></td>
                    <td class="text-right">
                        <a href="<?= e(url('certificates/' . $c['id'] . '/pdf')) ?>"  class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                        <a href="<?= e(url('certificates/' . $c['id'] . '/pdf?format=png')) ?>" class="btn btn-secondary btn-sm">PNG</a>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>