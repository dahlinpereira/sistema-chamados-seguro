<?php

declare(strict_types=1);

final class Auth
{
    public static function startSession(): void
    {
        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) == 443);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }

        self::enforceIdleTimeout();
    }

    private static function enforceIdleTimeout(): void
    {
        if (!self::check()) {
            return;
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > SESSION_IDLE_TIMEOUT) {
            self::logout();
            self::startSession();
            set_flash('warning', 'Sua sessão expirou por inatividade. Faça login novamente.');
            redirect('/login.php');
        }

        $_SESSION['last_activity'] = time();
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['user_perfil'])
            && is_int($_SESSION['user_id'])
            && in_array($_SESSION['user_perfil'], ['funcionario', 'admin'], true);
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id'     => (int) $_SESSION['user_id'],
            'nome'   => (string) ($_SESSION['user_nome'] ?? ''),
            'email'  => (string) ($_SESSION['user_email'] ?? ''),
            'perfil' => (string) $_SESSION['user_perfil'],
        ];
    }

    public static function isAdmin(): bool
    {
        return self::check() && $_SESSION['user_perfil'] === 'admin';
    }

    public static function isEmployee(): bool
    {
        return self::check() && $_SESSION['user_perfil'] === 'funcionario';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            set_flash('warning', 'Autenticação obrigatória para acessar esta página.');
            redirect('/login.php');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            AuditLogger::log(
                self::id(),
                'UNAUTHORIZED_ADMIN_ACCESS',
                'route',
                null,
                'Tentativa de acesso administrativo por usuário não administrador.'
            );
            http_response_code(403);
            require PUBLIC_ROOT . '/error_403.php';
            exit;
        }
    }

    public static function requireEmployee(): void
    {
        self::requireLogin();
        if (!self::isEmployee()) {
            http_response_code(403);
            require PUBLIC_ROOT . '/error_403.php';
            exit;
        }
    }

    public static function isRateLimited(string $email): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip_address = :ip)
               AND success = 0
               AND attempted_at >= (NOW() - INTERVAL :window SECOND)'
        );
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':ip', client_ip(), PDO::PARAM_STR);
        $stmt->bindValue(':window', LOGIN_LOCKOUT_SECONDS, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
    }

    private static function recordAttempt(string $email, bool $success): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (:email, :ip, :success)'
        );
        $stmt->execute([
            ':email'   => mb_strtolower(trim($email)),
            ':ip'      => client_ip(),
            ':success' => $success ? 1 : 0,
        ]);
    }

    public static function attemptLogin(string $email, string $password): array
    {
        $normalizedEmail = mb_strtolower(trim($email));

        if (self::isRateLimited($normalizedEmail)) {
            AuditLogger::log(null, 'LOGIN_RATE_LIMITED', 'auth', null, "Bloqueio temporário para {$normalizedEmail}");
            return [
                'ok'    => false,
                'error' => 'Muitas tentativas inválidas. Aguarde 15 minutos antes de tentar novamente.',
            ];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, nome, email, password_hash, perfil FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $normalizedEmail]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            self::recordAttempt($normalizedEmail, false);
            AuditLogger::log(
                $user ? (int) $user['id'] : null,
                'LOGIN_FAILED',
                'auth',
                null,
                "Falha de autenticação para {$normalizedEmail}"
            );
            return [
                'ok'    => false,
                'error' => 'E-mail ou senha inválidos.',
            ];
        }

        self::recordAttempt($normalizedEmail, true);

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_nome'] = (string) $user['nome'];
        $_SESSION['user_email'] = (string) $user['email'];
        $_SESSION['user_perfil'] = (string) $user['perfil'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']);
        Csrf::token();

        AuditLogger::log((int) $user['id'], 'LOGIN_SUCCESS', 'auth', (int) $user['id'], 'Login efetuado.');

        return ['ok' => true];
    }

    public static function registerEmployee(string $nome, string $email, string $senha, bool $tamperedRole = false): array
    {
        $pdo = Database::getConnection();

        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmtCheck->execute([':email' => $email]);
        if ($stmtCheck->fetch()) {
            return ['ok' => false, 'error' => 'Este e-mail já está cadastrado no sistema.'];
        }

        $stmtInsert = $pdo->prepare(
            'INSERT INTO users (nome, email, password_hash, perfil) VALUES (:nome, :email, :hash, :perfil)'
        );
        $stmtInsert->execute([
            ':nome'   => $nome,
            ':email'  => $email,
            ':hash'   => password_hash($senha, PASSWORD_DEFAULT),
            ':perfil' => 'funcionario',
        ]);

        $newId = (int) $pdo->lastInsertId();

        if ($tamperedRole) {
            AuditLogger::log(
                $newId,
                'PRIVILEGE_ESCALATION_PREVENTED',
                'users',
                $newId,
                'Tentativa de manipulação do campo perfil bloqueada no cadastro público.'
            );
        } else {
            AuditLogger::log($newId, 'USER_REGISTERED', 'users', $newId, 'Novo funcionário cadastrado.');
        }

        return ['ok' => true, 'user_id' => $newId];
    }

    public static function logout(): void
    {
        $userId = self::id();
        if ($userId !== null) {
            AuditLogger::log($userId, 'LOGOUT', 'auth', $userId, 'Sessão encerrada pelo usuário.');
        }

        $_SESSION = [];

        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
