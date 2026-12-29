<?php

if (!defined('BASE_URL')) {
    define('BASE_URL', '/home-food-saver');
}

/** Start a cookie-only session and require trusted HTTPS in production. */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (session_status() !== PHP_SESSION_NONE) {
        throw new RuntimeException('PHP sessions are not available.');
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    // A TLS-terminating proxy must set HTTPS only for requests it has verified as secure.
    $httpsValue = $_SERVER['HTTPS'] ?? '';
    $isHttpsRequest = is_string($httpsValue)
        && $httpsValue !== ''
        && !in_array(strtolower($httpsValue), ['off', '0'], true);
    $isProduction = strtolower((string) (getenv('HOME_FOOD_SAVER_ENV') ?: 'development')) === 'production';

    if ($isProduction && !$isHttpsRequest) {
        throw new RuntimeException(
            'HTTPS must be enabled and reported by the trusted web server in production.'
        );
    }

    $secureCookie = $isHttpsRequest || $isProduction;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL . '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to start the session.');
    }
}

/**
 * Validate the signed-in user's session version so password resets revoke older sessions.
 */
function is_logged_in(): bool
{
    start_app_session();

    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId <= 0) {
        return false;
    }

    static $checkedUserId = null;
    static $isAuthenticated = false;

    if ($checkedUserId === $userId) {
        return $isAuthenticated;
    }
    $checkedUserId = $userId;

    $sessionVersion = filter_var($_SESSION['session_version'] ?? null, FILTER_VALIDATE_INT);
    if ($sessionVersion === false || $sessionVersion < 0) {
        $isAuthenticated = false;
    } else {
        global $pdo;
        require_once __DIR__ . '/db.php';

        $findUser = $pdo->prepare(
            'SELECT session_version FROM users WHERE id = :user_id LIMIT 1'
        );
        $findUser->execute(['user_id' => $userId]);
        $currentVersion = $findUser->fetchColumn();
        $isAuthenticated = $currentVersion !== false
            && (int) $currentVersion === $sessionVersion;
    }

    if (!$isAuthenticated) {
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['user_email'],
            $_SESSION['session_version'],
            $_SESSION['csrf_token']
        );
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Unable to revoke the expired user session securely.');
        }
    }

    return $isAuthenticated;
}

/** Redirect visitors who do not have a current authenticated session. */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/** Return the session's current CSRF token, creating one when needed. */
function csrf_token(): string
{
    start_app_session();

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Compare a submitted CSRF token without leaking information through timing. */
function verify_csrf($token): bool
{
    start_app_session();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Escape a value for safe insertion into HTML text or attributes. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Store one short-lived, validated flash message for the next page load. */
function set_auth_flash(string $type, string $message): void
{
    start_app_session();

    if (!in_array($type, ['success', 'error'], true)) {
        throw new InvalidArgumentException('Unsupported alert type.');
    }

    $_SESSION['auth_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}