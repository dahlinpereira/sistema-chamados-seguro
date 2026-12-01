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

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId || $ticketId <= 0) {
    http_response_code(404);
    exit('Chamado inválido.');
}

$userId = (int) Auth::id();
$ticket = TicketService::findById($ticketId);

if ($ticket === null) {
    http_response_code(404);
    exit('Chamado não encontrado.');
}

if (!TicketService::canEmployeeModify($ticket, $userId)) {
    AuditLogger::log(
        $userId,
        'UNAUTHORIZED_EDIT_ATTEMPT',
        'tickets',
        $ticketId,
        'Tentativa de acesso à edição sem propriedade ou com status != pendente.'
    );
    http_response_code(403);
    require PUBLIC_ROOT . '/error_403.php';
    exit;
}

$errors = [];
$form = [
    'titulo'     => (string) $ticket['titulo'],
    'descricao'  => (string) $ticket['descricao'],
    'categoria'  => (string) $ticket['categoria'],
    'prioridade' => (string) $ticket['prioridade'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    $validation = Validator::validateTicketInput($_POST);
    $errors = $validation['errors'];
    $form = $validation['data'];

    if ($errors === []) {
        $res = TicketService::updateByEmployee($ticketId, $userId, $validation['data']);
        if ($res['ok']) {
            set_flash('success', "Chamado #{$ticketId} atualizado com sucesso.");
            redirect('/chamados/show.php?id=' . $ticketId);
        }

        http_response_code($res['code']);
        require PUBLIC_ROOT . '/error_403.php';
        exit;
    }
}

$pageTitle = 'Editar Chamado #' . $ticketId;
require __DIR__ . '/../../partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h1 class="h5 mb-0">Editar Chamado #<?= (int) $ticket['id'] ?></h1>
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

                <form method="POST" action="<?= e(base_url('/chamados/edit.php?id=' . (int) $ticket['id'])) ?>" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="titulo" class="form-label">Título do problema</label>
                        <input type="text" id="titulo" name="titulo" class="form-control"
                               value="<?= e($form['titulo']) ?>" maxlength="150" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="categoria" class="form-label">Categoria</label>
                            <select id="categoria" name="categoria" class="form-select" required>
                                <option value="hardware" <?= $form['categoria'] === 'hardware' ? 'selected' : '' ?>>Hardware</option>
                                <option value="software" <?= $form['categoria'] === 'software' ? 'selected' : '' ?>>Software</option>
                                <option value="rede" <?= $form['categoria'] === 'rede' ? 'selected' : '' ?>>Rede</option>
                                <option value="outros" <?= $form['categoria'] === 'outros' ? 'selected' : '' ?>>Outros</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="prioridade" class="form-label">Prioridade</label>
                            <select id="prioridade" name="prioridade" class="form-select" required>
                                <option value="baixa" <?= $form['prioridade'] === 'baixa' ? 'selected' : '' ?>>Baixa</option>
                                <option value="media" <?= $form['prioridade'] === 'media' ? 'selected' : '' ?>>Média</option>
                                <option value="alta" <?= $form['prioridade'] === 'alta' ? 'selected' : '' ?>>Alta</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="descricao" class="form-label">Descrição detalhada</label>
                        <textarea id="descricao" name="descricao" rows="5" class="form-control"
                                  maxlength="5000" required><?= e($form['descricao']) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= e(base_url('/chamados/show.php?id=' . (int) $ticket['id'])) ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
