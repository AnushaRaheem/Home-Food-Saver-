<?php

$pageTitle = 'Home Food Saver — A fresher, happier kitchen';
require __DIR__ . '/includes/header.php';

$getStartedUrl = $isLoggedIn
    ? BASE_URL . '/items/add.php'
    : BASE_URL . '/auth/register.php';

?>
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__copy reveal">
            <p class="eyebrow"><span aria-hidden="true">🌷</span> A little love for your fridge</p>
            <h1>Love your food.<br><span>Waste less of it.</span></h1>
            <p class="hero__description">
                Keep track of what you have, know what to enjoy next, and make
                every grocery run go a little further.
            </p>
            <div class="hero__actions">
                <a class="button" href="<?= htmlspecialchars($getStartedUrl, ENT_QUOTES, 'UTF-8') ?>">
                    Get Started <span aria-hidden="true">♡</span>
                </a>
                <a class="button button--secondary" href="<?= BASE_URL ?>/auth/login.php">Login</a>
            </div>
            <p class="hero__note">A simpler routine, one delicious thing at a time.</p>
        </div>

        <div class="hero-art reveal" role="img" aria-label="A cheerful bowl of fresh fruit and vegetables">
            <div class="hero-art__blob"></div>
            <span class="hero-art__sparkle hero-art__sparkle--one" aria-hidden="true">✦</span>
            <span class="hero-art__sparkle hero-art__sparkle--two" aria-hidden="true">✧</span>
            <span class="hero-art__float hero-art__float--berry" aria-hidden="true">🍓</span>
            <span class="hero-art__float hero-art__float--leaf" aria-hidden="true">🥬</span>
            <span class="hero-art__float hero-art__float--orange" aria-hidden="true">🍊</span>
            <div class="hero-art__bowl">
                <span aria-hidden="true">🍎</span>
                <span aria-hidden="true">🥑</span>
                <span aria-hidden="true">🍋</span>
                <span aria-hidden="true">🍐</span>
            </div>
            <div class="hero-art__reminder">
                <span class="hero-art__reminder-icon" aria-hidden="true">💌</span>
                <span><strong>Little reminder</strong><small>Your strawberries are ready!</small></span>
            </div>
        </div>
    </div>
</section>

<section class="section container" aria-labelledby="how-it-works-title">
    <div class="section-heading reveal">
        <p class="eyebrow">Easy as pie <span aria-hidden="true">🥧</span></p>
        <h2 id="how-it-works-title">A happier kitchen in 3 little steps</h2>
        <p>Less guessing, more enjoying what’s already at home.</p>
    </div>
    <div class="steps-grid">
        <article class="feature-card feature-card--pink reveal">
            <span class="feature-card__icon" aria-hidden="true">🧺</span>
            <span class="step-number">01</span>
            <h3>Add your items</h3>
            <p>Pop your groceries into your cozy little food list.</p>
        </article>
        <article class="feature-card feature-card--mint reveal">
            <span class="feature-card__icon" aria-hidden="true">📅</span>
            <span class="step-number">02</span>
            <h3>Track expiry dates</h3>
            <p>See what’s fresh and what might need a little love soon.</p>
        </article>
        <article class="feature-card feature-card--lavender reveal">
            <span class="feature-card__icon" aria-hidden="true">💌</span>
            <span class="step-number">03</span>
            <h3>Get email reminders</h3>
            <p>A gentle nudge helps you remember what to use next.</p>
        </article>
    </div>
</section>

<section class="section section--tint" aria-labelledby="features-title">
    <div class="container">
        <div class="section-heading reveal">
            <p class="eyebrow">Small habits, big heart <span aria-hidden="true">💗</span></p>
            <h2 id="features-title">Why Home Food Saver?</h2>
            <p>Little thoughtful touches to make everyday food feel easier.</p>
        </div>
        <div class="features-grid">
            <article class="feature-card feature-card--peach reveal">
                <span class="feature-card__icon" aria-hidden="true">🏡</span>
                <h3>Your food, all together</h3>
                <p>Keep a handy view of the groceries waiting in your kitchen.</p>
            </article>
            <article class="feature-card feature-card--sky reveal">
                <span class="feature-card__icon" aria-hidden="true">⏰</span>
                <h3>Know what’s next</h3>
                <p>Spot approaching expiry dates before they sneak up on you.</p>
            </article>
            <article class="feature-card feature-card--pink reveal">
                <span class="feature-card__icon" aria-hidden="true">📬</span>
                <h3>Gentle email nudges</h3>
                <p>Friendly reminders can help keep your food on your mind.</p>
            </article>
            <article class="feature-card feature-card--lavender reveal">
                <span class="feature-card__icon" aria-hidden="true">🍇</span>
                <h3>Easy to organize</h3>
                <p>Sort the good things by category and find them in a snap.</p>
            </article>
            <article class="feature-card feature-card--mint reveal">
                <span class="feature-card__icon" aria-hidden="true">🛒</span>
                <h3>Shop your shelves</h3>
                <p>Check what you already have when planning your next shop.</p>
            </article>
            <article class="feature-card feature-card--butter reveal">
                <span class="feature-card__icon" aria-hidden="true">🌱</span>
                <h3>A little less waste</h3>
                <p>Make thoughtful use of the food you’ve already brought home.</p>
            </article>
        </div>
    </div>
</section>

<section class="stats-strip" aria-label="Home Food Saver at a glance">
    <div class="container stats-strip__inner">
        <div class="stat reveal">
            <span class="stat__value">3</span>
            <span class="stat__label">simple steps</span>
        </div>
        <div class="stat reveal">
            <span class="stat__value">1</span>
            <span class="stat__label">happy food list</span>
        </div>
        <div class="stat reveal">
            <span class="stat__value" aria-hidden="true">♡</span>
            <span class="stat__label">more love for leftovers</span>
        </div>
    </div>
</section>

<section class="final-cta container reveal">
    <div class="final-cta__content">
        <span class="final-cta__decor" aria-hidden="true">🍓 ✨ 🥑</span>
        <p class="eyebrow">Ready when you are</p>
        <h2>Let’s make room for more good things.</h2>
        <p>Start your food list and give every grocery a little more love.</p>
        <a class="button" href="<?= htmlspecialchars($getStartedUrl, ENT_QUOTES, 'UTF-8') ?>">
            Get Started <span aria-hidden="true">→</span>
        </a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>