<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verified - <?= e($appName) ?></title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;background:#f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <tr>
            <td style="background:#10B981;padding:32px 24px;text-align:center;">
                <div style="width:64px;height:64px;border-radius:50%;background:#D1FAE5;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
                    <i class="fa-solid fa-shield-check" style="color:#10B981;font-size:28px;"></i>
                </div>
                <h1 style="color:#ffffff;margin:0 0 8px;font-size:24px;font-weight:800;">Email Verified!</h1>
                <p style="color:#A7F3D0;margin:0;font-size:14px;"><?= e($appName) ?> SIWES Application</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 24px;">
                <p style="color:#1e293b;margin:0 0 16px;font-size:16px;">Hello <strong><?= e($firstName . ' ' . $lastName) ?></strong>,</p>
                <p style="color:#475569;margin:0 0 24px;font-size:15px;line-height:1.6;">Your email has been verified successfully. Your application (Reference: <strong><?= e($referenceCode) ?></strong>) is now under review by our team.</p>

                <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:12px;padding:20px;margin:24px 0;">
                    <h3 style="color:#166534;margin:0 0 12px;font-size:15px;font-weight:700;">What happens next?</h3>
                    <ul style="color:#166534;margin:0;padding-left:20px;font-size:14px;line-height:1.8;">
                        <li>Your application is now in the review queue</li>
                        <li>Our admin team will evaluate your details</li>
                        <li>You'll receive an email notification of the decision</li>
                        <li>If approved, your login credentials will be sent via email</li>
                    </ul>
                </div>

                <p style="color:#475569;margin:24px 0 0;font-size:15px;line-height:1.6;">You can check your application status by visiting our website.</p>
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