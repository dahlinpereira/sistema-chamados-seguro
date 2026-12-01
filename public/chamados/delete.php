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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

Csrf::verifyOrFail();

$ticketId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$ticketId || $ticketId <= 0) {
    set_flash('danger', 'Identificador de chamado inválido.');
    redirect('/index.php');
}

$res = TicketService::deleteTicket($ticketId, (int) Auth::id(), Auth::isAdmin());

if (!$res['ok']) {
    if ($res['code'] === 403) {
        http_response_code(403);
        require PUBLIC_ROOT . '/error_403.php';
        exit;
    }
    set_flash('danger', $res['error'] ?? 'Não foi possível excluir o chamado.');
    redirect('/index.php');
}

set_flash('success', "Chamado #{$ticketId} excluído com sucesso.");
redirect('/index.php');
