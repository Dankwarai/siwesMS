<?php /** @var string $title @var string $pageTitle */ ?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e($pageTitle) ?></h1>
        <p class="text-sm text-slate-500">Generated <?= e(date('Y-m-d H:i')) ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php $baseUrlPath = rtrim((string) parse_url(BASE_URL, PHP_URL_PATH), '/'); ?>
        <?php $path = (string) ($_SERVER['REQUEST_URI'] ?? ''); $path = preg_replace('/\?.*/', '', $path); ?>
        <?php if ($baseUrlPath !== '' && str_starts_with($path, $baseUrlPath)) { $path = substr($path, strlen($baseUrlPath)); } ?>
        <?php $path = '/' . ltrim($path, '/'); ?>
        <?php $qs = $_SERVER['QUERY_STRING'] ?? ''; ?>
        <?php if (can('reports.export') && str_contains($path, 'reports/student/')) { ?>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i class="fa-solid fa-print"></i> Print</button>
        <?php } elseif (can('reports.export')) { ?>
        <?php $exportPath = rtrim($path, '/') . '/export'; ?>
        <a href="<?= e(url($exportPath . ($qs ? '?' . $qs . '&' : '?') . 'format=csv')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-csv"></i> CSV</a>
        <a href="<?= e(url($exportPath . ($qs ? '?' . $qs . '&' : '?') . 'format=xlsx')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-excel"></i> Excel</a>
        <a href="<?= e(url($exportPath . ($qs ? '?' . $qs . '&' : '?') . 'format=pdf')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <?php } ?>
    </div>
</div>