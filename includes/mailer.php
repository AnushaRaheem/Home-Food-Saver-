<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/mail_config.php';

use PHPMailer\PHPMailer\PHPMailer;

/** Deliver an HTML email through the configured authenticated STARTTLS server. */
function send_mail(string $to, string $subject, string $htmlBody): bool
{
    if (SMTP_USERNAME === '' || SMTP_APP_PASSWORD === '') {
        throw new RuntimeException(
            'Set HOME_FOOD_SAVER_SMTP_USERNAME and HOME_FOOD_SAVER_SMTP_APP_PASSWORD before sending mail.'
        );
    }

    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = SMTP_HOST;
    $mailer->SMTPAuth = true;
    $mailer->Username = SMTP_USERNAME;
    $mailer->Password = SMTP_APP_PASSWORD;
    $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = SMTP_PORT;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom(SMTP_USERNAME, SMTP_FROM_NAME);
    $mailer->addAddress($to);
    $mailer->isHTML(true);
    $mailer->Subject = $subject;
    $mailer->Body = $htmlBody;
    $mailer->AltBody = trim(preg_replace('/\s+/', ' ', strip_tags($htmlBody)));

    if (!$mailer->send()) {
        throw new RuntimeException('PHPMailer did not send the message.');
    }

    return true;
}