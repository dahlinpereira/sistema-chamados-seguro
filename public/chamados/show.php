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
Auth::requireLogin();

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId || $ticketId <= 0) {
    http_response_code(404);
    exit('Chamado inválido.');
}

$userId = (int) Auth::id();
$isAdmin = Auth::isAdmin();

$access = TicketService::findAccessibleTicket($ticketId, $userId, $isAdmin);

if ($access['status'] === 403) {
    http_response_code(403);
    require PUBLIC_ROOT . '/error_403.php';
    exit;
}

if ($access['status'] === 404 || $access['ticket'] === null) {
    http_response_code(404);
    exit('Chamado não encontrado.');
}

$ticket = $access['ticket'];
$prio = format_prioridade((string) $ticket['prioridade']);
$stat = format_status((string) $ticket['status']);
$canEmployeeEdit = !$isAdmin && TicketService::canEmployeeModify($ticket, $userId);
$canDelete = $isAdmin || TicketService::canEmployeeModify($ticket, $userId);

$pageTitle = 'Chamado #' . (int) $ticket['id'];
require __DIR__ . '/../../partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <a href="<?= e(base_url('/index.php')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Voltar ao Painel
            </a>

            <div class="d-flex gap-2">
                <?php if ($canEmployeeEdit): ?>
                    <a href="<?= e(base_url('/chamados/edit.php?id=' . (int) $ticket['id'])) ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil me-1"></i>Editar Chamado
                    </a>
                <?php endif; ?>

                <?php if ($canDelete): ?>
                    <form method="POST" action="<?= e(base_url('/chamados/delete.php')) ?>" class="m-0"
                          onsubmit="return confirm('Confirma a exclusão deste chamado?');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="bi bi-trash me-1"></i>Excluir
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="text-muted small">Chamado #<?= (int) $ticket['id'] ?></span>
                    <h1 class="h5 mb-0"><?= e((string) $ticket['titulo']) ?></h1>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge bg-<?= e($prio['badge']) ?>">Prioridade: <?= e($prio['label']) ?></span>
                    <span class="badge bg-<?= e($stat['badge']) ?>"><?= e($stat['label']) ?></span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row mb-3 small text-muted">
                    <div class="col-md-4">
                        <strong>Solicitante:</strong> <?= e((string) $ticket['autor_nome']) ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Categoria:</strong> <?= e(format_categoria((string) $ticket['categoria'])) ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Abertura:</strong> <?= e(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?>
                    </div>
                </div>

                <hr>
                <h2 class="h6 text-uppercase text-muted">Descrição do Problema</h2>
                <div class="p-3 bg-light rounded border ticket-body"><?= e((string) $ticket['descricao']) ?></div>

                <hr>
                <h2 class="h6 text-uppercase text-muted">Resposta do Suporte Técnico</h2>
                <?php if (!empty($ticket['resposta'])): ?>
                    <div class="p-3 bg-info bg-opacity-10 border border-info rounded ticket-body"><?= e((string) $ticket['resposta']) ?></div>
                <?php else: ?>
                    <p class="text-muted fst-italic mb-0">Aguardando parecer técnico da equipe de suporte.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isAdmin): ?>
            <div class="card shadow-sm border-primary">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-shield-check me-2"></i>Atendimento Administrativo
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="<?= e(base_url('/admin/gerenciar.php')) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">

                        <div class="mb-3">
                            <label for="status" class="form-label fw-semibold">Status do Atendimento (Fluxo: Pendente &rarr; Em atendimento &rarr; Resolvido)</label>
                            <select id="status" name="status" class="form-select">
                                <?php if ($ticket['status'] === 'pendente'): ?>
                                    <option value="pendente" selected>Pendente</option>
                                    <option value="em_atendimento">Em atendimento</option>
                                <?php elseif ($ticket['status'] === 'em_atendimento'): ?>
                                    <option value="em_atendimento" selected>Em atendimento</option>
                                    <option value="resolvido">Resolvido</option>
                                <?php else: ?>
                                    <option value="resolvido" selected>Resolvido</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="resposta" class="form-label fw-semibold">Parecer / Resposta Técnica</label>
                            <textarea id="resposta" name="resposta" rows="4" class="form-control"
                                      maxlength="5000"><?= e((string) ($ticket['resposta'] ?? '')) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Salvar Atualização
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../../partials/footer.php'; ?>
