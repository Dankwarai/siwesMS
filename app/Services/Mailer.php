<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

/**
 * Email delivery via PHPMailer/SMTP with a mail-log fallback for local dev.
 *
 * Configure via System Settings (Email / SMTP tab) or environment variables:
 *   MAIL_DRIVER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM, MAIL_FROM_NAME, MAIL_SMTP_AUTH
 */
class Mailer
{
    /** Seconds to wait for the mail server, because someone is waiting for the page. */
    private const TIMEOUT = 10;

    /** Set when the server cannot be used, so later emails in this request do not wait too. */
    private static bool $unreachable = false;

    private static function getConfig(): array
    {
        // Priority: DB settings > ENV > defaults
        $driver = Setting::get('email.driver', getenv('MAIL_DRIVER') ?: (APP_ENV === 'prod' ? 'smtp' : 'log'));

        return [
            'driver'     => strtolower($driver),
            'host'       => Setting::get('email.host', getenv('MAIL_HOST') ?: 'localhost'),
            'port'       => (int) (Setting::get('email.port', getenv('MAIL_PORT') ?: 587)),
            'username'   => Setting::get('email.username', getenv('MAIL_USERNAME') ?: ''),
            'password'   => Setting::get('email.password', getenv('MAIL_PASSWORD') ?: ''),
            'encryption' => Setting::get('email.encryption', getenv('MAIL_ENCRYPTION') ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS),
            'smtp_auth'  => (bool) (Setting::get('email.smtp_auth', getenv('MAIL_SMTP_AUTH') ?: '1')),
            'from'       => Setting::get('email.from', getenv('MAIL_FROM') ?: ''),
            'from_name'  => Setting::get('email.from_name', Setting::get('app.name', 'S&I IT Partners')),
        ];
    }

    public static function send(string $to, string $subject, string $bodyHtml, string $bodyText = ''): bool
    {
        $config = self::getConfig();

        if ($config['driver'] === 'log') {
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

        if (self::$unreachable) {
            return false;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->SMTPAuth   = $config['smtp_auth'];
            $mail->Username   = $config['username'];
            $mail->Password   = $config['password'];
            $mail->SMTPSecure = $config['encryption'];
            $mail->Port       = $config['port'];
            $mail->Timeout    = self::TIMEOUT;
            $mail->getSMTPInstance()->Timelimit = self::TIMEOUT;

            $fromEmail = $config['from'] ?: $config['username'] ?: 'no-reply@siitpartners.local';
            $mail->setFrom($fromEmail, $config['from_name']);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $bodyHtml;
            if ($bodyText !== '') {
                $mail->AltBody = $bodyText;
            }
            $mail->CharSet = 'UTF-8';

            self::$unreachable = true;
            $mail->smtpConnect();
            self::$unreachable = false;

            return $mail->send();
        } catch (\Throwable $e) {
            error_log('[SIWESMS][Mailer] ' . $e->getMessage());
            return false;
        }
    }
}
