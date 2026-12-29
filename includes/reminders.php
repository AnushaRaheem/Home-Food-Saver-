<?php

require_once __DIR__ . '/mailer.php';

/** Append one timestamped reminder result outside the public web root. */
function append_reminder_log(string $message): void
{
    $logPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'home-food-saver-reminders.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;

    if (file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Unable to write the reminder log.');
    }
}

/** Send one grouped expiry reminder per user, optionally limited to a single owner. */
function send_expiry_reminders(PDO $pdo, ?int $userId = null): array
{
    $sql = 'SELECT i.id, i.user_id, i.name, i.expiry_date, '
        . 'DATEDIFF(i.expiry_date, CURDATE()) AS days_left, u.name AS user_name, u.email '
        . 'FROM food_items i '
        . 'INNER JOIN users u ON u.id = i.user_id '
        . 'WHERE i.expiry_date >= CURDATE() '
        . 'AND i.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) '
        . 'AND i.reminder_sent = 0';
    $parameters = [];

    if ($userId !== null) {
        $sql .= ' AND i.user_id = :user_id';
        $parameters['user_id'] = $userId;
    }

    $sql .= ' ORDER BY i.user_id, i.expiry_date, i.id';
    $itemsQuery = $pdo->prepare($sql);
    $itemsQuery->execute($parameters);
    $rows = $itemsQuery->fetchAll();

    $itemsByUser = [];
    foreach ($rows as $row) {
        $itemsByUser[(string) $row['user_id']]['user_name'] = $row['user_name'];
        $itemsByUser[(string) $row['user_id']]['email'] = $row['email'];
        $itemsByUser[(string) $row['user_id']]['items'][] = $row;
    }

    $result = [
        'items_found' => count($rows),
        'emails_sent' => 0,
        'items_marked' => 0,
        'failures' => [],
    ];

    $scope = $userId === null ? 'All users' : 'User ' . $userId;
    append_reminder_log($scope . ' reminder check found ' . count($rows) . ' eligible item(s).');

    foreach ($itemsByUser as $currentUserId => $userGroup) {
        $escape = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $listItems = '';
        $itemIds = [];

        foreach ($userGroup['items'] as $item) {
            $daysLeft = (int) $item['days_left'];
            if ($daysLeft === 0) {
                $daysText = 'expires today';
            } elseif ($daysLeft === 1) {
                $daysText = '1 day left';
            } else {
                $daysText = $daysLeft . ' days left';
            }

            $listItems .= '<li style="margin:0 0 12px;padding:14px 16px;border-radius:14px;background:#fff6c9;">'
                . '<strong>' . $escape($item['name']) . '</strong>'
                . '<span style="display:block;margin-top:4px;color:#887a91;">'
                . $escape(date('M j, Y', strtotime($item['expiry_date'])))
                . ' · ' . $escape($daysText)
                . '</span></li>';
            $itemIds[] = (int) $item['id'];
        }

        $emailBody = '<!doctype html><html lang="en"><body style="margin:0;padding:32px 12px;background:#fff9fc;color:#5b4b6b;font-family:Arial,sans-serif;">'
            . '<table role="presentation" style="width:100%;max-width:560px;margin:0 auto;border-collapse:separate;border-spacing:0;background:#ffffff;border:1px solid #f1e8f2;border-radius:20px;overflow:hidden;">'
            . '<tr><td style="padding:30px 24px;text-align:center;background:linear-gradient(135deg,#ffd6e0,#e4d4f4,#d6ecff);">'
            . '<div style="font-size:34px;">🍓</div><h1 style="margin:10px 0 0;font-size:25px;color:#5b4b6b;">A little fridge reminder</h1></td></tr>'
            . '<tr><td style="padding:26px 24px;"><p style="font-size:16px;line-height:1.6;">Hi ' . $escape($userGroup['user_name'])
            . ', these goodies are coming up on their expiry dates:</p><ul style="margin:20px 0;padding:0;list-style:none;">'
            . $listItems
            . '</ul><p style="font-size:14px;line-height:1.6;color:#887a91;">A little love now can help keep good food from going to waste. 💗</p>'
            . '<p style="margin:24px 0 0;text-align:center;"><a href="' . $escape(APP_URL . '/dashboard.php')
            . '" style="display:inline-block;padding:13px 24px;border-radius:999px;background:#ff9ebb;color:#5b4b6b;font-weight:bold;text-decoration:none;">Open My Food List</a></p>'
            . '</td></tr></table></body></html>';

        try {
            send_mail(
                $userGroup['email'],
                'A little reminder about your food',
                $emailBody
            );
        } catch (PHPMailer\PHPMailer\Exception $exception) {
            $message = 'Email delivery failed for user ' . $currentUserId . ': ' . $exception->getMessage();
            append_reminder_log($message);
            $result['failures'][] = 'Could not send a reminder email.';
            continue;
        } catch (RuntimeException $exception) {
            $message = 'Email delivery failed for user ' . $currentUserId . ': ' . $exception->getMessage();
            append_reminder_log($message);
            $result['failures'][] = 'Could not send a reminder email.';
            continue;
        }

        $idPlaceholders = [];
        $updateParameters = ['user_id' => (int) $currentUserId];
        foreach ($itemIds as $index => $itemId) {
            $placeholder = ':item_id_' . $index;
            $idPlaceholders[] = $placeholder;
            $updateParameters['item_id_' . $index] = $itemId;
        }

        try {
            $markItems = $pdo->prepare(
                'UPDATE food_items SET reminder_sent = 1 '
                . 'WHERE user_id = :user_id AND reminder_sent = 0 '
                . 'AND id IN (' . implode(', ', $idPlaceholders) . ')'
            );
            $markItems->execute($updateParameters);
            $markedCount = $markItems->rowCount();
            $result['emails_sent']++;
            $result['items_marked'] += $markedCount;

            append_reminder_log(
                'Sent one reminder email to user ' . $currentUserId
                . ' for ' . count($itemIds) . ' item(s); marked ' . $markedCount . '.'
            );
        } catch (PDOException $exception) {
            append_reminder_log(
                'Email sent to user ' . $currentUserId
                . ' but reminder flags could not be updated: ' . $exception->getMessage()
            );
            $result['emails_sent']++;
            $result['failures'][] = 'An email was sent, but its items could not be marked as reminded.';
        }
    }

    return $result;
}
