<?php

declare(strict_types=1);

if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/app.php';
    require_once __DIR__ . '/../src/Helpers.php';
    require_once __DIR__ . '/../src/Csrf.php';
    require_once __DIR__ . '/../src/Auth.php';
    Auth::startSession();
}

http_response_code(403);
$pageTitle = 'Acesso Negado (403)';
require __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-6">
        <div class="card border-danger shadow-sm text-center">
            <div class="card-body p-5">
                <i class="bi bi-shield-exclamation text-danger display-1"></i>
                <h1 class="h3 mt-3">403 — Acesso Negado</h1>
                <p class="text-muted">
                    Você não possui permissão para acessar este recurso ou executar esta operação.
                    Esta tentativa foi registrada pelo sistema de segurança.
                </p>
                <a href="<?= e(base_url('/index.php')) ?>" class="btn btn-dark mt-2">
                    Voltar ao Painel Principal
                </a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
