<?php http_response_code(500); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>500 — Server Error</title>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/all.min.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/tailwind.css">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-6">
<div class="w-full max-w-md rounded-3xl bg-white p-10 text-center shadow-card ring-1 ring-slate-100">
    <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners" class="mx-auto mb-6 h-16 w-16 rounded-2xl object-contain ring-1 ring-slate-200">
    <p class="text-6xl font-extrabold text-red-500">500</p>
    <h1 class="mt-3 text-xl font-bold text-navy">Something went wrong</h1>
    <p class="mt-2 text-sm text-slate-500"><?= e($message ?? 'An unexpected error occurred. Please try again later.') ?></p>
    <?php if (APP_DEBUG && !empty($trace)) { ?>
    <pre class="mt-4 max-h-48 overflow-auto rounded-xl bg-slate-900 p-4 text-left text-xs text-green-400 whitespace-pre-wrap"><?= e($trace ?? '') ?></pre>
    <?php } ?>
    <div class="mt-8">
        <a href="<?= e(url('dashboard')) ?>" class="btn btn-primary"><i class="fa-solid fa-rotate-left"></i> Back to Dashboard</a>
    </div>
</div>
</body>
</html>