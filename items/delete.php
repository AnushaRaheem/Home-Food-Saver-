<?php

require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_auth_flash('error', 'Please use the Delete button on your food list.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    set_auth_flash('error', 'This delete request has expired. Please try again.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$idInput = $_POST['id'] ?? null;
$itemId = filter_var($idInput, FILTER_VALIDATE_INT);
if ($itemId === false || $itemId < 1) {
    set_auth_flash('error', 'We could not find that food item.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

try {
    require_once __DIR__ . '/../includes/db.php';

    $deleteItem = $pdo->prepare(
        'DELETE FROM food_items WHERE id = :id AND user_id = :user_id'
    );
    $deleteItem->execute([
        'id' => $itemId,
        'user_id' => (int) $_SESSION['user_id'],
    ]);

    if ($deleteItem->rowCount() === 1) {
        set_auth_flash('success', 'The food item has been removed from your list.');
    } else {
        set_auth_flash('error', 'We could not find that food item.');
    }
} catch (PDOException $exception) {
    error_log('Delete food item database error: ' . $exception->getMessage());
    set_auth_flash('error', 'We could not delete that item right now. Please try again later.');
}

header('Location: ' . BASE_URL . '/dashboard.php');
exit;