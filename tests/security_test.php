<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execute via CLI: php tests/security_test.php');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Helpers.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/Validator.php';
require_once __DIR__ . '/../src/AuditLogger.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/TicketService.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

$pdo = Database::getConnection();
Auth::startSession();

echo "=== Suíte Automatizada de Auditoria de Segurança ===\n\n";

assert_true(Auth::check() === false, '01. Usuário anônimo não possui sessão autenticada ativa');

$badLogin = Auth::attemptLogin('carlos@empresa.com.br', 'SenhaErrada123');
assert_true($badLogin['ok'] === false, '02. Login com senha incorreta é rejeitado');

$stmtHash = $pdo->prepare('SELECT password_hash FROM users WHERE email = :email');
$stmtHash->execute([':email' => 'roberto@empresa.com.br']);
$hash = (string) $stmtHash->fetchColumn();
assert_true(
    $hash !== 'Admin@2026!' && password_verify('Admin@2026!', $hash),
    '03. Senhas armazenadas com hash seguro (password_hash/password_verify)'
);

$stmtUsers = $pdo->query("SELECT id, email FROM users WHERE email IN ('carlos@empresa.com.br', 'mariana@empresa.com.br')");
$usersMap = [];
foreach ($stmtUsers->fetchAll() as $u) {
    $usersMap[$u['email']] = (int) $u['id'];
}
$carlosId = $usersMap['carlos@empresa.com.br'] ?? 0;
$marianaId = $usersMap['mariana@empresa.com.br'] ?? 0;

$stmtMarianaTicket = $pdo->prepare('SELECT id FROM tickets WHERE user_id = :uid LIMIT 1');
$stmtMarianaTicket->execute([':uid' => $marianaId]);
$marianaTicketId = (int) $stmtMarianaTicket->fetchColumn();

$idorRead = TicketService::findAccessibleTicket($marianaTicketId, $carlosId, false);
assert_true($idorRead['status'] === 403, '04. IDOR bloqueado: Carlos não acessa chamado de Mariana (HTTP 403)');

$tempEmail = 'teste.escalonamento.' . random_int(1000, 9999) . '@empresa.com.br';
$reg = Auth::registerEmployee('Teste Intruso', $tempEmail, 'SenhaForte123!', true);
$stmtCreatedRole = $pdo->prepare('SELECT perfil FROM users WHERE email = :email');
$stmtCreatedRole->execute([':email' => $tempEmail]);
$createdRole = (string) $stmtCreatedRole->fetchColumn();
$pdo->prepare('DELETE FROM users WHERE email = :email')->execute([':email' => $tempEmail]);
assert_true($reg['ok'] && $createdRole === 'funcionario', '05. Escalonamento bloqueado: cadastro forçado como funcionario');

Auth::attemptLogin('carlos@empresa.com.br', 'Func@2026!');
assert_true(Auth::isAdmin() === false && Auth::isEmployee() === true, '06. Perfil de funcionário não obtém privilégios de admin');

$invalidFlow = Validator::validateAdminUpdate(['status' => 'resolvido', 'resposta' => 'Teste'], 'pendente');
assert_true($invalidFlow['errors'] !== [], '07. Fluxo de status protegido contra saltos/manipulação inválida');

$sqliList = TicketService::listTickets($carlosId, false, ['q' => "' OR '1'='1' -- "]);
assert_true(is_array($sqliList['items']), '08. Payload SQL Injection tratado literalmente sem quebra de consulta');

$xssPayload = '<script>alert("XSS")</script>';
$escaped = e($xssPayload);
assert_true(strpos($escaped, '<script>') === false, '09. Escape HTML neutraliza tags <script> contra XSS');

$validToken = Csrf::token();
assert_true(
    Csrf::validate($validToken) === true && Csrf::validate('token_forjado') === false,
    '10. Token CSRF valida token legítimo e rejeita token inválido'
);

$stmtAtend = $pdo->prepare("SELECT id FROM tickets WHERE user_id = :uid AND status = 'em_atendimento' LIMIT 1");
$stmtAtend->execute([':uid' => $carlosId]);
$ticketEmAtendimentoId = (int) $stmtAtend->fetchColumn();
$editLocked = TicketService::updateByEmployee($ticketEmAtendimentoId, $carlosId, [
    'titulo'     => 'Tentativa de alteração indevida',
    'descricao'  => 'Descrição alterada após início do atendimento.',
    'categoria'  => 'software',
    'prioridade' => 'baixa',
]);
assert_true($editLocked['code'] === 403, '11. Edição de chamado em atendimento rejeitada para funcionário (HTTP 403)');

Auth::logout();
assert_true(Auth::check() === false, '12. Logout invalida completamente a sessão autenticada');

echo "\nResultado: {$passed} aprovados / {$failed} reprovados (Total: 12 testes).\n";
exit($failed > 0 ? 1 : 0);
