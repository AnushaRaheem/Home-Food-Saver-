<?php

require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$items = [];
$categories = [];
$summary = null;
$databaseError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_reminders') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        set_auth_flash('error', 'This reminder request has expired. Please try again.');
    } else {
        try {
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/reminders.php';

            $reminderResult = send_expiry_reminders($pdo, $userId);
            if ($reminderResult['failures']) {
                set_auth_flash('error', 'We could not send all of your reminder emails. Please try again later.');
            } elseif ($reminderResult['emails_sent'] === 0) {
                set_auth_flash('success', 'You have no unsent items expiring in the next 7 days.');
            } else {
                set_auth_flash(
                    'success',
                    'Your reminder email was sent for ' . $reminderResult['items_marked'] . ' item(s).'
                );
            }
        } catch (PDOException $exception) {
            error_log('Manual reminder database error: ' . $exception->getMessage());
            set_auth_flash('error', 'We could not send your reminders right now. Please try again later.');
        } catch (RuntimeException $exception) {
            error_log('Manual reminder error: ' . $exception->getMessage());
            set_auth_flash('error', 'We could not send your reminders right now. Please try again later.');
        }
    }

    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

try {
    require_once __DIR__ . '/includes/db.php';

    $summaryQuery = $pdo->prepare(
        'SELECT COUNT(*) AS total_items, '
        . 'COALESCE(SUM(expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)), 0) AS expiring_soon, '
        . 'COALESCE(SUM(expiry_date < CURDATE()), 0) AS expired '
        . 'FROM food_items WHERE user_id = :user_id'
    );
    $summaryQuery->execute(['user_id' => $userId]);
    $summary = $summaryQuery->fetch();

    $itemsQuery = $pdo->prepare(
        'SELECT i.id, i.category_id, i.name, i.quantity, i.expiry_date, i.notes, '
        . 'c.name AS category_name, c.emoji AS category_emoji, '
        . 'DATEDIFF(i.expiry_date, CURDATE()) AS days_left '
        . 'FROM food_items i '
        . 'INNER JOIN categories c ON c.id = i.category_id '
        . 'WHERE i.user_id = :user_id '
        . 'ORDER BY i.expiry_date ASC, i.name ASC'
    );
    $itemsQuery->execute(['user_id' => $userId]);
    $items = $itemsQuery->fetchAll();

    $categoriesQuery = $pdo->query('SELECT id, name, emoji FROM categories ORDER BY name');
    $categories = $categoriesQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('Dashboard database error: ' . $exception->getMessage());
    $databaseError = 'We could not load your food list right now. Please try again later.';
    $summary = null;
}

$pageTitle = 'My Dashboard | Home Food Saver';
require __DIR__ . '/includes/header.php';

