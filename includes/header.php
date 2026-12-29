<?php

require_once __DIR__ . '/auth.php';

$isLoggedIn = is_logged_in();
$documentTitle = e($pageTitle ?? 'Home Food Saver');
$authFlash = $_SESSION['auth_flash'] ?? null;
unset($_SESSION['auth_flash']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFF9FC">
    <title><?= $documentTitle ?></title>
    <link rel="icon" href="<?= BASE_URL ?>/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script src="<?= BASE_URL ?>/assets/js/main.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container navbar">
        <a class="site-brand" href="<?= BASE_URL ?>/index.php">🍓 Home Food Saver</a>

        <button
            class="nav-toggle"
            type="button"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="site-navigation"
        >
            <span class="nav-toggle__line"></span>
            <span class="nav-toggle__line"></span>
            <span class="nav-toggle__line"></span>
        </button>

        <nav class="site-nav" id="site-navigation" aria-label="Main navigation">
            <a href="<?= BASE_URL ?>/index.php">Home</a>
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/items/add.php">Add Item</a>
            <?php if ($isLoggedIn): ?>
                <form class="nav-logout" method="post" action="<?= BASE_URL ?>/auth/logout.php">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <button class="nav-logout__button" type="submit">Logout</button>
                </form>
            <?php else: ?>
                <a class="site-nav__auth" href="<?= BASE_URL ?>/auth/login.php">Login</a>
                <a class="site-nav__auth" href="<?= BASE_URL ?>/auth/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php if (is_array($authFlash) && isset($authFlash['type'], $authFlash['message'])): ?>
    <?php if (in_array($authFlash['type'], ['success', 'error'], true)): ?>
        <div class="container auth-flash">
            <div class="alert alert--<?= e($authFlash['type']) ?>" role="status">
                <?= e($authFlash['message']) ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>