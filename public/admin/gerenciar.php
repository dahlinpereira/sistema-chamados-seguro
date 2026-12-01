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
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

Csrf::verifyOrFail();

$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
if (!$ticketId || $ticketId <= 0) {
    set_flash('danger', 'Chamado inválido.');
    redirect('/index.php');
}

$ticket = TicketService::findById($ticketId);
if ($ticket === null) {
    set_flash('danger', 'Chamado não encontrado.');
    redirect('/index.php');
}

$validation = Validator::validateAdminUpdate($_POST, (string) $ticket['status']);

if ($validation['errors'] !== []) {
    set_flash('danger', implode(' ', $validation['errors']));
    redirect('/chamados/show.php?id=' . $ticketId);
}

TicketService::updateByAdmin(
    $ticketId,
    (int) Auth::id(),
    $validation['data']['status'],
    $validation['data']['resposta']
);

set_flash('success', "Atendimento do chamado #{$ticketId} atualizado com sucesso.");
redirect('/chamados/show.php?id=' . $ticketId);
