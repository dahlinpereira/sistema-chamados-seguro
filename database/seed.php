<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execução permitida apenas via linha de comando (CLI).');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';

try {
    $pdo = Database::getConnection();
    $pdo->beginTransaction();

    $usuariosIniciais = [
        [
            'nome'   => 'Roberto Almeida',
            'email'  => 'roberto@empresa.com.br',
            'senha'  => 'Admin@2026!',
            'perfil' => 'admin',
        ],
        [
            'nome'   => 'Carlos Mendes',
            'email'  => 'carlos@empresa.com.br',
            'senha'  => 'Func@2026!',
            'perfil' => 'funcionario',
        ],
        [
            'nome'   => 'Mariana Costa',
            'email'  => 'mariana@empresa.com.br',
            'senha'  => 'Func@2026!',
            'perfil' => 'funcionario',
        ],
    ];

    $userIds = [];
    $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmtInsertUser = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil) VALUES (:nome, :email, :hash, :perfil)'
    );

    foreach ($usuariosIniciais as $u) {
        $stmtCheck->execute([':email' => $u['email']]);
        $existing = $stmtCheck->fetch();

        if ($existing) {
            $userIds[$u['email']] = (int) $existing['id'];
            echo "[INFO] Usuário já existente: {$u['email']} (ID {$userIds[$u['email']]})\n";
        } else {
            $stmtInsertUser->execute([
                ':nome'   => $u['nome'],
                ':email'  => $u['email'],
                ':hash'   => password_hash($u['senha'], PASSWORD_DEFAULT),
                ':perfil' => $u['perfil'],
            ]);
            $userIds[$u['email']] = (int) $pdo->lastInsertId();
            echo "[OK] Usuário criado: {$u['nome']} <{$u['email']}> [{$u['perfil']}]\n";
        }
    }

    $countTickets = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

    if ($countTickets === 0) {
        $carlosId = $userIds['carlos@empresa.com.br'];
        $marianaId = $userIds['mariana@empresa.com.br'];

        $chamadosIniciais = [
            [
                'user_id'    => $carlosId,
                'titulo'     => 'Impressora do 2º andar indisponível',
                'descricao'  => 'A impressora multifuncional do setor financeiro exibe erro de spooler e não imprime relatórios.',
                'categoria'  => 'hardware',
                'prioridade' => 'alta',
                'status'     => 'pendente',
                'resposta'   => null,
            ],
            [
                'user_id'    => $carlosId,
                'titulo'     => 'Lentidão crítica no ERP após atualização',
                'descricao'  => 'O módulo de faturamento leva mais de 40 segundos para abrir cada nota fiscal.',
                'categoria'  => 'software',
                'prioridade' => 'media',
                'status'     => 'em_atendimento',
                'resposta'   => 'Equipe de infraestrutura analisando índices do banco de dados.',
            ],
            [
                'user_id'    => $carlosId,
                'titulo'     => 'Configuração de VPN corporativa',
                'descricao'  => 'Solicito acesso VPN para trabalho remoto autorizado pela gerência.',
                'categoria'  => 'rede',
                'prioridade' => 'baixa',
                'status'     => 'resolvido',
                'resposta'   => 'Certificado VPN emitido e enviado para o e-mail corporativo.',
            ],
            [
                'user_id'    => $marianaId,
                'titulo'     => 'Queda intermitente de Wi-Fi na sala de reuniões',
                'descricao'  => 'Durante videochamadas a conexão cai a cada 10 minutos no ponto de acesso B.',
                'categoria'  => 'rede',
                'prioridade' => 'alta',
                'status'     => 'pendente',
                'resposta'   => null,
            ],
            [
                'user_id'    => $marianaId,
                'titulo'     => 'Instalação de editor PDF licenciado',
                'descricao'  => 'Necessito do software homologado para assinatura digital de contratos.',
                'categoria'  => 'software',
                'prioridade' => 'baixa',
                'status'     => 'em_atendimento',
                'resposta'   => 'Licença separada; instalação remota agendada para hoje às 15h.',
            ],
            [
                'user_id'    => $marianaId,
                'titulo'     => 'Substituição de teclado com teclas falhando',
                'descricao'  => 'As teclas Enter e Backspace do posto 14 não respondem corretamente.',
                'categoria'  => 'hardware',
                'prioridade' => 'media',
                'status'     => 'resolvido',
                'resposta'   => 'Periférico substituído por unidade nova no posto 14.',
            ],
        ];

        $stmtTicket = $pdo->prepare(
            'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
             VALUES (:user_id, :titulo, :descricao, :categoria, :prioridade, :status, :resposta)'
        );

        foreach ($chamadosIniciais as $t) {
            $stmtTicket->execute([
                ':user_id'    => $t['user_id'],
                ':titulo'     => $t['titulo'],
                ':descricao'  => $t['descricao'],
                ':categoria'  => $t['categoria'],
                ':prioridade' => $t['prioridade'],
                ':status'     => $t['status'],
                ':resposta'   => $t['resposta'],
            ]);
        }

        echo "[OK] 6 chamados de exemplo inseridos (3 de Carlos e 3 de Mariana).\n";
    } else {
        echo "[INFO] Tabela 'tickets' já possui registros; nenhum chamado duplicado.\n";
    }

    $pdo->commit();
    echo "\nInicialização concluída com sucesso!\n";
    echo "Credenciais fictícias para testes:\n";
    echo " - Admin:       roberto@empresa.com.br | Senha: Admin@2026!\n";
    echo " - Funcionário: carlos@empresa.com.br  | Senha: Func@2026!\n";
    echo " - Funcionário: mariana@empresa.com.br | Senha: Func@2026!\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, '[ERRO] Falha na inicialização: ' . $e->getMessage() . "\n");
    exit(1);
}
