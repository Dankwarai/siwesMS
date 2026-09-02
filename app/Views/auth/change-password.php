<?php use App\Models\Setting; $appName = Setting::get('app.name', 'S&I IT Partners'); $forced = ($_GET['forced'] ?? '') === '1'; ?>
<div class="mx-auto max-w-xl">
    <div class="card">
        <div class="mb-6">
            <h1 class="text-xl font-extrabold text-navy">Change Password</h1>
            <p class="text-sm text-slate-500"><?= $forced ? 'You must set a new password before you can continue.' : 'Update the password used to sign in to your account.' ?></p>
        </div>
        <?php if ($forced): ?>
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                For your account security, a temporary password was generated on your behalf. Please set a new password now.
            </div>
        <?php endif; ?>
        <form method="POST" action="<?= e(url('change-password')) ?>" class="space-y-5">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="current_password">Current Password</label>
                <div class="relative">
                    <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" id="current_password" name="current_password" required class="input pl-11">
                </div>
            </div>
            <div>
                <label class="label" for="password">New Password</label>
                <div class="relative">
                    <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" id="password" name="password" required minlength="8" class="input pl-11">
                </div>
                <p class="mt-1 text-xs text-slate-400">Minimum <?= e((string) \App\Models\Setting::get('security.password_min_length', 8)) ?> characters.</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirm New Password</label>
                <div class="relative">
                    <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation" required class="input pl-11">
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-key"></i> Update Password</button>
                <?php if (!$forced): ?>
                    <a href="<?= e(url('dashboard')) ?>" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>