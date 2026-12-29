<?php

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameInput = $_POST['name'] ?? null;
    $emailInput = $_POST['email'] ?? null;
    $passwordInput = $_POST['password'] ?? null;
    $confirmPasswordInput = $_POST['confirm_password'] ?? null;
    $name = is_string($nameInput) ? trim($nameInput) : '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';

    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $errors[] = 'This form has expired. Please refresh the page and try again.';
    }

    $nameLength = preg_match_all('/./us', $name, $nameCharacters);
    if ($name === '' || $nameLength === false || $nameLength > 120) {
        $errors[] = 'Please enter your name (up to 120 characters).';
    }

    if (
        $email === ''
        || strlen($email) > 254
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Please enter a valid email address.';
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

            $existingUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $existingUser->execute(['email' => $email]);

            if ($existingUser->fetch()) {
                $errors[] = 'An account with that email already exists. Try logging in instead.';
            } else {
                $insertUser = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash) '
                    . 'VALUES (:name, :email, :password_hash)'
                );
                $insertUser->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Unable to secure the user session.');
                }
                unset($_SESSION['csrf_token']);
                set_auth_flash('success', 'Your account is ready! Please log in to continue.');
                header('Location: ' . BASE_URL . '/auth/login.php');
                exit;
            }
        } catch (PDOException $exception) {
            if (
                $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062
            ) {
                $errors[] = 'An account with that email already exists. Try logging in instead.';
            } else {
                error_log('Account registration database error: ' . $exception->getMessage());
                $errors[] = 'We could not create your account right now. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Create an account | Home Food Saver';
require __DIR__ . '/../includes/header.php';

?>
<section class="auth-page container">
    <div class="auth-layout">
        <div class="auth-panel">
            <div class="auth-panel__heading">
                <p class="eyebrow">A fresher little routine</p>
                <h1>Create your account</h1>
                <p>Let’s give your groceries a happy home.</p>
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

            <form class="auth-form" method="post" action="<?= BASE_URL ?>/auth/register.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

                <label for="name">Your name</label>
                <input
                    class="input"
                    id="name"
                    name="name"
                    type="text"
                    maxlength="120"
                    autocomplete="name"
                    value="<?= e($name) ?>"
                    required
                >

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
                    minlength="8"
                    autocomplete="new-password"
                    aria-describedby="password-hint"
                    required
                >
                <small class="auth-form__hint" id="password-hint">At least 8 characters, including a number.</small>

                <label for="confirm-password">Confirm password</label>
                <input
                    class="input"
                    id="confirm-password"
                    name="confirm_password"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button class="button auth-form__submit" type="submit">Create Account <span aria-hidden="true">♡</span></button>
            </form>

            <p class="auth-panel__switch">
                Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Log in</a>
            </p>
        </div>

        <aside class="auth-art auth-art--register" aria-label="Fresh groceries illustration">
            <span class="auth-art__emoji auth-art__emoji--one" aria-hidden="true">🍓</span>
            <span class="auth-art__emoji auth-art__emoji--two" aria-hidden="true">🥑</span>
            <span class="auth-art__emoji auth-art__emoji--three" aria-hidden="true">🍋</span>
            <div class="auth-art__circle">
                <span aria-hidden="true">🧺</span>
                <span aria-hidden="true">🥕</span>
                <span aria-hidden="true">🍎</span>
                <span aria-hidden="true">🥬</span>
            </div>
            <div class="auth-art__caption">
                <strong>A little more fresh</strong>
                <span>Starts right here ✨</span>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>