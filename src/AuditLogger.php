<?php

declare(strict_types=1);

final class AuditLogger
{
    public static function log(
        ?int $userId,
        string $acao,
        string $entidade,
        ?int $entidadeId = null,
        ?string $detalhes = null
    ): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO audit_logs (user_id, acao, entidade, entidade_id, detalhes, ip_address)
                 VALUES (:user_id, :acao, :entidade, :entidade_id, :detalhes, :ip)'
            );
            $stmt->execute([
                ':user_id'     => $userId,
                ':acao'        => substr($acao, 0, 80),
                ':entidade'    => substr($entidade, 0, 50),
                ':entidade_id' => $entidadeId,
                ':detalhes'    => $detalhes !== null ? mb_substr($detalhes, 0, 255) : null,
                ':ip'          => client_ip(),
            ]);
        } catch (Throwable) {
            // Falhas no log de auditoria não devem interromper o fluxo principal
        }
    }
}
