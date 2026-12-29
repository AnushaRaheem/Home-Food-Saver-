<?php

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$email = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? null;
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $errors[] = 'This form has expired. Please refresh the page and try again.';
    } elseif (
        $email === ''
        || strlen($email) > 254
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        require_once __DIR__ . '/../includes/mail_config.php';

        if (SMTP_USERNAME === '' || SMTP_APP_PASSWORD === '') {
            $errors[] = 'Password reset email is not configured yet. Please try again later.';
        } else {
            require_once __DIR__ . '/../includes/mailer.php';

            try {
                require_once __DIR__ . '/../includes/db.php';

                $findUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $findUser->execute(['email' => $email]);
                $user = $findUser->fetch();

                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);

                    $pdo->beginTransaction();
                    $invalidateOldTokens = $pdo->prepare(
                        'UPDATE password_resets SET used = 1 WHERE user_id = :user_id AND used = 0'
                    );
                    $invalidateOldTokens->execute(['user_id' => $user['id']]);

                    $insertReset = $pdo->prepare(
                        'INSERT INTO password_resets (user_id, token_hash, expires_at, used) '
                        . 'VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 1 HOUR), 0)'
                    );
                    $insertReset->execute([
                        'user_id' => $user['id'],
                        'token_hash' => $tokenHash,
                    ]);
                    $resetId = (int) $pdo->lastInsertId();
                    $pdo->commit();

                    $resetLink = APP_URL . '/auth/reset_password.php?token=' . rawurlencode($token);
                    $safeResetLink = e($resetLink);
                    $disableResetToken = static function () use ($pdo, $resetId): void {
                        try {
                            $disableToken = $pdo->prepare(
                                'UPDATE password_resets SET used = 1 WHERE id = :id'
                            );
                            $disableToken->execute(['id' => $resetId]);
                        } catch (PDOException $exception) {
                            error_log('Unable to invalidate undelivered password reset token: ' . $exception->getMessage());
                        }
                    };
                    $emailBody = '
                        <!doctype html>
                        <html lang="en">
                        <body style="margin:0;padding:32px 12px;background:#fff9fc;color:#5b4b6b;font-family:Arial,sans-serif;">
                          <table role="presentation" style="width:100%;max-width:560px;margin:0 auto;border-collapse:separate;border-spacing:0;background:#ffffff;border:1px solid #f1e8f2;border-radius:20px;overflow:hidden;">
                            <tr>
                              <td style="padding:32px 28px;text-align:center;background:linear-gradient(135deg,#ffd6e0,#e4d4f4,#d6ecff);">
                                <div style="font-size:36px;">🍓</div>
                                <h1 style="margin:10px 0 0;font-size:26px;color:#5b4b6b;">A fresh start</h1>
                              </td>
                            </tr>
                            <tr>
                              <td style="padding:28px;text-align:center;">
                                <p style="font-size:16px;line-height:1.6;">We received a request to reset your Home Food Saver password.</p>
                                <p style="margin:28px 0;">
                                  <a href="' . $safeResetLink . '" style="display:inline-block;padding:14px 26px;border-radius:999px;background:#ff9ebb;color:#5b4b6b;font-weight:bold;text-decoration:none;">Choose a new password</a>
                                </p>
                                <p style="font-size:14px;line-height:1.6;color:#887a91;">This link expires in 1 hour and can only be used once. If you did not request a reset, you can safely ignore this email.</p>
                              </td>
                            </tr>
                          </table>
                        </body>
                        </html>';

                    try {
                        send_mail($email, 'Reset your Home Food Saver password', $emailBody);
                    } catch (PHPMailer\PHPMailer\Exception $exception) {
                        error_log('Password reset email delivery failed: ' . $exception->getMessage());
                        $disableResetToken();
                    } catch (RuntimeException $exception) {
                        error_log('Password reset email delivery failed: ' . $exception->getMessage());
                        $disableResetToken();
                    }
                }

                $successMessage = 'If an account exists for that email, we’ll send a password reset link shortly. Please check your inbox.';
            } catch (PDOException $exception) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Password reset request database error: ' . $exception->getMessage());
                $errors[] = 'We could not process your request right now. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Forgot password | Home Food Saver';
require __DIR__ . '/../includes/header.php';

?>
<section class="auth-page container">
    <div class="auth-layout">
        <div class="auth-panel">
            <div class="auth-panel__heading">
                <p class="eyebrow">It happens to the best of us</p>
                <h1>Forgot your password?</h1>
                <p>Enter your account email and we’ll send a fresh reset link.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert--success" role="status"><?= e($successMessage) ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= BASE_URL ?>/auth/forgot_password.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <label for="email">Email address</label>
                <input
                    class="input"
                    id="email"
                    name="email"
                    type="email"
                    maxlength="254"
                    autocomplete="email"
                    value="<?= e($email) ?>"
                    required
                >
                <button class="button auth-form__submit" type="submit">Send Reset Link <span aria-hidden="true">💌</span></button>
            </form>

            <p class="auth-panel__switch">
                Remembered it? <a href="<?= BASE_URL ?>/auth/login.php">Back to login</a>
            </p>
        </div>

        <aside class="auth-art auth-art--login" aria-label="A cheerful envelope illustration">
            <span class="auth-art__emoji auth-art__emoji--one" aria-hidden="true">✨</span>
            <span class="auth-art__emoji auth-art__emoji--two" aria-hidden="true">🍓</span>
            <span class="auth-art__emoji auth-art__emoji--three" aria-hidden="true">🌷</span>
            <div class="auth-art__circle auth-art__circle--fridge">
                <span aria-hidden="true">💌</span>
            </div>
            <div class="auth-art__caption">
                <strong>A little help is on its way</strong>
                <span>Check your inbox 💗</span>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>