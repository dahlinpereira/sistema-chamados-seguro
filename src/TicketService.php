<?php

declare(strict_types=1);

final class TicketService
{
    public static function getDashboardCounts(int $userId, bool $isAdmin): array
    {
        $pdo = Database::getConnection();

        $counts = [
            'pendente'       => 0,
            'em_atendimento' => 0,
            'resolvido'      => 0,
        ];

        if ($isAdmin) {
            $stmt = $pdo->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');
        } else {
            $stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = :uid GROUP BY status');
            $stmt->execute([':uid' => $userId]);
        }

        foreach ($stmt->fetchAll() as $row) {
            $status = (string) $row['status'];
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['total'];
            }
        }

        return $counts;
    }

    public static function listTickets(
        int $userId,
        bool $isAdmin,
        array $filters = [],
        int $page = 1,
        int $perPage = 8
    ): array {
        $pdo = Database::getConnection();

        $where = [];
        $params = [];

        if (!$isAdmin) {
            $where[] = 't.user_id = :uid';
            $params[':uid'] = $userId;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $where[] = '(t.titulo LIKE :q_titulo OR t.descricao LIKE :q_desc)';
            $params[':q_titulo'] = '%' . $escaped . '%';
            $params[':q_desc'] = '%' . $escaped . '%';
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, Validator::STATUS_LIST, true)) {
            $where[] = 't.status = :status';
            $params[':status'] = $status;
        }

        $prioridade = (string) ($filters['prioridade'] ?? '');
        if (in_array($prioridade, Validator::PRIORIDADES, true)) {
            $where[] = 't.prioridade = :prioridade';
            $params[':prioridade'] = $prioridade;
        }

        $categoria = (string) ($filters['categoria'] ?? '');
        if (in_array($categoria, Validator::CATEGORIAS, true)) {
            $where[] = 't.categoria = :categoria';
            $params[':categoria'] = $categoria;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*) FROM tickets t {$whereSql}";
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();

        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
                FROM tickets t
                INNER JOIN users u ON u.id = t.user_id
                {$whereSql}
                ORDER BY
                    FIELD(t.status, 'pendente', 'em_atendimento', 'resolvido'),
                    FIELD(t.prioridade, 'alta', 'media', 'baixa'),
                    t.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'page'        => $page,
        ];
    }

    public static function findById(int $ticketId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
             FROM tickets t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $ticketId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findAccessibleTicket(int $ticketId, int $userId, bool $isAdmin): array
    {
        $ticket = self::findById($ticketId);
        if ($ticket === null) {
            return ['status' => 404, 'ticket' => null];
        }

        if (!$isAdmin && (int) $ticket['user_id'] !== $userId) {
            AuditLogger::log(
                $userId,
                'IDOR_BLOCKED',
                'tickets',
                $ticketId,
                "Usuário #{$userId} tentou acessar chamado #{$ticketId} pertencente ao usuário #{$ticket['user_id']}."
            );
            return ['status' => 403, 'ticket' => null];
        }

        return ['status' => 200, 'ticket' => $ticket];
    }

    public static function createTicket(int $userId, array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
             VALUES (:user_id, :titulo, :descricao, :categoria, :prioridade, :status, NULL)'
        );
        $stmt->execute([
            ':user_id'    => $userId,
            ':titulo'     => $data['titulo'],
            ':descricao'  => $data['descricao'],
            ':categoria'  => $data['categoria'],
            ':prioridade' => $data['prioridade'],
            ':status'     => 'pendente',
        ]);

        $ticketId = (int) $pdo->lastInsertId();
        AuditLogger::log($userId, 'TICKET_CREATED', 'tickets', $ticketId, 'Chamado aberto com status pendente.');

        return $ticketId;
    }

    public static function canEmployeeModify(array $ticket, int $userId): bool
    {
        return (int) $ticket['user_id'] === $userId && $ticket['status'] === 'pendente';
    }

    public static function updateByEmployee(int $ticketId, int $userId, array $data): array
    {
        $ticket = self::findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'code' => 404, 'error' => 'Chamado não encontrado.'];
        }

        if ((int) $ticket['user_id'] !== $userId) {
            AuditLogger::log($userId, 'IDOR_EDIT_BLOCKED', 'tickets', $ticketId, 'Tentativa de edição de chamado de terceiros.');
            return ['ok' => false, 'code' => 403, 'error' => 'Acesso negado a este chamado.'];
        }

        if ($ticket['status'] !== 'pendente') {
            AuditLogger::log($userId, 'STATUS_LOCK_EDIT_BLOCKED', 'tickets', $ticketId, 'Tentativa de editar chamado fora do status pendente.');
            return ['ok' => false, 'code' => 403, 'error' => 'Chamados em atendimento ou resolvidos não podem ser editados.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE tickets
             SET titulo = :titulo, descricao = :descricao, categoria = :categoria, prioridade = :prioridade
             WHERE id = :id AND user_id = :uid AND status = :status_pendente'
        );
        $stmt->execute([
            ':titulo'          => $data['titulo'],
            ':descricao'       => $data['descricao'],
            ':categoria'       => $data['categoria'],
            ':prioridade'      => $data['prioridade'],
            ':id'              => $ticketId,
            ':uid'             => $userId,
            ':status_pendente' => 'pendente',
        ]);

        AuditLogger::log($userId, 'TICKET_UPDATED', 'tickets', $ticketId, 'Chamado pendente editado pelo autor.');

        return ['ok' => true, 'code' => 200];
    }

    public static function updateByAdmin(int $ticketId, int $adminId, string $status, ?string $resposta): array
    {
        $ticket = self::findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'code' => 404, 'error' => 'Chamado não encontrado.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE tickets SET status = :status, resposta = :resposta WHERE id = :id'
        );
        $stmt->execute([
            ':status'   => $status,
            ':resposta' => $resposta,
            ':id'       => $ticketId,
        ]);

        AuditLogger::log(
            $adminId,
            'TICKET_ADMIN_UPDATED',
            'tickets',
            $ticketId,
            "Status alterado de '{$ticket['status']}' para '{$status}'."
        );

        return ['ok' => true, 'code' => 200];
    }

    public static function deleteTicket(int $ticketId, int $actorId, bool $isAdmin): array
    {
        $ticket = self::findById($ticketId);
        if ($ticket === null) {
            return ['ok' => false, 'code' => 404, 'error' => 'Chamado não encontrado.'];
        }

        if (!$isAdmin) {
            if ((int) $ticket['user_id'] !== $actorId) {
                AuditLogger::log($actorId, 'IDOR_DELETE_BLOCKED', 'tickets', $ticketId, 'Tentativa de exclusão de chamado de terceiros.');
                return ['ok' => false, 'code' => 403, 'error' => 'Acesso negado.'];
            }
            if ($ticket['status'] !== 'pendente') {
                AuditLogger::log($actorId, 'STATUS_LOCK_DELETE_BLOCKED', 'tickets', $ticketId, 'Tentativa de excluir chamado já em atendimento/resolvido.');
                return ['ok' => false, 'code' => 403, 'error' => 'Somente chamados pendentes podem ser excluídos pelo funcionário.'];
            }
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM tickets WHERE id = :id');
        $stmt->execute([':id' => $ticketId]);

        AuditLogger::log(
            $actorId,
            'TICKET_DELETED',
            'tickets',
            $ticketId,
            $isAdmin ? 'Chamado excluído pelo administrador.' : 'Chamado pendente excluído pelo autor.'
        );

        return ['ok' => true, 'code' => 200];
    }
}
