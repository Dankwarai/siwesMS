<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

/**
 * Email delivery via PHPMailer/SMTP with a mail-log fallback for local dev.
 *
 * Configure via environment variables:
 *   MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM, MAIL_FROM_NAME
 *   MAIL_DRIVER = smtp | log  (default: smtp; log just writes to storage/logs)
 */
class Mailer
{
    public static function send(string $to, string $subject, string $bodyHtml, string $bodyText = ''): bool
    {
        $driver = strtolower(getenv('MAIL_DRIVER') ?: (APP_ENV === 'prod' ? 'smtp' : 'log'));

        if ($driver === 'log') {
            $line = sprintf(
                "[%s] To: %s | Subject: %s\n%s\n",
                date('Y-m-d H:i:s'),
                $to,
                $subject,
                $bodyText !== '' ? $bodyText : strip_tags($bodyHtml)
            );
            @file_put_contents(LOG_PATH . '/mail.log', $line, FILE_APPEND);
            return true;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = (string) (getenv('MAIL_HOST') ?: 'localhost');
            $mail->SMTPAuth   = (bool) (getenv('MAIL_USERNAME') ?: false) ? true : (bool) (getenv('MAIL_SMTP_AUTH') ?: false);
            $mail->Username   = (string) (getenv('MAIL_USERNAME') ?: '');
            $mail->Password   = (string) (getenv('MAIL_PASSWORD') ?: '');
            $mail->SMTPSecure = (string) (getenv('MAIL_ENCRYPTION') ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS);
            $mail->Port       = (int) (getenv('MAIL_PORT') ?: 587);

            $fromName = (string) Setting::get('app.name', 'S&I IT Partners');
            $mail->setFrom((string) (getenv('MAIL_FROM') ?: 'no-reply@siitpartners.local'), $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $bodyHtml;
            if ($bodyText !== '') {
                $mail->AltBody = $bodyText;
            }
            $mail->CharSet = 'UTF-8';
            return $mail->send();
        } catch (\Throwable $e) {
            error_log('[SIWESMS][Mailer] ' . $e->getMessage());
            return false;
        }
    }
}
