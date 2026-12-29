<?php

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', getenv('HOME_FOOD_SAVER_SMTP_HOST') ?: 'smtp.gmail.com');
}

if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', 587);
}

if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', trim((string) (getenv('HOME_FOOD_SAVER_SMTP_USERNAME') ?: '')));
}

if (!defined('SMTP_APP_PASSWORD')) {
    define(
        'SMTP_APP_PASSWORD',
        str_replace(' ', '', (string) (getenv('HOME_FOOD_SAVER_SMTP_APP_PASSWORD') ?: ''))
    );
}

if (!defined('SMTP_FROM_NAME')) {
    define('SMTP_FROM_NAME', 'Home Food Saver');
}

if (!defined('APP_URL')) {
    $appUrl = rtrim(
        trim((string) (getenv('HOME_FOOD_SAVER_APP_URL') ?: 'http://localhost/home-food-saver')),
        '/'
    );
    $appUrlParts = parse_url($appUrl);
    $appUrlScheme = is_array($appUrlParts) && isset($appUrlParts['scheme'])
        ? strtolower($appUrlParts['scheme'])
        : '';
    $appUrlHost = is_array($appUrlParts) && isset($appUrlParts['host'])
        ? strtolower($appUrlParts['host'])
        : '';
    $isProduction = strtolower((string) (getenv('HOME_FOOD_SAVER_ENV') ?: 'development')) === 'production';
    $isLocalHost = in_array($appUrlHost, ['localhost', '127.0.0.1', '::1'], true);

    // Reset URLs carry bearer tokens, so non-local deployments must always use HTTPS.
    if (!in_array($appUrlScheme, ['http', 'https'], true) || $appUrlHost === '') {
        throw new RuntimeException('HOME_FOOD_SAVER_APP_URL must be an absolute HTTP(S) URL.');
    }

    if (($isProduction || !$isLocalHost) && $appUrlScheme !== 'https') {
        throw new RuntimeException('HOME_FOOD_SAVER_APP_URL must use HTTPS outside local development.');
    }

    define('APP_URL', $appUrl);
}
