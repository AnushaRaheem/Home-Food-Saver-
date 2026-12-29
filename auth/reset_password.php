<?php

require_once __DIR__ . '/../includes/auth.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');

$errors = [];
$tokenInput = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? null)
    : ($_GET['token'] ?? null);
$token = is_string($tokenInput) ? $tokenInput : '';
$canReset = $_SERVER['REQUEST_METHOD'] === 'POST'
    && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passwordInput = $_POST['password'] ?? null;
    $confirmPasswordInput = $_POST['confirm_password'] ?? null;
    $password = is_string($passwordInput) ? $passwordInput : '';
    $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';

    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $errors[] = 'This form has expired. Please refresh the page and try again.';
    }

    if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        $errors[] = 'This reset link is invalid or has expired. Request a new one to continue.';
    }

    $passwordLength = preg_match_all('/./us', $password, $passwordCharacters);
    if (
        $passwordLength === false
        || $passwordLength < 8
        || preg_match('/[0-9]/', $password) !== 1
    ) {
        $errors[] = 'Choose a password with at least 8 characters and one number.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Your password and confirmation do not match.';
    }

    if (!$errors) {
        try {
            require_once __DIR__ . '/../includes/db.php';

            $pdo->beginTransaction();
            $findReset = $pdo->prepare(
                'SELECT id, user_id FROM password_resets '
                . 'WHERE token_hash = :token_hash AND used = 0 AND expires_at > NOW() '
                . 'LIMIT 1 FOR UPDATE'
            );
            $findReset->execute(['token_hash' => hash('sha256', $token)]);
            $reset = $findReset->fetch();

            if (!$reset) {
                $pdo->rollBack();
                $canReset = false;
                $errors[] = 'This reset link is invalid or has expired. Request a new one to continue.';
            } else {
                $updatePassword = $pdo->prepare(
                    'UPDATE users SET password_hash = :password_hash, '
                    . 'session_version = session_version + 1 WHERE id = :user_id'
                );
                $updatePassword->execute([
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'user_id' => $reset['user_id'],
                ]);

                $useResetTokens = $pdo->prepare(
                    'UPDATE password_resets SET used = 1 WHERE user_id = :user_id AND used = 0'
                );
                $useResetTokens->execute(['user_id' => $reset['user_id']]);
                $pdo->commit();

                set_auth_flash('success', 'Your password has been updated. You can log in with your new password.');
                header('Location: ' . BASE_URL . '/auth/login.php');
                exit;
            }
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset completion database error: ' . $exception->getMessage());
            $errors[] = 'We could not update your password right now. Please try again later.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (preg_match('/\A[a-f0-9]{64}\z/', $token) === 1) {
        try {
            require_once __DIR__ . '/../includes/db.php';

            $findReset = $pdo->prepare(
                'SELECT id FROM password_resets '
                . 'WHERE token_hash = :token_hash AND used = 0 AND expires_at > NOW() LIMIT 1'
            );
            $findReset->execute(['token_hash' => hash('sha256', $token)]);
            $canReset = (bool) $findReset->fetch();

            if (!$canReset) {
                $errors[] = 'This reset link is invalid or has expired. Request a new one to continue.';
            }
        } catch (PDOException $exception) {
            error_log('Password reset validation database error: ' . $exception->getMessage());
            $errors[] = 'We could not verify this reset link right now. Please try again later.';
        }
    } else {
        $errors[] = 'This reset link is invalid or has expired. Request a new one to continue.';
    }
} else {
    http_response_code(405);
    $errors[] = 'Please open a password reset link to continue.';
}

$pageTitle = 'Choose a new password | Home Food Saver';
require __DIR__ . '/../includes/header.php';

?>
<section class="auth-page container">
    <div class="auth-layout">
        <div class="auth-panel">
            <div class="auth-panel__heading">
                <p class="eyebrow">A fresh start</p>
                <h1>Choose a new password</h1>
                <p>Make it at least 8 characters and include a number.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><a href="<?= BASE_URL ?>/auth/forgot_password.php">Request a new reset link</a></p>
                </div>
            <?php endif; ?>

            <?php if ($canReset): ?>
                <form class="auth-form" method="post" action="<?= BASE_URL ?>/auth/reset_password.php">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <label for="password">New password</label>
                    <input
                        class="input"
                        id="password"
                        name="password"
                        type="password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <label for="confirm-password">Confirm new password</label>
                    <input
                        class="input"
                        id="confirm-password"
                        name="confirm_password"
                        type="password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button class="button auth-form__submit" type="submit">Save New Password <span aria-hidden="true">♡</span></button>
                </form>
            <?php endif; ?>
        </div>

        <aside class="auth-art auth-art--register" aria-label="A cheerful fruit basket illustration">
            <span class="auth-art__emoji auth-art__emoji--one" aria-hidden="true">🍓</span>
            <span class="auth-art__emoji auth-art__emoji--two" aria-hidden="true">🍋</span>
            <span class="auth-art__emoji auth-art__emoji--three" aria-hidden="true">🌱</span>
            <div class="auth-art__circle">
                <span aria-hidden="true">🔐</span>
            </div>
            <div class="auth-art__caption">
                <strong>Fresh password</strong>
                <span>Fresh start ✨</span>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>