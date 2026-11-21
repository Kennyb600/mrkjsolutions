<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Authenticated SMTP email wrapper using PHPMailer.
 * Fails gracefully without exposing credentials or crashing the request.
 */
class Mailer
{
    /**
     * Send a transactional email via authenticated SMTP.
     *
     * Returns ['sent' => bool, 'message' => string].
     */
    public static function send(string $toEmail, string $toName, string $subject, string $bodyText): array
    {
        $host = Env::get('MAIL_HOST');
        $username = Env::get('MAIL_USERNAME');
        $password = Env::get('MAIL_PASSWORD');

        if ($host === '' || $username === '' || strpos($username, 'replace_with_') === 0) {
            return [
                'sent' => false,
                'message' => 'SMTP credentials not configured in .env',
            ];
        }

        if (!class_exists(PHPMailer::class)) {
            return [
                'sent' => false,
                'message' => 'PHPMailer library is not installed.',
            ];
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = (int) Env::get('MAIL_PORT', '587');

            $encryption = strtolower(Env::get('MAIL_ENCRYPTION', 'tls'));
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            $fromAddress = Env::get('MAIL_FROM_ADDRESS', 'noreply@mrkjsolutions.local');
            $fromName = Env::get('MAIL_FROM_NAME', 'MRKJ Solutions Support');

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->Subject = $subject;
            $mail->Body = $bodyText;
            $mail->isHTML(false);

            $mail->send();

            return [
                'sent' => true,
                'message' => 'Email notification sent.',
            ];
        } catch (Exception $e) {
            error_log('SMTP Mailer error: ' . $e->getMessage());
            return [
                'sent' => false,
                'message' => 'Email notification could not be delivered right now.',
            ];
        }
    }
}

