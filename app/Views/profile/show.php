<?php /** @var array $user @var int $notifCount */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-navy">My Profile</h1>
        <p class="text-sm text-slate-500">Manage your account details and preferences.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" action="<?= e(url('profile')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="flex items-center gap-4">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-brand to-light text-xl font-bold text-white">
                <?= $user['avatar']
                    ? '<img src="' . e(\App\Services\UploadService::url($user['avatar'])) . '" alt="" class="h-16 w-16 rounded-full object-cover">'
                    : e(strtoupper(substr((string) $user['name'], 0, 1))) ?>
            </div>
            <div>
                <label class="label">Profile Photo</label>
                <input type="file" name="avatar" accept="image/*" class="input">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Full Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name', $user['name'])) ?>" class="input"></div>
            <div><label class="label">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" required value="<?= e(old('email', $user['email'])) ?>" class="input"></div>
            <div><label class="label">Username</label>
                <input value="<?= e($user['username']) ?>" class="input" disabled></div>
            <div><label class="label">Theme</label>
                <select name="theme" class="input">
                    <option value="light" <?= ($user['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                    <option value="dark" <?= ($user['theme'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark</option>
                </select></div>
        </div>
        <div class="flex items-center justify-between">
            <a href="<?= e(url('change-password')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-key"></i> Change Password</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Profile</button>
        </div>
    </form>
</div>