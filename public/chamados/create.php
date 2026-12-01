<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/Helpers.php';
require_once __DIR__ . '/../../src/Csrf.php';
require_once __DIR__ . '/../../src/Validator.php';
require_once __DIR__ . '/../../src/AuditLogger.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/TicketService.php';

Auth::startSession();
Auth::requireEmployee();

$errors = [];
$old = [
    'titulo'     => '',
    'descricao'  => '',
    'categoria'  => 'hardware',
    'prioridade' => 'media',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    $validation = Validator::validateTicketInput($_POST);
    $errors = $validation['errors'];
    $old = $validation['data'];

    if ($errors === []) {
        $ticketId = TicketService::createTicket((int) Auth::id(), $validation['data']);
        set_flash('success', "Chamado #{$ticketId} aberto com sucesso!");
        redirect('/chamados/show.php?id=' . $ticketId);
    }
}

$pageTitle = 'Abrir Novo Chamado';
require __DIR__ . '/../../partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h1 class="h5 mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Abrir Novo Chamado</h1>
            </div>
            <div class="card-body p-4">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(base_url('/chamados/create.php')) ?>" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="titulo" class="form-label">Título do problema</label>
                        <input type="text" id="titulo" name="titulo" class="form-control"
                               value="<?= e($old['titulo']) ?>" maxlength="150" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="categoria" class="form-label">Categoria</label>
                            <select id="categoria" name="categoria" class="form-select" required>
                                <option value="hardware" <?= $old['categoria'] === 'hardware' ? 'selected' : '' ?>>Hardware</option>
                                <option value="software" <?= $old['categoria'] === 'software' ? 'selected' : '' ?>>Software</option>
                                <option value="rede" <?= $old['categoria'] === 'rede' ? 'selected' : '' ?>>Rede</option>
                                <option value="outros" <?= $old['categoria'] === 'outros' ? 'selected' : '' ?>>Outros</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="prioridade" class="form-label">Prioridade</label>
                            <select id="prioridade" name="prioridade" class="form-select" required>
                                <option value="baixa" <?= $old['prioridade'] === 'baixa' ? 'selected' : '' ?>>Baixa</option>
                                <option value="media" <?= $old['prioridade'] === 'media' ? 'selected' : '' ?>>Média</option>
                                <option value="alta" <?= $old['prioridade'] === 'alta' ? 'selected' : '' ?>>Alta</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="descricao" class="form-label">Descrição detalhada</label>
                        <textarea id="descricao" name="descricao" rows="5" class="form-control"
                                  maxlength="5000" required><?= e($old['descricao']) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= e(base_url('/index.php')) ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Registrar Chamado</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
