<?php

declare(strict_types=1);

final class Validator
{
    public const CATEGORIAS = ['hardware', 'software', 'rede', 'outros'];
    public const PRIORIDADES = ['baixa', 'media', 'alta'];
    public const STATUS_LIST = ['pendente', 'em_atendimento', 'resolvido'];

    public static function validateRegistration(array $input): array
    {
        $errors = [];

        $nome = trim((string) ($input['nome'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $senha = (string) ($input['senha'] ?? '');
        $confirmacao = (string) ($input['confirmacao_senha'] ?? '');

        if ($nome === '' || mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
            $errors[] = 'O nome completo deve ter entre 3 e 120 caracteres.';
        }

        if ($email === '' || mb_strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Informe um endereço de e-mail válido.';
        }

        if (mb_strlen($senha) < 8) {
            $errors[] = 'A senha deve conter no mínimo 8 caracteres.';
        }

        if ($senha !== $confirmacao) {
            $errors[] = 'A confirmação de senha não confere.';
        }

        return [
            'errors' => $errors,
            'data'   => [
                'nome'  => $nome,
                'email' => $email,
                'senha' => $senha,
            ],
        ];
    }

    public static function validateTicketInput(array $input): array
    {
        $errors = [];

        $titulo = trim((string) ($input['titulo'] ?? ''));
        $descricao = trim((string) ($input['descricao'] ?? ''));
        $categoria = (string) ($input['categoria'] ?? '');
        $prioridade = (string) ($input['prioridade'] ?? '');

        if ($titulo === '' || mb_strlen($titulo) < 5 || mb_strlen($titulo) > 150) {
            $errors[] = 'O título do chamado deve ter entre 5 e 150 caracteres.';
        }

        if ($descricao === '' || mb_strlen($descricao) < 10 || mb_strlen($descricao) > 5000) {
            $errors[] = 'A descrição do problema deve ter entre 10 e 5000 caracteres.';
        }

        if (!in_array($categoria, self::CATEGORIAS, true)) {
            $errors[] = 'Selecione uma categoria válida (Hardware, Software, Rede ou Outros).';
        }

        if (!in_array($prioridade, self::PRIORIDADES, true)) {
            $errors[] = 'Selecione uma prioridade válida (Baixa, Média ou Alta).';
        }

        return [
            'errors' => $errors,
            'data'   => [
                'titulo'     => $titulo,
                'descricao'  => $descricao,
                'categoria'  => $categoria,
                'prioridade' => $prioridade,
            ],
        ];
    }

    public static function validateAdminUpdate(array $input, string $currentStatus): array
    {
        $errors = [];

        $novoStatus = (string) ($input['status'] ?? '');
        $resposta = trim((string) ($input['resposta'] ?? ''));

        if (!in_array($novoStatus, self::STATUS_LIST, true)) {
            $errors[] = 'Status inválido selecionado.';
        } else {
            $allowedTransitions = match ($currentStatus) {
                'pendente'       => ['pendente', 'em_atendimento'],
                'em_atendimento' => ['em_atendimento', 'resolvido'],
                'resolvido'      => ['resolvido'],
                default          => [],
            };

            if (!in_array($novoStatus, $allowedTransitions, true)) {
                $errors[] = 'Transição de status inválida. Siga o fluxo: Pendente -> Em atendimento -> Resolvido.';
            }
        }

        if (mb_strlen($resposta) > 5000) {
            $errors[] = 'A resposta técnica não pode ultrapassar 5000 caracteres.';
        }

        if ($novoStatus === 'resolvido' && $resposta === '') {
            $errors[] = 'Informe uma resposta técnica ao marcar o chamado como Resolvido.';
        }

        return [
            'errors' => $errors,
            'data'   => [
                'status'   => $novoStatus,
                'resposta' => $resposta === '' ? null : $resposta,
            ],
        ];
    }
}
