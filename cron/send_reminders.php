<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/reminders.php';

try {
    append_reminder_log('Daily reminder run started.');
    require_once __DIR__ . '/../includes/db.php';
    $result = send_expiry_reminders($pdo);
    append_reminder_log(
        'Daily reminder run finished: '
        . $result['items_found'] . ' item(s) eligible, '
        . $result['emails_sent'] . ' email(s) sent, '
        . $result['items_marked'] . ' item(s) marked.'
    );

    fwrite(
        STDOUT,
        'Eligible items: ' . $result['items_found']
        . '; emails sent: ' . $result['emails_sent']
        . '; items marked: ' . $result['items_marked'] . PHP_EOL
    );

    if ($result['failures']) {
        foreach ($result['failures'] as $failure) {
            fwrite(STDERR, $failure . PHP_EOL);
        }
        exit(1);
    }
} catch (PDOException $exception) {
    $message = 'Daily reminder run failed: ' . $exception->getMessage();
    fwrite(STDERR, $message . PHP_EOL);
    try {
        append_reminder_log($message);
    } catch (RuntimeException $logException) {
        fwrite(STDERR, $logException->getMessage() . PHP_EOL);
    }
    exit(1);
} catch (RuntimeException $exception) {
    $message = 'Daily reminder run failed: ' . $exception->getMessage();
    fwrite(STDERR, $message . PHP_EOL);
    try {
        append_reminder_log($message);
    } catch (RuntimeException $logException) {
        fwrite(STDERR, $logException->getMessage() . PHP_EOL);
    }
    exit(1);
}