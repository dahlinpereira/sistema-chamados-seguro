<?php

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $submittedToken): bool
    {
        if (empty($_SESSION['csrf_token']) || !is_string($submittedToken) || $submittedToken === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $submittedToken);
    }

    public static function verifyOrFail(): void
    {
        $submitted = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
            ? $_POST['csrf_token']
            : null;

        if (!self::validate($submitted)) {
            AuditLogger::log(
                Auth::id(),
                'CSRF_BLOCKED',
                'security',
                null,
                'Requisição bloqueada por ausência ou invalidade de token CSRF.'
            );
            http_response_code(403);
            require PUBLIC_ROOT . '/error_403.php';
            exit;
        }
    }
}
