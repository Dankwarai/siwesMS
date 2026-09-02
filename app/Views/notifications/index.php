<?php /** @var array $notifications */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Notifications</h1>
            <p class="text-sm text-slate-500">Your recent updates and alerts.</p>
        </div>
        <form method="POST" action="<?= e(url('notifications/read-all')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fa-solid fa-check-double"></i> Mark All Read</button>
        </form>
    </div>

    <div class="space-y-3">
        <?php if (!$notifications) { ?>
        <div class="card empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-regular fa-bell"></i></div><p class="mt-3 font-semibold text-navy">No notifications</p><p class="text-sm text-slate-500">You're all caught up.</p></div>
        <?php } ?>
        <?php foreach ($notifications as $n) { ?>
        <div class="card <?= $n['is_read'] ? 'opacity-60' : '' ?>">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <?php if (!$n['is_read']) { ?><span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-brand"></span><?php } ?>
                    <div>
                        <p class="font-semibold text-navy"><?= e($n['title']) ?></p>
                        <?php if ($n['message']) { ?><p class="text-sm text-slate-500"><?= e($n['message']) ?></p><?php } ?>
                        <p class="mt-1 text-xs text-slate-400"><?= e(time_ago($n['created_at'])) ?></p>
                    </div>
                </div>
                <?php if (!$n['is_read']) { ?>
                <form method="POST" action="<?= e(url('notifications/read/' . $n['id'])) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-brand-50 hover:text-brand" title="Mark read"><i class="fa-solid fa-check"></i></button>
                </form>
                <?php } ?>
            </div>
        </div>
        <?php } ?>
    </div>
</div>