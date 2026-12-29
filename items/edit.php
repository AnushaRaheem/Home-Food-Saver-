<?php

require_once __DIR__ . '/../includes/auth.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$idInput = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['id'] ?? null)
    : ($_GET['id'] ?? null);
$itemId = filter_var($idInput, FILTER_VALIDATE_INT);

if ($itemId === false || $itemId < 1) {
    set_auth_flash('error', 'We could not find that food item.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$categories = [];
$categoryMap = [];
$item = null;
$databaseReady = false;

try {
    require_once __DIR__ . '/../includes/db.php';

    $itemQuery = $pdo->prepare(
        'SELECT id, category_id, name, quantity, purchase_date, expiry_date, notes '
        . 'FROM food_items WHERE id = :id AND user_id = :user_id LIMIT 1'
    );
    $itemQuery->execute([
        'id' => $itemId,
        'user_id' => $userId,
    ]);
    $item = $itemQuery->fetch();

    if (!$item) {
        set_auth_flash('error', 'We could not find that food item.');
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }

    $categoriesQuery = $pdo->query('SELECT id, name, emoji FROM categories ORDER BY name');
    $categories = $categoriesQuery->fetchAll();
    foreach ($categories as $category) {
        $categoryMap[(string) $category['id']] = $category;
    }
    $databaseReady = true;
} catch (PDOException $exception) {
    error_log('Edit item load database error: ' . $exception->getMessage());
    $errors[] = 'We could not load this food item right now. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $databaseReady) {
    $values = [];
    foreach (['name', 'category_id', 'quantity', 'purchase_date', 'expiry_date', 'notes'] as $field) {
        $postedValue = $_POST[$field] ?? null;
        $values[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }

    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $errors[] = 'This form has expired. Please refresh the page and try again.';
    }

    $nameLength = preg_match_all('/./us', $values['name'], $nameCharacters);
    if ($values['name'] === '' || $nameLength === false || $nameLength > 160) {
        $errors[] = 'Enter an item name with no more than 160 characters.';
    }

    if ($values['quantity'] === '' || strlen($values['quantity']) > 100) {
        $errors[] = 'Enter a quantity (up to 100 characters).';
    }

    $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
    if ($categoryId === false || !isset($categoryMap[(string) $categoryId])) {
        $errors[] = 'Choose a valid food category.';
    }

    $isValidDate = static function (string $date): bool {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
            return false;
        }

        return checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    };

    if (!$isValidDate($values['expiry_date'])) {
        $errors[] = 'Choose a valid expiry date.';
    }

    if ($values['purchase_date'] !== '' && !$isValidDate($values['purchase_date'])) {
        $errors[] = 'Choose a valid purchase date or leave it blank.';
    }

    if (
        $values['purchase_date'] !== ''
        && $isValidDate($values['purchase_date'])
        && $isValidDate($values['expiry_date'])
        && $values['purchase_date'] > $values['expiry_date']
    ) {
        $errors[] = 'The purchase date cannot be after the expiry date.';
    }

    if (strlen($values['notes']) > 10000) {
        $errors[] = 'Notes must be 10,000 characters or fewer.';
    }

    if (!$errors) {
        try {
            $updateItem = $pdo->prepare(
                'UPDATE food_items SET category_id = :category_id, name = :name, quantity = :quantity, '
                . 'purchase_date = :purchase_date, expiry_date = :expiry_date, notes = :notes '
                . 'WHERE id = :id AND user_id = :user_id'
            );
            $updateItem->execute([
                'category_id' => $categoryId,
                'name' => $values['name'],
                'quantity' => $values['quantity'],
                'purchase_date' => $values['purchase_date'] === '' ? null : $values['purchase_date'],
                'expiry_date' => $values['expiry_date'],
                'notes' => $values['notes'] === '' ? null : $values['notes'],
                'id' => $itemId,
                'user_id' => $userId,
            ]);

            set_auth_flash('success', 'Your food item has been updated. Looking good! ✨');
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        } catch (PDOException $exception) {
            error_log('Edit food item database error: ' . $exception->getMessage());
            $errors[] = 'We could not update this item right now. Please try again later.';
        }
    }

    foreach ($values as $field => $value) {
        $item[$field] = $value;
    }
}

$pageTitle = 'Edit Food Item | Home Food Saver';
require __DIR__ . '/../includes/header.php';

?>
<section class="item-form-page container">
    <div class="item-form-card card">
        <div class="item-form-heading">
            <span aria-hidden="true">🪄</span>
            <p class="eyebrow">A little update</p>
            <h1>Edit Food Item</h1>
            <p>Keep your food list feeling fresh and up to date.</p>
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

        <?php if ($databaseReady && $categories): ?>
            <form class="item-form" method="post" action="<?= BASE_URL ?>/items/edit.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e($itemId) ?>">

                <label for="name">Item name</label>
                <input class="input" id="name" name="name" type="text" maxlength="160" value="<?= e($item['name']) ?>" required>

                <label for="category-id">Category</label>
                <select class="input" id="category-id" name="category_id" required>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['id']) ?>" <?= (string) $item['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= e($category['emoji']) ?> <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="quantity">Quantity</label>
                <input class="input" id="quantity" name="quantity" type="text" maxlength="100" value="<?= e($item['quantity']) ?>" required>

                <div class="item-form__dates">
                    <div>
                        <label for="purchase-date">Purchase date <span class="text-muted">(optional)</span></label>
                        <input class="input" id="purchase-date" name="purchase_date" type="date" value="<?= e($item['purchase_date'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="expiry-date">Expiry date</label>
                        <input class="input" id="expiry-date" name="expiry_date" type="date" value="<?= e($item['expiry_date']) ?>" required>
                    </div>
                </div>

                <label for="notes">Notes <span class="text-muted">(optional)</span></label>
                <textarea class="input" id="notes" name="notes" maxlength="10000"><?= e($item['notes'] ?? '') ?></textarea>

                <div class="item-form__actions">
                    <a class="button button--secondary" href="<?= BASE_URL ?>/dashboard.php">Cancel</a>
                    <button class="button" type="submit">Save Changes <span aria-hidden="true">♡</span></button>
                </div>
            </form>
        <?php elseif ($databaseReady): ?>
            <div class="alert alert--error" role="alert">No food categories are available. This item cannot be updated.</div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>