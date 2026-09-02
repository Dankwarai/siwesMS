<?php http_response_code(503); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>503 — Site Under Maintenance</title>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/all.min.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/tailwind.css">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-6">
<div class="w-full max-w-md rounded-3xl bg-white p-10 text-center shadow-card ring-1 ring-slate-100">
    <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="S&I IT Partners" class="mx-auto mb-6 h-16 w-16 rounded-2xl object-contain ring-1 ring-slate-200">
    <p class="text-6xl font-extrabold text-brand">503</p>
    <h1 class="mt-3 text-xl font-bold text-navy">Site Under Maintenance</h1>
    <p class="mt-2 text-sm text-slate-500"><?= e($message ?? 'The site is temporarily unavailable. Please check back shortly.') ?></p>
    <div class="mt-8">
        <a href="<?= e(url('dashboard')) ?>" class="btn btn-primary"><i class="fa-solid fa-house"></i> Back to Dashboard</a>
    </div>
</div>
</body>
</html>