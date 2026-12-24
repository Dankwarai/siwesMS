<?php
use App\Models\Setting;
$appName = Setting::get('app.name', 'S&I IT Partners');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Update - <?= e($appName) ?></title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;background:#f1f5f9;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:40px auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <tr>
            <td style="background:#EF4444;padding:32px 24px;text-align:center;">
                <div style="width:64px;height:64px;border-radius:50%;background:#FECACA;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
                    <i class="fa-solid fa-xmark" style="color:#EF4444;font-size:28px;"></i>
                </div>
                <h1 style="color:#ffffff;margin:0 0 8px;font-size:24px;font-weight:800;">Application Update</h1>
                <p style="color:#FECACA;margin:0;font-size:14px;"><?= e($appName) ?> SIWES Program</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 24px;">
                <p style="color:#1e293b;margin:0 0 16px;font-size:16px;">Hello <strong><?= e($firstName . ' ' . $lastName) ?></strong>,</p>
                <p style="color:#475569;margin:0 0 24px;font-size:15px;line-height:1.6;">Thank you for applying for the SIWES program. After careful review, we regret to inform you that your application was not approved at this time.</p>

                <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:20px;margin:24px 0;">
                    <h3 style="color:#991B1B;margin:0 0 8px;font-size:15px;font-weight:700;">Reason:</h3>
                    <p style="color:#991B1B;margin:0;font-size:14px;line-height:1.6;"><?= e($reason) ?></p>
                </div>

                <p style="color:#475569;margin:24px 0 0;font-size:15px;line-height:1.6;">If you believe this was an error or have questions about the decision, please contact the administration team for clarification.</p>

                <div style="text-align:center;margin:32px 0;">
                    <a href="<?= e(BASE_URL . '/') ?>" style="display:inline-block;background:#64748B;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;">Visit Website</a>
                </div>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">

                <p style="color:#94a3b8;margin:0;font-size:12px;text-align:center;">We appreciate your interest in the SIWES program and wish you the best in your academic and professional journey.</p>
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