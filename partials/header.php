<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .card-kpi { border: 0; border-left: 4px solid; transition: transform .15s ease; }
        .card-kpi:hover { transform: translateY(-2px); }
        .ticket-body { white-space: pre-wrap; word-break: break-word; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
<?php require __DIR__ . '/navbar.php'; ?>
<main class="container py-4 flex-grow-1">
<?php require __DIR__ . '/flash.php'; ?>
