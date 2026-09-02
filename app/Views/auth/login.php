<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$tagline = Setting::get('app.tagline', 'SIWES Training Management System');
?>
<div>
    <div class="rounded-3xl bg-white p-8 shadow-card ring-1 ring-slate-100 lg:p-10">
        <div class="mb-8 flex items-center gap-4">
            <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners"
                 class="h-16 w-16 rounded-2xl bg-slate-50 object-contain p-1 ring-1 ring-slate-200">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-navy">Welcome back</h1>
                <p class="text-sm text-slate-500">Sign in to your <?= e($appName) ?> account.</p>
            </div>
        </div>

        <form method="POST" action="<?= e(url('login')) ?>" class="space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="login" class="mb-1.5 block text-sm font-semibold text-navy">Email or Username</label>
                <div class="relative">
                    <i class="fa-solid fa-envelope pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="login" name="login" required autofocus autocomplete="username"
                           placeholder="you@example.com"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="password" class="block text-sm font-semibold text-navy">Password</label>
                    <a href="<?= e(url('forgot-password')) ?>" class="text-xs font-semibold text-brand hover:underline">Forgot password?</a>
                </div>
                <div class="relative">
                    <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-12 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
                    <button type="button" data-toggle-password aria-label="Toggle password"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-navy">
                            <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1"
                       class="h-4 w-4 rounded border-slate-300 text-brand accent-brand">
                Remember me
            </label>

            <button type="submit"
                    class="group relative flex w-full items-center justify-center gap-2 rounded-xl bg-brand py-3 text-sm font-bold text-white shadow-card transition hover:bg-brand-600 active:scale-[0.99]">
                <i class="fa-solid fa-right-to-bracket transition group-hover:translate-x-0.5"></i>
                Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400">
            <?= e($tagline) ?>
        </p>
    </div>
</div>