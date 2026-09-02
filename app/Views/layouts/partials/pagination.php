<?php
/** @var array $pagination */
if (($pagination['pages'] ?? 1) <= 1) return;
$build = array_filter($_GET);
?>
<nav class="flex flex-col items-center justify-between gap-3 px-4 py-3 sm:flex-row">
    <p class="text-xs text-slate-500">
        Showing <span class="font-semibold"><?= (int) ($pagination['from'] ?? 0) ?>–<?= (int) ($pagination['to'] ?? 0) ?></span>
        of <span class="font-semibold"><?= (int) ($pagination['total'] ?? 0) ?></span> records
    </p>
    <div class="flex items-center gap-1">
        <?php if ($pagination['page'] > 1) { ?>
        <a href="?<?= e(http_build_query(array_replace($build, ['page' => $pagination['page'] - 1]))) ?>"
           class="btn btn-secondary btn-sm px-2.5">Prev</a>
        <?php } ?>
        <?php $start = max(1, $pagination['page'] - 2); $end = min($pagination['pages'], $pagination['page'] + 2); ?>
        <?php for ($p = $start; $p <= $end; $p++) { ?>
        <a href="?<?= e(http_build_query(array_replace($build, ['page' => $p]))) ?>"
           class="<?= $p === $pagination['page'] ? 'bg-brand text-white' : 'text-slate-600 hover:bg-slate-100' ?> rounded-lg px-3 py-1.5 text-xs font-semibold"><?= $p ?></a>
        <?php } ?>
        <?php if ($end < $pagination['pages']) { ?><span class="px-1 text-xs text-slate-400">…</span><a href="?<?= e(http_build_query(array_replace($build, ['page' => $pagination['pages']]))) ?>" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100"><?= $pagination['pages'] ?></a><?php } ?>
        <?php if ($pagination['page'] < $pagination['pages']) { ?>
        <a href="?<?= e(http_build_query(array_replace($build, ['page' => $pagination['page'] + 1]))) ?>"
           class="btn btn-secondary btn-sm px-2.5">Next</a>
        <?php } ?>
    </div>
</nav>