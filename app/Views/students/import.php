<?php /** @var array $batches */ ?>
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Import Students</h1>
            <p class="text-sm text-slate-500">Bulk-create students from a CSV or Excel (.xlsx) file.</p>
        </div>
        <a href="<?= e(url('students')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <?php if (!empty($_SESSION['import_errors'])): ?>
    <div class="card border border-amber-200 bg-amber-50">
        <h2 class="mb-2 font-bold text-amber-800">Skipped rows</h2>
        <ul class="max-h-64 list-inside list-disc space-y-1 overflow-y-auto text-sm text-amber-800">
            <?php foreach ($_SESSION['import_errors'] as $err) { ?>
            <li><?= e($err) ?></li>
            <?php } unset($_SESSION['import_errors']); ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="<?= e(url('students/import')) ?>" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="file">Spreadsheet File (CSV or XLSX, max 5MB)</label>
                <input type="file" id="file" name="file" accept=".csv,.xls,.xlsx,.txt" required class="input">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-file-import"></i> Import Students</button>
        </form>
    </div>

    <div class="card">
        <h2 class="mb-2 font-bold text-navy">Expected columns</h2>
        <p class="mb-3 text-sm text-slate-600">The first row must be a header. Column order does not matter (names are case-insensitive).</p>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Column</th><th>Required</th><th>Notes</th></tr></thead>
                <tbody>
                    <tr><td><code>first_name</code></td><td>Yes</td><td>Student's first name</td></tr>
                    <tr><td><code>last_name</code></td><td>Yes</td><td>Student's last name</td></tr>
                    <tr><td><code>email</code></td><td>No</td><td>If provided, creates a login (temporary password emailed)</td></tr>
                    <tr><td><code>phone</code></td><td>No</td><td></td></tr>
                    <tr><td><code>gender</code></td><td>No</td><td><code>male</code>, <code>female</code>, or <code>other</code></td></tr>
                    <tr><td><code>institution</code> / <code>department</code> / <code>course</code></td><td>No</td><td></td></tr>
                    <tr><td><code>level</code> / <code>matric_no</code></td><td>No</td><td></td></tr>
                    <tr><td><code>batch</code></td><td>No</td><td>Batch id or name</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-400">Duplicate emails and rows missing names are skipped and reported.</p>
    </div>
</div>
