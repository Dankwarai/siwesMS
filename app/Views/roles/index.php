<?php /** @var array $roles */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Roles & Permissions</h1>
            <p class="text-sm text-slate-500">Manage user roles and their access levels.</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($roles as $r) { ?>
        <a href="<?= e(url('roles/' . $r['id'])) ?>" class="card card-hover">
            <div class="flex items-center justify-between">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand"><i class="fa-solid fa-shield-halved"></i></span>
                <span class="badge bg-slate-100 text-slate-600"><?= (int) $r['user_count'] ?> users</span>
            </div>
            <h3 class="mt-3 font-bold text-navy"><?= e(ucwords($r['name'])) ?></h3>
            <p class="mt-1 text-xs text-slate-500"><?= e($r['description'] ?? '—') ?></p>
            <p class="mt-3 text-sm font-semibold text-brand">Manage permissions <i class="fa-solid fa-arrow-right"></i></p>
        </a>
        <?php } ?>
    </div>
</div>