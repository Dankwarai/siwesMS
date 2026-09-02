<?php /** @var string $token */ use App\Models\Setting; $appName = Setting::get('app.name', 'S&I IT Partners'); ?>
<div class="rounded-3xl bg-white p-8 shadow-card ring-1 ring-slate-100">
    <div class="mb-6 flex items-center gap-4">
        <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners"
             class="h-14 w-14 rounded-2xl bg-slate-50 object-contain p-1 ring-1 ring-slate-200">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-navy">Set a new password</h1>
            <p class="text-sm text-slate-500">Choose a strong, unique password.</p>
        </div>
    </div>
    <form method="POST" action="<?= e(url('reset-password/' . $token)) ?>" class="space-y-5">
        <?= csrf_field() ?>
        <div>
            <label for="password" class="mb-1.5 block text-sm font-semibold text-navy">New Password</label>
            <div class="relative">
                <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="password" id="password" name="password" required autofocus
                       placeholder="Min. 8 characters"
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
            </div>
        </div>
        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-navy">Confirm Password</label>
            <div class="relative">
                <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                       placeholder="Repeat password"
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
            </div>
        </div>
        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand py-3 text-sm font-bold text-white shadow-card transition hover:bg-brand-600">
            <i class="fa-solid fa-key"></i> Update Password
        </button>
    </form>
</div>