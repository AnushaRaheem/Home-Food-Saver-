<?php

require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $pageTitle = 'Log out | Home Food Saver';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="auth-page container">
        <div class="alert alert--error" role="alert">
            Please use the Logout button in the menu to safely end your session.
        </div>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    http_response_code(400);
    $pageTitle = 'Log out | Home Food Saver';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="auth-page container">
        <div class="alert alert--error" role="alert">
            This logout request has expired. Please try again from the menu.
        </div>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$_SESSION = [];
if (!session_regenerate_id(true)) {
    throw new RuntimeException('Unable to end the user session securely.');
}
unset($_SESSION['csrf_token']);
set_auth_flash('success', 'You’ve been safely logged out. See you again soon!');
header('Location: ' . BASE_URL . '/auth/login.php');
exit;