<?php

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? null;
    $passwordInput = $_POST['password'] ?? null;
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $errors[] = 'This form has expired. Please refresh the page and try again.';
    }

    if (
        $email === ''
        || strlen($email) > 254
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        || $password === ''
    ) {
        $errors[] = 'Please enter a valid email address and password.';
    }

    if (!$errors) {
        try {
            require_once __DIR__ . '/../includes/db.php';

            $findUser = $pdo->prepare(
                'SELECT id, name, email, password_hash, session_version '
                . 'FROM users WHERE email = :email LIMIT 1'
            );
            $findUser->execute(['email' => $email]);
            $user = $findUser->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'We couldn’t sign you in with those details. Please try again.';
            } else {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Unable to secure the user session.');
                }

                $_SESSION = [
                    'user_id' => (int) $user['id'],
                    'user_name' => $user['name'],
                    'user_email' => $user['email'],
                    'session_version' => (int) $user['session_version'],
                    'auth_flash' => [
                        'type' => 'success',
                        'message' => 'Welcome back, ' . $user['name'] . '!',
                    ],
                ];
                unset($_SESSION['csrf_token']);

                header('Location: ' . BASE_URL . '/dashboard.php');
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Account login database error: ' . $exception->getMessage());
            $errors[] = 'We could not sign you in right now. Please try again later.';
        }
    }
}

$pageTitle = 'Log in | Home Food Saver';
require __DIR__ . '/../includes/header.php';

?>
<section class="auth-page container">
    <div class="auth-layout">
        <div class="auth-panel">
            <div class="auth-panel__heading">
                <p class="eyebrow">Welcome back, foodie</p>
                <h1>Log in</h1>
                <p>Your happy little food list is waiting.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <p>Please check the following:</p>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= BASE_URL ?>/auth/login.php">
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

                <label for="password">Password</label>
                <input
                    class="input"
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >

                <button class="button auth-form__submit" type="submit">Log In <span aria-hidden="true">→</span></button>
            </form>

            <p class="auth-panel__switch">
                New here? <a href="<?= BASE_URL ?>/auth/register.php">Create an account</a>
                <span aria-hidden="true"> · </span>
                <a href="<?= BASE_URL ?>/auth/forgot_password.php">Forgot password?</a>
            </p>
        </div>

        <aside class="auth-art auth-art--login" aria-label="A happy, organized fridge illustration">
            <span class="auth-art__emoji auth-art__emoji--one" aria-hidden="true">🌼</span>
            <span class="auth-art__emoji auth-art__emoji--two" aria-hidden="true">🍊</span>
            <span class="auth-art__emoji auth-art__emoji--three" aria-hidden="true">🥦</span>
            <div class="auth-art__circle auth-art__circle--fridge">
                <span aria-hidden="true">🥛</span>
                <span aria-hidden="true">🍓</span>
                <span aria-hidden="true">🥕</span>
                <span aria-hidden="true">🧀</span>
            </div>
            <div class="auth-art__caption">
                <strong>Fresh ideas await</strong>
                <span>Come on in 💗</span>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>