<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$tagline = Setting::get('app.tagline', 'SIWES Training Management System');
$verified = $verified ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $verified ? 'Email Verified' : 'Verification Link Expired' ?> - <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/fontawesome/all.min.css') ?>">
</head>
<body class="font-sans antialiased bg-slate-50 min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-card ring-1 ring-slate-100 p-8 lg:p-10 text-center">
            <?php if ($verified): ?>
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-green-100 mb-6">
                    <i class="fa-solid fa-shield-check text-green-600 text-3xl"></i>
                </div>
                <h1 class="text-3xl font-extrabold text-navy mb-3">Email Verified!</h1>
                <p class="text-slate-600 mb-8">Your email has been verified successfully. Your application (Reference: <strong><?= e($app['reference_code'] ?? '') ?></strong>) is now under review by our team.</p>

                <div class="bg-green-50 rounded-xl p-6 mb-8 text-left">
                    <h3 class="font-semibold text-green-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-info-circle"></i> What happens next?
                    </h3>
                    <ul class="space-y-2 text-sm text-green-700">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500"></i> Application moved to review queue</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500"></i> Admin team will evaluate your details</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500"></i> You'll receive email notification of decision</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500"></i> If approved, login credentials will be sent</li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-amber-100 mb-6">
                    <i class="fa-solid fa-envelope-open-text text-amber-600 text-3xl"></i>
                </div>
                <h1 class="text-3xl font-extrabold text-navy mb-3">This Link Has Expired</h1>
                <p class="text-slate-600 mb-8">Verification links last 24 hours. Your application is saved. Ask for a new link to continue.</p>
                <form method="POST" action="<?= e(BASE_URL . '/register/resend') ?>" class="mb-8 text-left">
                <?= csrf_field() ?>
                <label for="resend_email" class="mb-1.5 block text-sm font-semibold text-navy">Your email</label>
                <input type="email" id="resend_email" name="email" required placeholder="you@example.com" value="<?= e($app['email'] ?? '') ?>" class="input mb-3">
                <button type="submit" class="btn btn-secondary w-full">Send a new link</button>
            </form>
            <?php endif; ?>

            <div class="space-y-3">
                <a href="<?= e(BASE_URL . '/') ?>" class="btn btn-primary w-full">
                    <i class="fa-solid fa-house mr-2"></i> Back to Home
                </a>
            </div>
        </div>

        <div class="mt-8 text-center">
            <a href="<?= e(BASE_URL . '/') ?>" class="text-sm text-slate-500 hover:text-brand">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>