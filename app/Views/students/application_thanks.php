<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$tagline = Setting::get('app.tagline', 'SIWES Training Management System');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted - <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/vendor/fontawesome/all.min.css') ?>">
</head>
<body class="font-sans antialiased bg-slate-50 min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-card ring-1 ring-slate-100 p-8 lg:p-10 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-green-100 mb-6">
                <i class="fa-solid fa-check text-green-600 text-3xl"></i>
            </div>
            <?php if (isset($_GET['resent'])): ?>
            <h1 class="text-3xl font-extrabold text-navy mb-3">Check Your Email</h1>
            <p class="text-slate-600 mb-8">If an unverified application uses that email, a new link is on its way. Wait a minute before asking for another.</p>
            <?php elseif (($_GET['email'] ?? '') === 'failed'): ?>
            <h1 class="text-3xl font-extrabold text-navy mb-3">Application Saved</h1>
            <p class="rounded-xl bg-amber-50 p-4 text-amber-800 mb-8">We saved your application, but could not send the verification email. Please do not register again. Ask for a new link below in a few minutes, or contact our office.</p>
            <?php else: ?>
            <h1 class="text-3xl font-extrabold text-navy mb-3">Application Submitted!</h1>
            <p class="text-slate-600 mb-8">Thank you for registering for the SIWES program. We've sent a verification email to your inbox.</p>
            <?php endif; ?>

            <div class="bg-slate-50 rounded-xl p-6 mb-8 text-left">
                <h3 class="font-semibold text-navy mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-envelope text-brand"></i> Next Steps
                </h3>
                <ol class="space-y-2 text-sm text-slate-600">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500 text-sm"></i> Check your email for a verification link</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-500 text-sm"></i> Click the link to verify your email address</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-hourglass-half text-amber-500 text-sm"></i> Our team will review your application</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-bell text-blue-500 text-sm"></i> You'll receive notification of the decision</li>
                </ol>
            </div>

            <div class="space-y-3">
                <a href="<?= e(BASE_URL . '/') ?>" class="btn btn-primary w-full">
                    <i class="fa-solid fa-house mr-2"></i> Back to Home
                </a>
                <a href="<?= e(BASE_URL . '/login') ?>" class="btn btn-outline w-full">
                    <i class="fa-solid fa-right-to-bracket mr-2"></i> Sign In (if you already have an account)
                </a>
            </div>

            <form method="POST" action="<?= e(BASE_URL . '/register/resend') ?>" class="mt-8 border-t border-slate-100 pt-6 text-left">
                <?= csrf_field() ?>
                <label for="resend_email" class="mb-1.5 block text-sm font-semibold text-navy">Didn't receive the email? Check your spam folder, or enter your email for a new link.</label>
                <input type="email" id="resend_email" name="email" required placeholder="you@example.com" class="input mb-3">
                <button type="submit" class="btn btn-secondary w-full">Send a new link</button>
            </form>
        </div>

        <div class="mt-8 text-center">
            <a href="<?= e(BASE_URL . '/') ?>" class="text-sm text-slate-500 hover:text-brand">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>