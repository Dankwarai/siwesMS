<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Approved - <?= e($appName) ?></title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;background:#f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <tr>
            <td style="background:#10B981;padding:32px 24px;text-align:center;">
                <div style="width:64px;height:64px;border-radius:50%;background:#D1FAE5;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
                    <i class="fa-solid fa-check-circle" style="color:#10B981;font-size:28px;"></i>
                </div>
                <h1 style="color:#ffffff;margin:0 0 8px;font-size:24px;font-weight:800;">Application Approved!</h1>
                <p style="color:#A7F3D0;margin:0;font-size:14px;">Welcome to <?= e($appName) ?></p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 24px;">
                <p style="color:#1e293b;margin:0 0 16px;font-size:16px;">Hello <strong><?= e($firstName . ' ' . $lastName) ?></strong>,</p>
                <p style="color:#475569;margin:0 0 24px;font-size:15px;line-height:1.6;">Congratulations! Your SIWES registration has been <strong>approved</strong>. Welcome to the program!</p>

                <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:12px;padding:24px;margin:24px 0;">
                    <h3 style="color:#166534;margin:0 0 16px;font-size:16px;font-weight:700;">Your Account Details</h3>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;color:#166534;">
                        <tr>
                            <td style="padding:8px 0;font-weight:600;width:120px;">Student ID:</td>
                            <td style="padding:8px 0;font-family:monospace;background:#ECFDF5;padding:4px 8px;border-radius:4px;"><?= e($studentCode) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:8px 0;font-weight:600;">Username:</td>
                            <td style="padding:8px 0;font-family:monospace;background:#ECFDF5;padding:4px 8px;border-radius:4px;"><?= e($username) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:8px 0;font-weight:600;">Initial Password:</td>
                            <td style="padding:8px 0;font-family:monospace;background:#ECFDF5;padding:4px 8px;border-radius:4px;"><?= e($initialPassword) ?></td>
                        </tr>
                    </table>
                    <p style="color:#166534;margin:16px 0 0;font-size:13px;"><strong>Note:</strong> You must change this temporary password on first login.</p>
                </div>

                <div style="text-align:center;margin:32px 0;">
                    <a href="<?= e(BASE_URL . '/login') ?>" style="display:inline-block;background:#10B981;color:#ffffff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;box-shadow:0 4px 14px rgba(16,185,129,0.4);">Sign In Now</a>
                </div>

                <p style="color:#475569;margin:24px 0 0;font-size:15px;line-height:1.6;">You have been assigned to a batch and supervisor. Check your dashboard for your schedule, progress tracking, and other resources.</p>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">

                <p style="color:#94a3b8;margin:0;font-size:12px;text-align:center;">If you have any questions, contact your supervisor or the administration team.</p>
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