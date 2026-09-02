<?php use App\Models\Setting; $appName = Setting::get('app.name', 'S&I IT Partners'); ?>
<div class="rounded-3xl bg-white p-8 shadow-card ring-1 ring-slate-100">
    <div class="mb-6 flex items-center gap-4">
        <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners"
             class="h-14 w-14 rounded-2xl bg-slate-50 object-contain p-1 ring-1 ring-slate-200">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-navy">Reset your password</h1>
            <p class="text-sm text-slate-500">Enter your account email to receive a reset link.</p>
        </div>
    </div>
    <form method="POST" action="<?= e(url('forgot-password')) ?>" class="space-y-5">
        <?= csrf_field() ?>
        <div>
            <label for="email" class="mb-1.5 block text-sm font-semibold text-navy">Email Address</label>
            <div class="relative">
                <i class="fa-solid fa-envelope pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="email" id="email" name="email" required autofocus
                       placeholder="you@example.com"
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none transition focus:border-brand focus:ring-4 focus:ring-brand/15">
            </div>
        </div>
        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand py-3 text-sm font-bold text-white shadow-card transition hover:bg-brand-600">
            <i class="fa-solid fa-paper-plane"></i> Send Reset Link
        </button>
        <p class="text-center text-sm text-slate-500">
            <a href="<?= e(url('login')) ?>" class="font-semibold text-brand hover:underline">
                <i class="fa-solid fa-arrow-left"></i> Back to login
            </a>
        </p>
    </form>
</div>