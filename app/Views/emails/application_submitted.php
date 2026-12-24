<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$verifyUrl = $verifyUrl ?? '#';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify your email for <?= e($appName) ?></title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;background:#f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <tr>
            <td style="background:#027DC3;padding:32px 24px;text-align:center;">
                <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="<?= e($appName) ?>" style="width:64px;height:64px;border-radius:12px;background:#fff;padding:4px;">
                <h1 style="color:#ffffff;margin:16px 0 8px;font-size:24px;font-weight:800;">Verify Your Email</h1>
                <p style="color:#bae6fd;margin:0;font-size:14px;"><?= e($appName) ?> SIWES Registration</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 24px;">
                <p style="color:#1e293b;margin:0 0 16px;font-size:16px;">Hello <strong><?= e($app['first_name'] . ' ' . $app['last_name']) ?></strong>,</p>
                <p style="color:#475569;margin:0 0 24px;font-size:15px;line-height:1.6;">Thank you for registering for the SIWES program. Please verify your email address to complete your application.</p>

                <div style="text-align:center;margin:32px 0;">
                    <a href="<?= e($verifyUrl) ?>" style="display:inline-block;background:#027DC3;color:#ffffff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;box-shadow:0 4px 14px rgba(2,125,195,0.4);">Verify Email Address</a>
                </div>

                <p style="color:#94a3b8;margin:24px 0 0;font-size:13px;text-align:center;">Or copy this link:<br><a href="<?= e($verifyUrl) ?>" style="color:#027DC3;word-break:break-all;"><?= e($verifyUrl) ?></a></p>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">

                <p style="color:#94a3b8;margin:0;font-size:12px;text-align:center;">This link expires in 24 hours. If you did not register for SIWES, please ignore this email.</p>
            </td>
        </tr>
        <tr>
            <td style="background:#f8fafc;padding:24px;text-align:center;border-top:1px solid #e2e8f0;">
                <p style="color:#94a3b8;margin:0;font-size:12px;">&copy; <?= date('Y') ?> <?= e($appName) ?>. All rights reserved.</p>
            </td>
        </tr>
    </table>
</body>
</html>