?>
<section class="dashboard-page container">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Your happy little kitchen</p>
            <h1>My Food Dashboard</h1>
            <p class="text-muted">A little look at what’s fresh and what to enjoy next.</p>
        </div>
        <div class="dashboard-heading__actions">
            <form method="post" action="<?= BASE_URL ?>/dashboard.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_reminders">
                <button class="button button--secondary" type="submit">Send Reminder Now <span aria-hidden="true">💌</span></button>
            </form>
            <a class="button" href="<?= BASE_URL ?>/items/add.php">Add an Item <span aria-hidden="true">＋</span></a>
        </div>
    </div>

    <?php if ($databaseError !== ''): ?>
        <div class="alert alert--error" role="alert"><?= e($databaseError) ?></div>
    <?php endif; ?>

    <?php if ($summary !== null): ?>
        <div class="summary-grid" aria-label="Food item summaries">
            <article class="summary-card summary-card--pink">
                <span class="summary-card__icon" aria-hidden="true">🧺</span>
                <span class="summary-card__label">Total Items</span>
                <strong class="summary-card__value"><?= e($summary['total_items']) ?></strong>
            </article>
            <article class="summary-card summary-card--butter">
                <span class="summary-card__icon" aria-hidden="true">⏰</span>
                <span class="summary-card__label">Expiring Soon</span>
                <strong class="summary-card__value"><?= e($summary['expiring_soon']) ?></strong>
            </article>
            <article class="summary-card summary-card--lavender">
                <span class="summary-card__icon" aria-hidden="true">🌸</span>
                <span class="summary-card__label">Expired</span>
                <strong class="summary-card__value"><?= e($summary['expired']) ?></strong>
            </article>
        </div>

        <div class="food-toolbar card">
            <label class="food-toolbar__search">
                <span>Search your food</span>
                <input class="input" id="food-search" type="search" placeholder="Try “berries” or “milk”">
            </label>
            <label>
                <span>Category</span>
                <select class="input" id="category-filter">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['id']) ?>"><?= e($category['emoji']) ?> <?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Sort by expiry</span>
                <select class="input" id="expiry-sort">
                    <option value="soonest">Soonest first</option>
                    <option value="latest">Latest first</option>
                </select>
            </label>
        </div>

        <?php if ($items): ?>
            <div class="food-grid" id="food-grid">
                <?php foreach ($items as $item): ?>
                    <?php
                    $daysLeft = (int) $item['days_left'];
                    if ($daysLeft < 0) {
                        $statusClass = 'expired';
                        $statusLabel = 'Expired';
                    } elseif ($daysLeft <= 7) {
                        $statusClass = 'expiring';
                        $statusLabel = 'Expiring Soon';
                    } else {
                        $statusClass = 'fresh';
                        $statusLabel = 'Fresh';
                    }
                    $searchText = implode(' ', [
                        $item['name'],
                        $item['category_name'],
                        $item['quantity'],
                        $item['notes'] ?? '',
                    ]);
                    ?>
                    <article
                        class="food-card food-card--<?= e($statusClass) ?>"
                        data-food-item
                        data-name="<?= e($searchText) ?>"
                        data-category="<?= e($item['category_id']) ?>"
                        data-expiry="<?= e($item['expiry_date']) ?>"
                    >
                        <div class="food-card__top">
                            <span class="food-card__category"><?= e($item['category_emoji']) ?> <?= e($item['category_name']) ?></span>
                            <span class="badge badge--<?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                        </div>
                        <h2><?= e($item['name']) ?></h2>
                        <dl class="food-card__details">
                            <div>
                                <dt>Quantity</dt>
                                <dd><?= e($item['quantity']) ?></dd>
                            </div>
                            <div>
                                <dt>Expiry date</dt>
                                <dd>
                                    <time datetime="<?= e($item['expiry_date']) ?>">
                                        <?= e(date('M j, Y', strtotime($item['expiry_date']))) ?>
                                    </time>
                                </dd>
                            </div>
                        </dl>
                        <div class="food-card__actions">
                            <a class="button button--secondary" href="<?= BASE_URL ?>/items/edit.php?id=<?= e($item['id']) ?>">Edit</a>
                            <button
                                class="button button--danger js-delete-item"
                                type="button"
                                data-item-id="<?= e($item['id']) ?>"
                                data-item-name="<?= e($item['name']) ?>"
                            >Delete</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="dashboard-empty dashboard-empty--filtered" id="no-food-results" hidden>
                No food matches those filters. Try another search or category. 🌷
            </p>
        <?php else: ?>
            <div class="dashboard-empty card">
                <span aria-hidden="true">🍓</span>
                <h2>Your food list is ready to bloom</h2>
                <p>Add your first item to start keeping an eye on expiry dates.</p>
                <a class="button" href="<?= BASE_URL ?>/items/add.php">Add Your First Item</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<dialog class="delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
    <div class="delete-dialog__card">
        <span class="delete-dialog__emoji" aria-hidden="true">🧺</span>
        <h2 id="delete-dialog-title">Remove this item?</h2>
        <p><span id="delete-item-name"></span> will be removed from your food list.</p>
        <div class="delete-dialog__actions">
            <button class="button button--secondary" id="cancel-delete" type="button">Keep Item</button>
            <form method="post" action="<?= BASE_URL ?>/items/delete.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" id="delete-item-id" value="">
                <button class="button button--danger" type="submit">Yes, Delete</button>
            </form>
        </div>
    </div>
</dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>