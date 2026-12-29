<?php

http_response_code(404);
$pageTitle = 'Page not found | Home Food Saver';
require __DIR__ . '/includes/header.php';

?>
<section class="not-found-page">
    <div class="container">
        <div class="not-found-card">
            <p class="not-found-card__code" aria-label="Error 404">404 <span aria-hidden="true">🍓</span></p>
            <p class="eyebrow">Oops, this page wandered off</p>
            <h1>We can’t find that little page.</h1>
            <p class="not-found-card__message">
                The link may be out of date, or the page may have moved. Let’s get you back to something fresh.
            </p>
            <div class="not-found-card__actions">
                <a class="button" href="<?= BASE_URL ?>/index.php">Back to home <span aria-hidden="true">♡</span></a>
                <a class="button button--secondary" href="<?= BASE_URL ?>/dashboard.php">My pantry</a>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
