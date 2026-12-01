<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $normalizedPath = '/' . ltrim($path, '/');
    if ($path === '' || $path === '/') {
        $normalizedPath = '/';
    }

    if (PHP_SAPI === 'cli') {
        return $normalizedPath;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $pubRoot = realpath(PUBLIC_ROOT);

    $prefix = '';
    if ($docRoot !== false && $pubRoot !== false) {
        $docNorm = str_replace('\\', '/', $docRoot);
        $pubNorm = str_replace('\\', '/', $pubRoot);
        if (str_starts_with($pubNorm, $docNorm)) {
            $prefix = rtrim(substr($pubNorm, strlen($docNorm)), '/');
        }
    }

    return $prefix . $normalizedPath;
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function consume_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

function format_categoria(string $categoria): string
{
    return match ($categoria) {
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede'     => 'Rede',
        'outros'   => 'Outros',
        default    => 'Desconhecida',
    };
}

function format_prioridade(string $prioridade): array
{
    return match ($prioridade) {
        'alta'  => ['label' => 'Alta',  'badge' => 'danger'],
        'media' => ['label' => 'Média', 'badge' => 'warning text-dark'],
        'baixa' => ['label' => 'Baixa', 'badge' => 'info text-dark'],
        default => ['label' => 'N/D',   'badge' => 'secondary'],
    };
}

function format_status(string $status): array
{
    return match ($status) {
        'pendente'       => ['label' => 'Pendente',       'badge' => 'secondary'],
        'em_atendimento' => ['label' => 'Em atendimento', 'badge' => 'primary'],
        'resolvido'      => ['label' => 'Resolvido',      'badge' => 'success'],
        default          => ['label' => 'Desconhecido',   'badge' => 'dark'],
    };
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
}
