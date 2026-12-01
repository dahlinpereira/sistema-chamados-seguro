<?php

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

define('APP_NAME', 'HelpDesk Seguro - Suporte TI');
define('PUBLIC_ROOT', realpath(__DIR__ . '/../public') ?: __DIR__ . '/../public');

define('SESSION_IDLE_TIMEOUT', 1800);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 900);

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
        "script-src 'self' https://cdn.jsdelivr.net; " .
        "font-src 'self' https://cdn.jsdelivr.net; " .
        "img-src 'self' data:; " .
        "form-action 'self'; " .
        "frame-ancestors 'none';"
    );
}
