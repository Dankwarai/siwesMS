<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
$adminUrl = $adminUrl ?? BASE_URL . '/admin/applications/' . ($appId ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Application - <?= e($appName) ?></title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;background:#f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <tr>
            <td style="background:#F59E0B;padding:32px 24px;text-align:center;">
                <div style="width:64px;height:64px;border-radius:50%;background:#FEF3C7;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
                    <i class="fa-solid fa-bell" style="color:#F59E0B;font-size:28px;"></i>
                </div>
                <h1 style="color:#ffffff;margin:0 0 8px;font-size:24px;font-weight:800;">New Application Requires Review</h1>
                <p style="color:#FDE68A;margin:0;font-size:14px;"><?= e($appName) ?> Admin Notification</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 24px;">
                <p style="color:#1e293b;margin:0 0 16px;font-size:16px;">A new student application has been verified and requires your review:</p>

                <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;padding:20px;margin:24px 0;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;color:#92400E;">
                        <tr>
                            <td style="padding:6px 0;font-weight:600;width:100px;">Reference:</td>
                            <td style="padding:6px 0;font-family:monospace;background:#FEF9C3;padding:4px 8px;border-radius:4px;"><?= e($referenceCode) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Name:</td>
                            <td style="padding:6px 0;"><?= e($firstName . ' ' . $lastName) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Email:</td>
                            <td style="padding:6px 0;"><a href="mailto:<?= e($email) ?>" style="color:#F59E0B;"><?= e($email) ?></a></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Matric No.:</td>
                            <td style="padding:6px 0;font-family:monospace;"><?= e($matricNo ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Institution:</td>
                            <td style="padding:6px 0;"><?= e($institution) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Course:</td>
                            <td style="padding:6px 0;"><?= e($course) ?></td>
                        </tr>
                        <tr>
                            <td style="padding:6px 0;font-weight:600;">Preferred Batch:</td>
                            <td style="padding:6px 0;"><?= e($batchName ?? 'Not specified') ?></td>
                        </tr>
                    </table>
                </div>

                <div style="text-align:center;margin:32px 0;">
                    <a href="<?= e($adminUrl) ?>" style="display:inline-block;background:#F59E0B;color:#ffffff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;box-shadow:0 4px 14px rgba(245,158,11,0.4);">Review Application</a>
                </div>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">

                <p style="color:#94a3b8;margin:0;font-size:12px;text-align:center;">This is an automated notification. Please do not reply to this email.</p>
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