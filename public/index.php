<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Helpers.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/Validator.php';
require_once __DIR__ . '/../src/AuditLogger.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/TicketService.php';

Auth::startSession();
Auth::requireLogin();

$userId = (int) Auth::id();
$isAdmin = Auth::isAdmin();

$counts = TicketService::getDashboardCounts($userId, $isAdmin);

$filters = [
    'q'          => (string) ($_GET['q'] ?? ''),
    'status'     => (string) ($_GET['status'] ?? ''),
    'prioridade' => (string) ($_GET['prioridade'] ?? ''),
    'categoria'  => (string) ($_GET['categoria'] ?? ''),
];
$page = max(1, (int) ($_GET['page'] ?? 1));

$result = TicketService::listTickets($userId, $isAdmin, $filters, $page, 8);
$tickets = $result['items'];

$pageTitle = $isAdmin ? 'Painel Administrativo' : 'Meus Chamados';
require __DIR__ . '/../partials/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-1">
            <?= $isAdmin ? 'Painel Geral de Suporte Técnico' : 'Meus Chamados de Suporte' ?>
        </h1>
        <p class="text-muted mb-0">
            <?= $isAdmin
                ? 'Visão consolidada de todos os chamados registrados pelos colaboradores.'
                : 'Acompanhe o andamento das suas solicitações técnicas.' ?>
        </p>
    </div>
    <?php if (!$isAdmin): ?>
        <a href="<?= e(base_url('/chamados/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Abrir Novo Chamado
        </a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-kpi shadow-sm border-secondary">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase text-muted small fw-semibold">Pendentes</div>
                    <div class="display-6 fw-bold text-secondary"><?= $counts['pendente'] ?></div>
                </div>
                <i class="bi bi-hourglass-split fs-1 text-secondary opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-kpi shadow-sm border-primary">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase text-muted small fw-semibold">Em atendimento</div>
                    <div class="display-6 fw-bold text-primary"><?= $counts['em_atendimento'] ?></div>
                </div>
                <i class="bi bi-tools fs-1 text-primary opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-kpi shadow-sm border-success">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase text-muted small fw-semibold">Resolvidos</div>
                    <div class="display-6 fw-bold text-success"><?= $counts['resolvido'] ?></div>
                </div>
                <i class="bi bi-check-circle fs-1 text-success opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(base_url('/index.php')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Buscar</label>
                <input type="text" id="q" name="q" class="form-control form-control-sm"
                       placeholder="Título ou descrição..." value="<?= e($filters['q']) ?>">
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="pendente" <?= $filters['status'] === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                    <option value="em_atendimento" <?= $filters['status'] === 'em_atendimento' ? 'selected' : '' ?>>Em atendimento</option>
                    <option value="resolvido" <?= $filters['status'] === 'resolvido' ? 'selected' : '' ?>>Resolvido</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="prioridade" class="form-label small fw-semibold">Prioridade</label>
                <select id="prioridade" name="prioridade" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <option value="alta" <?= $filters['prioridade'] === 'alta' ? 'selected' : '' ?>>Alta</option>
                    <option value="media" <?= $filters['prioridade'] === 'media' ? 'selected' : '' ?>>Média</option>
                    <option value="baixa" <?= $filters['prioridade'] === 'baixa' ? 'selected' : '' ?>>Baixa</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="categoria" class="form-label small fw-semibold">Categoria</label>
                <select id="categoria" name="categoria" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <option value="hardware" <?= $filters['categoria'] === 'hardware' ? 'selected' : '' ?>>Hardware</option>
                    <option value="software" <?= $filters['categoria'] === 'software' ? 'selected' : '' ?>>Software</option>
                    <option value="rede" <?= $filters['categoria'] === 'rede' ? 'selected' : '' ?>>Rede</option>
                    <option value="outros" <?= $filters['categoria'] === 'outros' ? 'selected' : '' ?>>Outros</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm w-100">
                    <i class="bi bi-search me-1"></i>Filtrar
                </button>
                <a href="<?= e(base_url('/index.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Limpar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Chamado</th>
                    <th>Categoria</th>
                    <th>Prioridade</th>
                    <th>Status</th>
                    <?php if ($isAdmin): ?>
                        <th>Solicitante</th>
                    <?php endif; ?>
                    <th>Abertura</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tickets === []): ?>
                    <tr>
                        <td colspan="<?= $isAdmin ? 8 : 7 ?>" class="text-center py-4 text-muted">
                            Nenhum chamado encontrado para os critérios selecionados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $ticket):
                        $prio = format_prioridade((string) $ticket['prioridade']);
                        $stat = format_status((string) $ticket['status']);
                        $canEdit = !$isAdmin && TicketService::canEmployeeModify($ticket, $userId);
                        $canDelete = $isAdmin || TicketService::canEmployeeModify($ticket, $userId);
                    ?>
                        <tr>
                            <td class="text-muted fw-semibold">#<?= (int) $ticket['id'] ?></td>
                            <td>
                                <a href="<?= e(base_url('/chamados/show.php?id=' . (int) $ticket['id'])) ?>"
                                   class="fw-semibold text-decoration-none">
                                    <?= e((string) $ticket['titulo']) ?>
                                </a>
                            </td>
                            <td><?= e(format_categoria((string) $ticket['categoria'])) ?></td>
                            <td><span class="badge bg-<?= e($prio['badge']) ?>"><?= e($prio['label']) ?></span></td>
                            <td><span class="badge bg-<?= e($stat['badge']) ?>"><?= e($stat['label']) ?></span></td>
                            <?php if ($isAdmin): ?>
                                <td>
                                    <div class="small fw-semibold"><?= e((string) $ticket['autor_nome']) ?></div>
                                    <div class="small text-muted"><?= e((string) $ticket['autor_email']) ?></div>
                                </td>
                            <?php endif; ?>
                            <td class="small text-muted">
                                <?= e(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(base_url('/chamados/show.php?id=' . (int) $ticket['id'])) ?>"
                                   class="btn btn-sm btn-outline-primary" title="Visualizar">
                                    <i class="bi bi-eye"></i>
                                </a>

                                <?php if ($canEdit): ?>
                                    <a href="<?= e(base_url('/chamados/edit.php?id=' . (int) $ticket['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= e(base_url('/chamados/delete.php')) ?>"
                                          class="d-inline" onsubmit="return confirm('Confirma a exclusão permanente deste chamado?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['total_pages'] > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <span class="small text-muted">
                Total: <?= (int) $result['total_items'] ?> chamado(s)
            </span>
            <nav aria-label="Paginação de chamados">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $result['total_pages']; $p++):
                        $queryParams = array_merge($filters, ['page' => $p]);
                    ?>
                        <li class="page-item <?= $p === $result['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(base_url('/index.php?' . http_build_query($queryParams))) ?>">
                                <?= $p ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
