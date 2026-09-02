<?php
/** @var string $content */
use App\Models\Setting;

$appName = Setting::get('app.name', 'S&I IT Partners');
$tagline = Setting::get('app.tagline', 'SIWES Training Management System');
$desc    = Setting::get('app.description', '');
$primary = Setting::get('branding.primary_color', '#027DC3');
$secondary = Setting::get('branding.secondary_color', '#76C5EE');
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? 'Login') . ' | ' . $appName) ?></title>
<link rel="icon" type="image/jpeg" href="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/all.min.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/tailwind.css">
<style>
    body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
    .auth-gradient {
        background: linear-gradient(160deg, #01304d 0%, <?= e($primary) ?> 55%, <?= e($secondary) ?> 130%);
    }
</style>
</head>
<body class="h-full bg-slate-100">
<div class="flex min-h-full">
    <!-- Branding panel -->
    <div class="auth-gradient relative hidden w-1/2 flex-col justify-between p-12 text-white lg:flex">
        <div class="flex items-center gap-4">
            <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners"
                 class="h-16 w-16 rounded-2xl bg-white/10 object-contain p-1 ring-1 ring-white/30">
            <div>
                <p class="text-2xl font-extrabold tracking-tight"><?= e($appName) ?></p>
                <p class="text-sm font-medium text-white/80"><?= e($tagline) ?></p>
            </div>
        </div>
        <div class="max-w-md">
            <h2 class="text-4xl font-extrabold leading-tight tracking-tight">
                Managing industrial training, done right.
            </h2>
            <p class="mt-4 text-lg leading-relaxed text-white/85">
                <?= e($desc ?: 'Track students, managers, attendance, progress, assessments and
                certificates — all in one modern platform.') ?>
            </p>
            <ul class="mt-8 grid grid-cols-2 gap-3 text-sm">
                <?php foreach (['Student Management', 'Attendance & Progress', 'Curriculum & Timetable', 'Reports & Certificates'] as $f) { ?>
                <li class="flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 backdrop-blur">
                    <i class="fa-solid fa-circle-check text-white/80"></i>
                    <span class="font-medium"><?= e($f) ?></span>
                </li>
                <?php } ?>
            </ul>
        </div>
        <p class="text-sm text-white/60">© <?= date('Y') ?> <?= e($appName) ?>. All rights reserved.</p>
    </div>

    <!-- Form panel -->
    <div class="flex w-full flex-col items-center justify-center bg-slate-100 px-6 py-12 lg:w-1/2">
        <div class="w-full max-w-md">
            <a href="<?= e(BASE_URL) ?>/" class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners"
                     class="h-14 w-14 rounded-2xl bg-white object-contain p-1 shadow-card ring-1 ring-slate-200">
                <div>
                    <p class="text-lg font-extrabold text-navy"><?= e($appName) ?></p>
                    <p class="text-xs font-medium text-slate-500"><?= e($tagline) ?></p>
                </div>
            </a>

            <?php $flashes = take_flashes(); if ($flashes) { ?>
            <div id="flash-container" class="space-y-2">
                <?php foreach ($flashes as $f) { ?>
                <div data-flash="<?= e($f['type']) ?>" data-message="<?= e($f['message']) ?>" class="hidden"></div>
                <?php } ?>
            </div>
            <?php } ?>

            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= e(BASE_URL) ?>/assets/vendor/sweetalert2/sweetalert2.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>